<?php

use App\Release\GithubDraftRelease;
use App\Release\MacDmgNotary;
use App\Release\NativePhpPublisher;
use App\Release\NativePhpPublishResult;
use App\Release\PhpBinaryFetcher;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;

function fakeDeveloperIdIdentity(): void
{
    Process::preventStrayProcesses();
    Process::fake([
        '*' => function (PendingProcess $process) {
            $line = is_array($process->command) ? implode(' ', $process->command) : (string) $process->command;

            if (str_contains($line, 'security')) {
                return Process::result(
                    output: '  1) HASH "Developer ID Application: Tibor (TEAMID)"'.PHP_EOL,
                );
            }

            if (str_contains($line, 'which')) {
                return Process::result(exitCode: 1);
            }

            if (str_contains($line, 'gh')) {
                return Process::result(output: "ghs_test_token\n");
            }

            return Process::result();
        },
    ]);
}

function setNotaryProfile(): void
{
    app('config')->set('nativephp.notary.keychain_profile', 'rowdeck');
}

function bindReleaseFakes(?NativePhpPublisher $publisher = null): NativePhpPublisher
{
    $publisher ??= new class implements NativePhpPublisher
    {
        /** @var list<array{os: string, arch: string}> */
        public array $calls = [];

        public function publish(string $os, string $arch, array $env): NativePhpPublishResult
        {
            $this->calls[] = ['os' => $os, 'arch' => $arch];

            return new NativePhpPublishResult(ok: true, output: '');
        }
    };

    $fetcher = Mockery::mock(PhpBinaryFetcher::class);
    $fetcher->shouldReceive('ensure')->zeroOrMoreTimes();

    $github = Mockery::mock(GithubDraftRelease::class);
    $github->shouldReceive('ensureDraft')->zeroOrMoreTimes();
    $github->shouldReceive('publish')->zeroOrMoreTimes();

    $notary = Mockery::mock(MacDmgNotary::class);
    $notary->shouldReceive('stapleAndNotarizeIfNeeded')->zeroOrMoreTimes();

    app()->instance(PhpBinaryFetcher::class, $fetcher);
    app()->instance(GithubDraftRelease::class, $github);
    app()->instance(NativePhpPublisher::class, $publisher);
    app()->instance(MacDmgNotary::class, $notary);

    return $publisher;
}

it('fails clearly when the Developer ID Application certificate is missing', function () {
    Process::preventStrayProcesses();
    Process::fake([
        '*' => Process::result(
            output: '  1) HASH "Apple Development: apple@ghostway.net (U3T4PSQY48)"'.PHP_EOL,
        ),
    ]);

    $this->artisan('rowdeck:release', ['version' => '1.0.0'])
        ->expectsOutputToContain('Developer ID Application certificate is missing')
        ->assertFailed();
});

it('fails clearly when notarization credentials are missing', function () {
    Process::preventStrayProcesses();
    Process::fake([
        '*' => Process::result(
            output: '  1) HASH "Developer ID Application: Tibor (TEAMID)"'.PHP_EOL,
        ),
    ]);

    $this->artisan('rowdeck:release', ['version' => '1.0.0'])
        ->expectsOutputToContain('Notarization credentials are missing')
        ->assertFailed();
});

it('fails clearly on a version that is not semver', function () {
    $this->artisan('rowdeck:release', ['version' => 'latest'])
        ->expectsOutputToContain('must be SemVer')
        ->assertFailed();
});

it('reports a Windows Wine failure and refuses to publish without --mac-only', function () {
    fakeDeveloperIdIdentity();
    setNotaryProfile();

    $publisher = new class implements NativePhpPublisher
    {
        /** @var list<string> */
        public array $oses = [];

        public function publish(string $os, string $arch, array $env): NativePhpPublishResult
        {
            $this->oses[] = $os;

            return new NativePhpPublishResult(ok: true, output: '');
        }
    };

    $github = Mockery::mock(GithubDraftRelease::class);
    $github->shouldReceive('ensureDraft')->once();
    $github->shouldReceive('publish')->never();

    $fetcher = Mockery::mock(PhpBinaryFetcher::class);
    $fetcher->shouldReceive('ensure')->once();

    $this->app->instance(PhpBinaryFetcher::class, $fetcher);
    $this->app->instance(GithubDraftRelease::class, $github);
    $this->app->instance(NativePhpPublisher::class, $publisher);
    $notary = Mockery::mock(MacDmgNotary::class);
    $notary->shouldReceive('stapleAndNotarizeIfNeeded')->never();
    $this->app->instance(MacDmgNotary::class, $notary);

    $this->artisan('rowdeck:release', ['version' => '1.0.0'])
        ->expectsOutputToContain('Wine is required')
        ->expectsOutputToContain('--mac-only')
        ->assertFailed();

    expect($publisher->oses)->toBe(['mac', 'linux']);
});

it('publishes only macOS when --mac-only is passed', function () {
    fakeDeveloperIdIdentity();
    setNotaryProfile();

    $publisher = bindReleaseFakes();

    $this->artisan('rowdeck:release', ['version' => '1.0.0', '--mac-only' => true])
        ->expectsOutputToContain('Published v1.0.0')
        ->assertSuccessful();

    expect($publisher->calls)->toBe([
        ['os' => 'mac', 'arch' => 'arm64'],
    ]);
});
