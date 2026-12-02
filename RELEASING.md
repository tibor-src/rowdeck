# Releasing Rowdeck

Cut signed macOS builds, unsigned Windows and Linux builds, and updater metadata from this Mac. There is no GitHub Actions release workflow.

```bash
bin/release 1.0.0
# or
composer release -- 1.0.0
# or
php artisan rowdeck:release 1.0.0
```

If Windows or Linux fails, the GitHub Release stays a draft. Publish the Mac build anyway with:

```bash
bin/release 1.0.0 --mac-only
```

## One-time setup

### NativePHP license

Do not commit a NativePHP license key. It lives in 1Password. Put it in local `.env` as `NATIVEPHP_LICENSE_KEY` only if a bundled/secure build needs it.

### PHP binaries with `pdo_mysql`

NativePHP's default PHP zips omit `pdo_mysql`. Fetch StaticPHP 8.5 CLI builds into `php-bin/` (gitignored):

```bash
./scripts/fetch-php-with-mysql.sh
```

That writes `php-bin/bin/<os>/<arch>/php-8.5.zip` for macOS arm64, Linux x64 and arm64, and Windows x64 (`spc-max`; the unix `common` combo is not published for Windows). Set `NATIVEPHP_PHP_BINARY_PATH=php-bin/` in `.env` (the trailing slash matters).

### Developer ID Application certificate

macOS signing uses a **Developer ID Application** identity in the **login** keychain, not an "Apple Development" certificate.

1. Join the [Apple Developer Program](https://developer.apple.com/programs/).
2. Certificates, Identifiers & Profiles → Certificates → Developer ID Application.
3. Install the certificate in the login keychain.

Confirm:

```bash
security find-identity -v -p codesigning
```

You need a line like `Developer ID Application: … (TEAMID)`. The release command fails clearly if that identity is missing.

### Notarization

Pick one. Never commit these values.

**App-specific password** (NativePHP's `afterSign` hook):

```bash
NATIVEPHP_APPLE_ID=you@example.com
NATIVEPHP_APPLE_ID_PASS=app-specific-password
NATIVEPHP_APPLE_TEAM_ID=TEAMID
```

**notarytool keychain profile:**

```bash
xcrun notarytool store-credentials "rowdeck"
# then
NOTARYTOOL_KEYCHAIN_PROFILE=rowdeck
```

**App Store Connect API key:**

```bash
APPLE_API_KEY=/path/to/AuthKey_XXXX.p8
APPLE_API_KEY_ID=XXXX
APPLE_API_ISSUER=xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx
```

The command fails clearly if none of these are set.

### GitHub auth

Publishing uses NativePHP's GitHub updater provider (`tibor-src/rowdeck`). Create a draft release tagged `v<version>`, attach artifacts, then publish it.

Use `gh auth login` as **tibor-src**, or set `GITHUB_TOKEN`. Do not commit the token. `GITHUB_*` keys are stripped from the packaged `.env`.

If SSH `git push` needs 1Password, push over HTTPS as tibor-src:

```bash
gh auth switch -u tibor-src
git -c credential.helper= -c credential.helper='!gh auth git-credential' push
gh auth switch -u siccode-tech
```

### Wine (Windows NSIS from macOS)

Cross-building the unsigned Windows installer needs Wine. NativePHP documents this for NSIS.

```bash
brew install --cask wine-stable
```

Without Wine, the Windows platform is reported as failed. Linux AppImage and the Mac dmg can still be built; pass `--mac-only` to publish Mac (and any other successful platforms already on the draft) without Windows.

Linux arm64 AppImages are not published: NativePHP's artifact name is `Rowdeck-${version}.AppImage` with no arch, so an arm64 build would overwrite the x64 file on the same GitHub Release.

## What the command does

1. Checks the Developer ID Application identity, notarization credentials, and GitHub auth.
2. Fetches PHP binaries with `pdo_mysql`.
3. Ensures a **draft** GitHub Release for `v<version>`.
4. Sets `NATIVEPHP_APP_VERSION` for that run and runs `php artisan native:publish` for macOS arm64, Windows x64, and Linux x64.
5. Signs and notarizes Mac only. Windows and Linux stay unsigned (`CSC_IDENTITY_AUTO_DISCOVERY=false`).
6. Attaches updater metadata (`latest-mac.yml`, `latest.yml`, `latest-linux.yml`) via electron-builder's GitHub provider.
7. Publishes the GitHub Release (clears the draft flag) if Mac succeeded and either every attempted platform succeeded or `--mac-only` was passed.

Do not start a NativePHP rebuild while another install/build is writing `/Applications/Rowdeck.app`. This command writes to `nativephp/electron/dist/` in the repo, not `/Applications`.

## Homebrew

A Homebrew cask is an optional follow-up. It is not part of this release command.
