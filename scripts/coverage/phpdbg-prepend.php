<?php

declare(strict_types=1);

/**
 * Collector line coverage berbasis phpdbg oplog.
 *
 * PHP 8.6 di lingkungan ini tidak memiliki Xdebug/PCOV, sehingga
 * `php artisan test --coverage` menolak berjalan. phpdbg menyediakan
 * `phpdbg_start_oplog()` / `phpdbg_end_oplog()` yang mencatat baris opcode
 * yang benar-benar dieksekusi, dan `phpdbg_get_executable()` yang memberi
 * daftar baris executable. Kombinasi keduanya setara line coverage.
 *
 * Catatan penting: build phpdbg ini TIDAK menjalankan shutdown function ketika
 * skrip memanggil exit(), dan tidak stabil bila banyak kelas baru di-autoload
 * setelah oplog dihentikan. Karena itu collector dipanggil eksplisit dari
 * `phpdbg-bootstrap.php`, sementara daftar baris executable untuk seluruh
 * file app/ dihitung terpisah oleh `app-executable.php`.
 */
if (PHP_SAPI !== 'phpdbg' || ! function_exists('phpdbg_start_oplog')) {
    return;
}

phpdbg_start_oplog();

/**
 * Hentikan oplog dan simpan data mentah untuk proses ini.
 */
function campusspace_dump_coverage(): void
{
    static $dumped = false;

    if ($dumped) {
        return;
    }

    $dumped = true;

    $root = dirname(__DIR__, 2);
    $appPath = str_replace('\\', '/', realpath($root.'/app') ?: $root.'/app');
    $prefix = $appPath.'/';
    $outputDir = $root.'/storage/app/coverage';

    $hits = phpdbg_end_oplog();

    $normalise = static function (string $path) use ($prefix): ?string {
        // phpdbg mencatat kode yang dieval sebagai "file" dengan nama biner.
        if (str_contains($path, "\0")) {
            return null;
        }

        $normalised = str_replace('\\', '/', $path);

        return str_starts_with($normalised, $prefix) ? substr($normalised, strlen($prefix)) : null;
    };

    $data = ['executable' => [], 'executed' => []];

    foreach ($hits as $file => $lines) {
        $relative = $normalise((string) $file);

        if ($relative !== null) {
            $data['executed'][$relative] = array_values(array_map('intval', array_keys($lines)));
        }
    }

    if (! is_dir($outputDir)) {
        mkdir($outputDir, 0777, true);
    }

    $batch = $GLOBALS['campusspace_coverage_batch'] ?? (string) getmypid();

    file_put_contents(
        $outputDir.'/raw-'.$batch.'.json',
        json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
    );
}

// Fallback untuk skrip yang berakhir normal (tanpa exit()).
register_shutdown_function('campusspace_dump_coverage');
