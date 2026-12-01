<?php

declare(strict_types=1);

/**
 * Hitung daftar baris executable untuk SELURUH file app/.
 *
 * Dijalankan sebagai proses phpdbg terpisah (tanpa oplog) agar file yang tidak
 * pernah tersentuh test tetap masuk denominator coverage. Tidak ada perubahan
 * pada vendor/ atau konfigurasi aplikasi.
 */
$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

$appPath = str_replace('\\', '/', realpath($root.'/app') ?: $root.'/app');
$prefix = $appPath.'/';

$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appPath));

foreach ($files as $file) {
    if (! $file instanceof SplFileInfo || $file->getExtension() !== 'php') {
        continue;
    }

    $relative = substr(str_replace('\\', '/', $file->getPathname()), strlen($prefix), -4);
    $fqcn = 'App\\'.str_replace('/', '\\', $relative);

    try {
        class_exists($fqcn) || interface_exists($fqcn) || trait_exists($fqcn) || enum_exists($fqcn);
    } catch (Throwable) {
        // Lanjutkan ke file berikutnya.
    }
}

$executable = PHP_SAPI === 'phpdbg' && function_exists('phpdbg_get_executable')
    ? phpdbg_get_executable()
    : [];

$map = [];

foreach ($executable as $file => $lines) {
    $path = (string) $file;

    if (str_contains($path, "\0")) {
        continue;
    }

    $normalised = str_replace('\\', '/', $path);

    if (! str_starts_with($normalised, $prefix)) {
        continue;
    }

    $relative = substr($normalised, strlen($prefix));
    $map[$relative] = array_values(array_map('intval', array_keys($lines)));
}

ksort($map);

$outputDir = $root.'/storage/app/coverage';

if (! is_dir($outputDir)) {
    mkdir($outputDir, 0777, true);
}

file_put_contents(
    $outputDir.'/app-executable.json',
    json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
);

echo 'app-executable: '.count($map)." file\n";
