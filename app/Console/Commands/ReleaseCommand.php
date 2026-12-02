<?php

namespace App\Console\Commands;

use App\Release\GithubDraftRelease;
use App\Release\MacDmgNotary;
use App\Release\NativePhpPublisher;
use App\Release\NotaryCredentials;
use App\Release\NotaryMethod;
use App\Release\PhpBinaryFetcher;
use App\Release\ReleasePreflight;
use App\Release\ReleaseVersion;
use Illuminate\Console\Command;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class ReleaseCommand extends Command
{
    protected $signature = 'rowdeck:release
        {version : SemVer like 1.0.0 or v1.0.0}
        {--mac-only : Publish the Mac build even if Windows or Linux are skipped or fail}';

    protected $description = 'Build, sign, notarize, and publish Rowdeck to GitHub Releases from this Mac.';

    public function __construct(
        private readonly ReleasePreflight $preflight,
        private readonly PhpBinaryFetcher $phpBinaries,
        private readonly GithubDraftRelease $github,
        private readonly NativePhpPublisher $publisher,
        private readonly MacDmgNotary $notary,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $version = ReleaseVersion::parse((string) $this->argument('version'));
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $identity = $this->preflight->developerIdApplication();

        if ($identity === null) {
            $this->error('Developer ID Application certificate is missing from the login keychain.');
            $this->line('Create one in Apple Developer → Certificates (Developer ID Application), install it in login, then rerun.');

            return self::FAILURE;
        }

        $notary = NotaryCredentials::fromEnvironment();

        if ($notary->method() === null) {
            $this->error('Notarization credentials are missing.');
            $this->line('Set NATIVEPHP_APPLE_ID, NATIVEPHP_APPLE_ID_PASS, and NATIVEPHP_APPLE_TEAM_ID,');
            $this->line('or NOTARYTOOL_KEYCHAIN_PROFILE,');
            $this->line('or APPLE_API_KEY, APPLE_API_KEY_ID, and APPLE_API_ISSUER.');

            return self::FAILURE;
        }

        $githubToken = $this->preflight->githubToken();

        if ($githubToken === null) {
            $this->error('GitHub auth is missing for publishing.');
            $this->line('Run `gh auth login` as tibor-src, or set GITHUB_TOKEN.');

            return self::FAILURE;
        }

        $macOnly = (bool) $this->option('mac-only');
        $platforms = $this->platforms($macOnly);
        $wineAvailable = $this->preflight->wineAvailable();

        try {
            $this->phpBinaries->ensure();
            $this->github->ensureDraft($version);
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $baseEnv = $this->publishEnv($version, $identity, $githubToken, $notary);
        $failures = [];
        $macOk = false;

        foreach ($platforms as $platform) {
            $this->info("Publishing {$platform['label']}…");

            if ($platform['os'] === 'win' && ! $wineAvailable) {
                $this->error('Windows x64 build failed: Wine is required to cross-build the NSIS installer on macOS. Install Wine (for example: brew install --cask wine-stable), or rerun with --mac-only.');
                $failures[] = $platform['label'];

                continue;
            }

            $env = $baseEnv;

            if ($platform['os'] !== 'mac') {
                $env['CSC_IDENTITY_AUTO_DISCOVERY'] = 'false';
            }

            $result = $this->publisher->publish($platform['os'], $platform['arch'], $env);

            if ($result->ok) {
                $this->info("Published {$platform['label']}.");

                if ($platform['os'] === 'mac') {
                    $macOk = true;
                }

                continue;
            }

            $message = "{$platform['label']} build failed.";

            if ($result->output !== '') {
                $message .= PHP_EOL.$result->output;
            }

            $this->error($message);
            $failures[] = $platform['label'];
        }

        if ($failures !== []) {
            $this->error('Failed platforms: '.implode(', ', $failures).'.');

            if (! $macOnly) {
                $this->line('The GitHub Release is still a draft. Rerun with --mac-only to publish the Mac build anyway.');

                return self::FAILURE;
            }

            if (! $macOk) {
                return self::FAILURE;
            }
        }

        if (! $macOk) {
            $this->error('Mac build did not succeed; not publishing the GitHub Release.');

            return self::FAILURE;
        }

        try {
            $this->notary->stapleAndNotarizeIfNeeded($version, $notary);
            $this->github->publish($version);
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Published {$version->tag} on GitHub Releases.");

        return self::SUCCESS;
    }

    /**
     * @return list<array{os: string, arch: string, label: string}>
     */
    private function platforms(bool $macOnly): array
    {
        $mac = [['os' => 'mac', 'arch' => 'arm64', 'label' => 'macOS arm64']];

        if ($macOnly) {
            return $mac;
        }

        return [
            ...$mac,
            ['os' => 'win', 'arch' => 'x64', 'label' => 'Windows x64'],
            ['os' => 'linux', 'arch' => 'x64', 'label' => 'Linux x64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function publishEnv(
        ReleaseVersion $version,
        string $identity,
        string $githubToken,
        NotaryCredentials $notary,
    ): array {
        $inherited = getenv();
        $env = $inherited === false ? [] : $inherited;

        $env['NATIVEPHP_APP_VERSION'] = $version->number;
        $env['NATIVEPHP_UPDATER_ENABLED'] = 'true';
        $env['NATIVEPHP_UPDATER_PROVIDER'] = 'github';
        $env['GITHUB_OWNER'] = 'tibor-src';
        $env['GITHUB_REPO'] = 'rowdeck';
        $env['GITHUB_TOKEN'] = $githubToken;
        $env['GH_TOKEN'] = $githubToken;
        $env['GITHUB_PRIVATE'] = 'false';
        $env['GITHUB_V_PREFIXED_TAG_NAME'] = 'true';
        $env['GITHUB_RELEASE_TYPE'] = 'draft';
        $env['NATIVEPHP_REPOSITORY_URL'] = 'https://github.com/tibor-src/rowdeck';
        $env['CSC_NAME'] = $identity;

        if ($notary->method() === NotaryMethod::AppleId) {
            $env['NATIVEPHP_APPLE_ID'] = $notary->appleId;
            $env['NATIVEPHP_APPLE_ID_PASS'] = $notary->applePassword;
            $env['NATIVEPHP_APPLE_TEAM_ID'] = $notary->appleTeamId;
        }

        return $env;
    }
}
