<?php

declare(strict_types=1);

/**
 * Entry point phpdbg untuk menjalankan Pest dengan collector coverage aktif.
 *
 * Dua penyesuaian diperlukan pada build PHP 8.6 ini:
 * 1. `phpdbg -d auto_prepend_file=...` tidak dihormari, jadi collector dimuat
 *    eksplisit lewat require.
 * 2. phpdbg tidak menjalankan shutdown function saat `exit()` dipanggil, dan
 *    binary Pest mengakhiri proses dengan `exit($result)`. Karena itu bin Pest
 *    disalin ke file temporer dengan `exit()` diganti `return`, lalu collector
 *    dipanggil sebelum proses diakhiri. Isi vendor/ tidak diubah.
 */
$root = dirname(__DIR__, 2);

// Oplog menyimpan hit untuk seluruh vendor + app, sehingga kebutuhan memori
// jauh di atas batas default 512 MB. Hanya berlaku pada proses coverage ini.
ini_set('memory_limit', '-1');

require __DIR__.'/phpdbg-prepend.php';

// Argumen internal runner tidak boleh diteruskan ke Pest.
$batch = null;

foreach ($_SERVER['argv'] as $index => $argument) {
    if (str_starts_with((string) $argument, '--coverage-batch=')) {
        $batch = substr((string) $argument, strlen('--coverage-batch='));
        unset($_SERVER['argv'][$index]);
    }
}

$_SERVER['argv'] = array_values($_SERVER['argv']);
$GLOBALS['campusspace_coverage_batch'] = $batch ?? (string) getmypid();

// Pest/Symfony Console memakai argv[0] sebagai nama program.
$_SERVER['argv'][0] = $root.'/vendor/bin/pest';

$source = (string) file_get_contents($root.'/vendor/pestphp/pest/bin/pest');
$source = (string) preg_replace('/^#![^\n]*\n/', '', $source);
$autoload = var_export($root.'/vendor/autoload.php', true);

$source = str_replace(
    [
        '$vendorPath = dirname(__DIR__, 4).\'/vendor/autoload.php\';',
        '$localPath = dirname(__DIR__).\'/vendor/autoload.php\';',
        '(static function () {',
        'exit($result);',
    ],
    [
        '$vendorPath = '.$autoload.';',
        '$localPath = '.$autoload.';',
        '$GLOBALS["campusspace_pest_exit"] = (static function () {',
        'return $result;',
    ],
    $source,
);

$runtime = $root.'/storage/app/coverage/pest-runtime.php';

if (! is_dir(dirname($runtime))) {
    mkdir(dirname($runtime), 0777, true);
}

file_put_contents($runtime, $source);

require $runtime;

$exitCode = (int) ($GLOBALS['campusspace_pest_exit'] ?? 0);
$batch = $GLOBALS['campusspace_coverage_batch'];

// phpdbg build ini melakukan access violation bila proses diakhiri dengan
// exit() setelah oplog dihentikan. Kode hasil test ditulis ke file, lalu
// skrip dibiarkan berakhir normal (collector sudah dipanggil di atas).
file_put_contents(
    $root.'/storage/app/coverage/exit-'.$batch.'.json',
    json_encode(['exit_code' => $exitCode]),
);

campusspace_dump_coverage();

return;
