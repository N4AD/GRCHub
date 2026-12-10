<?php

declare(strict_types=1);

/**
 * GRC Hub local demo bootstrap. Run with: php setup.php --serve
 * Existing configuration, reports, uploads, and demo accounts are preserved.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this file from a terminal.');
}

function stopSetup(string $message): never
{
    fwrite(STDERR, "\nSetup dihentikan: {$message}\n");
    exit(1);
}

function showHelp(): void
{
    echo <<<'HELP'
GRC Hub — Laravel + SQLite

  php setup.php                         Siapkan aplikasi tanpa menjalankan server.
  php setup.php --serve                 Siapkan lalu buka server lokal.
  php setup.php --serve --port=8080      Gunakan port berbeda.
  php setup.php --serve --host=0.0.0.0   Dengarkan di semua antarmuka jaringan.

Opsi --host dan --port juga menerima nilai yang dipisahkan spasi.
Alamat default: http://127.0.0.1:8000. Tekan Ctrl+C untuk berhenti.
Membutuhkan PHP 8.3+ dengan SQLite. Lihat README.md untuk ekstensi dan Docker.
Setup berulang mempertahankan data yang sudah ada.

HELP;
}

/** Execute argument arrays directly, without interpolating a shell command. */
function runProcess(array $arguments, string $workingDirectory, ?array $environment = null): void
{
    if (! function_exists('proc_open')) {
        stopSetup('Fungsi proc_open dinonaktifkan di PHP. Aktifkan untuk PHP CLI, atau gunakan Docker sesuai README.md.');
    }

    $process = proc_open(
        $arguments,
        [0 => STDIN, 1 => STDOUT, 2 => STDERR],
        $pipes,
        $workingDirectory,
        $environment,
        ['bypass_shell' => true],
    );

    if (! is_resource($process)) {
        stopSetup('Tidak dapat menjalankan proses: '.implode(' ', $arguments));
    }

    $exitCode = proc_close($process);
    if ($exitCode !== 0) {
        stopSetup('Perintah gagal (kode '.$exitCode.'): '.implode(' ', $arguments).'. Periksa pesan di atas sebelum mencoba lagi.');
    }
}

function ensureDirectory(string $directory): void
{
    if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
        stopSetup('Tidak dapat membuat folder '.$directory.'. Periksa izin tulis folder proyek.');
    }

    if (! is_writable($directory)) {
        stopSetup('Folder tidak dapat ditulis: '.$directory.'. Periksa izin folder untuk pengguna yang menjalankan PHP.');
    }
}

/** Standard Composer installs expose a PHP entry point, including on Windows. */
function findComposer(string $projectRoot): ?string
{
    $candidates = [$projectRoot.DIRECTORY_SEPARATOR.'composer.phar'];
    foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $directory) {
        if ($directory === '') {
            continue;
        }
        $directory = rtrim($directory, '/\\');
        $candidates[] = $directory.DIRECTORY_SEPARATOR.'composer.phar';
        $candidates[] = $directory.DIRECTORY_SEPARATOR.'composer';
    }

    foreach ($candidates as $candidate) {
        if (is_file($candidate) && is_readable($candidate)) {
            return $candidate;
        }
    }

    return null;
}

$options = ['serve' => false, 'host' => '127.0.0.1', 'port' => '8000'];
for ($index = 1; $index < $argc; $index++) {
    $argument = $argv[$index];
    if ($argument === '--help' || $argument === '-h') {
        showHelp();
        exit(0);
    }
    if ($argument === '--serve') {
        $options['serve'] = true;

        continue;
    }
    if (preg_match('/^--(host|port)=(.*)$/', $argument, $match)) {
        $options[$match[1]] = $match[2];

        continue;
    }
    if ($argument === '--host' || $argument === '--port') {
        if (! isset($argv[$index + 1]) || str_starts_with($argv[$index + 1], '--')) {
            stopSetup('Opsi '.$argument.' memerlukan nilai. Gunakan --help untuk petunjuk.');
        }
        $options[substr($argument, 2)] = $argv[++$index];

        continue;
    }
    stopSetup('Opsi tidak dikenal: '.$argument.'. Gunakan --help untuk petunjuk.');
}

if (PHP_VERSION_ID < 80300) {
    stopSetup('PHP 8.3 atau lebih baru diperlukan; yang aktif adalah PHP '.PHP_VERSION.'. Gunakan Laravel Herd (https://herd.laravel.com) atau Docker sesuai README.md.');
}

$requiredExtensions = ['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'mbstring', 'openssl', 'pdo', 'pdo_sqlite', 'session', 'tokenizer', 'xml'];
$missingExtensions = array_values(array_filter($requiredExtensions, fn (string $extension): bool => ! extension_loaded($extension)));
if ($missingExtensions !== []) {
    $ini = php_ini_loaded_file() ?: 'tidak ada php.ini yang dimuat; jalankan php --ini';
    stopSetup('Ekstensi PHP belum tersedia: '.implode(', ', $missingExtensions).'. Aktifkan pada konfigurasi PHP CLI ('.$ini.'), atau gunakan Docker sesuai README.md.');
}

if ($options['host'] !== 'localhost' && filter_var($options['host'], FILTER_VALIDATE_IP) === false) {
    stopSetup('--host harus localhost atau alamat IP yang valid, misalnya 127.0.0.1.');
}
if (! ctype_digit($options['port']) || (int) $options['port'] < 1 || (int) $options['port'] > 65535) {
    stopSetup('--port harus angka antara 1 dan 65535.');
}

$projectRoot = __DIR__;
chdir($projectRoot);
echo "\nGRC Hub — menyiapkan Laravel + SQLite\n";
echo 'PHP '.PHP_VERSION.' • '.$projectRoot."\n\n";

foreach (['storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'storage/app/private', 'bootstrap/cache', 'database'] as $directory) {
    ensureDirectory($projectRoot.DIRECTORY_SEPARATOR.$directory);
}

$envPath = $projectRoot.DIRECTORY_SEPARATOR.'.env';
if (! is_file($envPath)) {
    if (! is_file($projectRoot.'/.env.example') || ! copy($projectRoot.'/.env.example', $envPath)) {
        stopSetup('Tidak dapat membuat .env dari .env.example. Pastikan paket lengkap dan folder proyek dapat ditulis.');
    }
    echo "Konfigurasi .env dibuat.\n";
}

if (! is_file($projectRoot.'/vendor/autoload.php')) {
    $composer = findComposer($projectRoot);
    if ($composer === null) {
        stopSetup('Folder vendor belum tersedia. Gunakan ZIP lengkap, atau instal Composer dari https://getcomposer.org lalu jalankan composer install --no-dev, kemudian ulangi php setup.php --serve. Alternatif: docker compose up --build.');
    }
    echo "Memasang dependensi dari composer.lock...\n";
    runProcess([PHP_BINARY, $composer, 'install', '--no-dev', '--prefer-dist', '--no-interaction', '--optimize-autoloader'], $projectRoot);
}

if (! is_file($projectRoot.'/vendor/autoload.php')) {
    stopSetup('vendor/autoload.php belum tersedia setelah instalasi Composer. Periksa hasil instalasi.');
}

require $projectRoot.'/vendor/autoload.php';
try {
    $fileEnvironment = Dotenv\Dotenv::parse((string) file_get_contents($envPath));
} catch (Throwable $error) {
    stopSetup('.env tidak dapat dibaca: '.$error->getMessage());
}

$processEnvironment = getenv();
$value = static function (string $name, ?string $default = null) use ($processEnvironment, $fileEnvironment): ?string {
    return array_key_exists($name, $processEnvironment)
        ? $processEnvironment[$name]
        : ($fileEnvironment[$name] ?? $default);
};

if (strtolower((string) $value('DB_CONNECTION', 'sqlite')) !== 'sqlite') {
    stopSetup('Launcher demo ini menggunakan DB_CONNECTION=sqlite. Perbaiki .env atau variabel lingkungan sebelum melanjutkan.');
}
if (trim((string) $value('DB_URL', '')) !== '') {
    stopSetup('Hapus DB_URL untuk launcher SQLite ini; gunakan DB_DATABASE jika ingin menentukan lokasi file database.');
}

$databasePath = trim((string) $value('DB_DATABASE', ''));
if ($databasePath === '') {
    $databasePath = $projectRoot.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'database.sqlite';
} elseif ($databasePath === ':memory:') {
    stopSetup('Gunakan file SQLite untuk DB_DATABASE agar data tersimpan setelah server berhenti.');
} elseif (! str_starts_with($databasePath, '/') && ! str_starts_with($databasePath, '\\') && preg_match('/^[A-Za-z]:[\\\\\/]/', $databasePath) !== 1) {
    $databasePath = $projectRoot.DIRECTORY_SEPARATOR.$databasePath;
}

ensureDirectory(dirname($databasePath));
if (! file_exists($databasePath) && ! touch($databasePath)) {
    stopSetup('Tidak dapat membuat database SQLite: '.$databasePath);
}
if (! is_file($databasePath) || ! is_writable($databasePath)) {
    stopSetup('Database harus berupa file yang dapat ditulis: '.$databasePath);
}
$processEnvironment['DB_DATABASE'] = $databasePath;

// Empty external APP_KEY values must not hide a persistent key in .env.
if (isset($processEnvironment['APP_KEY']) && trim($processEnvironment['APP_KEY']) === '') {
    unset($processEnvironment['APP_KEY']);
}
$artisan = static function (array $arguments) use ($projectRoot, &$processEnvironment): void {
    runProcess([PHP_BINARY, $projectRoot.'/artisan', ...$arguments], $projectRoot, $processEnvironment);
};

$artisan(['config:clear', '--no-interaction']);
$appKey = $processEnvironment['APP_KEY'] ?? ($fileEnvironment['APP_KEY'] ?? '');
if (trim((string) $appKey) === '' || strtolower((string) $appKey) === 'null') {
    $artisan(['key:generate', '--force', '--no-interaction']);
    $generatedEnvironment = Dotenv\Dotenv::parse((string) file_get_contents($envPath));
    $generatedKey = (string) ($generatedEnvironment['APP_KEY'] ?? '');
    if (! str_starts_with($generatedKey, 'base64:') || strlen((string) base64_decode(substr($generatedKey, 7), true)) !== 32) {
        stopSetup('APP_KEY belum berhasil dibuat. Pastikan .env dapat ditulis dan memuat baris APP_KEY= yang kosong, lalu ulangi setup.');
    }
}

$artisan(['migrate', '--force', '--no-interaction']);
$artisan(['db:seed', '--force', '--no-interaction']);

echo "\nSiap. Data tersimpan di: {$databasePath}\n";
if (filter_var($value('GRC_DEMO', 'true'), FILTER_VALIDATE_BOOL)) {
    echo "Login Employee: andi@grchub.test\n";
    echo "Login GRC Officer: nadia@grchub.test\n";
    echo "Password awal demo: GrcDemo!2026 (perubahan password yang sudah dibuat tetap berlaku).\n";
} else {
    echo "Mode demo nonaktif; tidak ada akun atau laporan contoh baru yang dibuat.\n";
}

if ($options['serve']) {
    $displayHost = in_array($options['host'], ['0.0.0.0', '::'], true) ? '127.0.0.1' : $options['host'];
    if (str_contains($displayHost, ':')) {
        $displayHost = '['.$displayHost.']';
    }
    echo "\nBuka http://{$displayHost}:{$options['port']} — tekan Ctrl+C untuk berhenti.\n\n";
    $listenHost = str_contains($options['host'], ':') ? '['.$options['host'].']' : $options['host'];
    $artisan(['serve', '--host='.$listenHost, '--port='.$options['port'], '--tries=1', '--no-reload', '--no-interaction']);
} else {
    echo "\nJalankan server: php setup.php --serve\n";
}
