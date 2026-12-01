<?php

use App\Database\Driver;
use App\Database\PdoEngine;
use Illuminate\Support\Facades\Process;

it('builds mysql pdo options without requiring MYSQL_ATTR_MULTI_STATEMENTS to exist at compile time', function () {
    $options = PdoEngine::pdoOptions(Driver::Mysql);

    expect($options[PDO::ATTR_ERRMODE])->toBe(PDO::ERRMODE_EXCEPTION)
        ->and($options[PDO::ATTR_EMULATE_PREPARES])->toBeFalse();

    $attr = mysqlMultiStatementsAttribute();

    if (is_int($attr)) {
        expect($options[$attr])->toBeFalse();
    }
});

it('omits mysql-only pdo options for sqlite', function () {
    $options = PdoEngine::pdoOptions(Driver::Sqlite);
    $attr = mysqlMultiStatementsAttribute();

    if (is_int($attr)) {
        expect($options)->not->toHaveKey($attr);
    }
});

it('guards mysql pdo constants instead of reading them unguarded', function () {
    $source = file_get_contents(app_path('Database/PdoEngine.php'));

    expect($source)
        ->toContain("extension_loaded('pdo_mysql')")
        ->toContain("defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')")
        ->toContain("defined('Pdo\\\\Mysql::ATTR_MULTI_STATEMENTS')")
        ->not->toContain('$options[PDO::MYSQL_ATTR_MULTI_STATEMENTS]');
});

it('throws a clear error when connecting to mysql without pdo_mysql', function () {
    $zip = base_path('nativephp/binaries/main/mac/arm64/php-8.5.zip');

    if (! is_file($zip)) {
        $this->markTestSkipped('NativePHP default PHP zip is not cached.');
    }

    $dir = sys_get_temp_dir().'/rowdeck-php-'.bin2hex(random_bytes(4));
    mkdir($dir);

    try {
        $archive = new ZipArchive;
        expect($archive->open($zip))->toBeTrue();
        $archive->extractTo($dir);
        $archive->close();

        $php = $dir.'/php';
        chmod($php, 0755);

        $loaded = Process::timeout(15)->run([$php, '-r', 'echo extension_loaded("pdo_mysql") ? "yes" : "no";']);
        expect($loaded->successful())->toBeTrue();

        if ($loaded->output() === 'yes') {
            $this->markTestSkipped('The cached NativePHP PHP binary already includes pdo_mysql.');
        }

        $result = Process::timeout(30)->run([
            $php,
            '-d',
            'display_errors=1',
            '-r',
            'require $argv[1]; $engine = App\Database\PdoEngine::mysql("127.0.0.1", 3306, "root", "", "mysql"); try { $engine->connect(); fwrite(STDERR, "unexpected success"); exit(2); } catch (RuntimeException $e) { echo $e->getMessage(); exit(str_contains($e->getMessage(), "pdo_mysql") ? 0 : 1); }',
            base_path('vendor/autoload.php'),
        ]);

        expect($result->successful())->toBeTrue()
            ->and($result->output())->toContain('pdo_mysql')
            ->and($result->errorOutput())->not->toContain('Undefined constant');
    } finally {
        array_map('unlink', glob($dir.'/*') ?: []);
        @rmdir($dir);
    }
});

it('packages a native php binary that includes pdo_mysql', function () {
    $zip = base_path('php-bin/bin/mac/arm64/php-8.5.zip');

    if (! is_file($zip)) {
        $this->markTestSkipped('Custom NativePHP PHP zip is not present. Run scripts/fetch-php-with-mysql.sh.');
    }

    $dir = sys_get_temp_dir().'/rowdeck-php-mysql-'.bin2hex(random_bytes(4));
    mkdir($dir);

    try {
        $archive = new ZipArchive;
        expect($archive->open($zip))->toBeTrue();
        $archive->extractTo($dir);
        $archive->close();

        $php = $dir.'/php';
        chmod($php, 0755);

        $modules = Process::timeout(15)->run([$php, '-m']);
        $defined = Process::timeout(15)->run([$php, '-r', 'echo defined("PDO::MYSQL_ATTR_MULTI_STATEMENTS") ? "yes" : "no";']);
        $drivers = Process::timeout(15)->run([$php, '-r', 'echo implode(",", PDO::getAvailableDrivers());']);

        expect($modules->successful())->toBeTrue()
            ->and($modules->output())->toContain('pdo_mysql')
            ->and($defined->output())->toBe('yes')
            ->and($drivers->output())->toContain('mysql');
    } finally {
        array_map('unlink', glob($dir.'/*') ?: []);
        @rmdir($dir);
    }
});

function mysqlMultiStatementsAttribute(): ?int
{
    if (defined('Pdo\\Mysql::ATTR_MULTI_STATEMENTS')) {
        $value = constant('Pdo\\Mysql::ATTR_MULTI_STATEMENTS');

        return is_int($value) ? $value : null;
    }

    if (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
        $value = constant('PDO::MYSQL_ATTR_MULTI_STATEMENTS');

        return is_int($value) ? $value : null;
    }

    return null;
}
