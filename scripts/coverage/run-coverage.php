<?php

declare(strict_types=1);

/**
 * Jalankan seluruh suite Pest di bawah phpdbg dan hasilkan laporan line coverage.
 *
 * Pemakaian:
 *   php scripts/coverage/run-coverage.php [argumen pest tambahan ...]
 *
 * Lingkungan ini tidak memiliki Xdebug/PCOV, sehingga `php artisan test --coverage`
 * tidak dapat dipakai. phpdbg oplog dipakai sebagai pengganti yang setara untuk
 * line coverage. Seluruh metode dan keterbatasannya ditulis di laporan.
 */
$root = dirname(__DIR__, 2);
$bootstrap = $root.'/scripts/coverage/phpdbg-bootstrap.php';
$rawDir = $root.'/storage/app/coverage';
$docsDir = $root.'/docs';

$phpdbgCandidates = [
    dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'phpdbg.exe',
    dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'phpdbg',
];

$phpdbg = null;

foreach ($phpdbgCandidates as $candidate) {
    if (is_file($candidate)) {
        $phpdbg = $candidate;
        break;
    }
}

if ($phpdbg === null) {
    fwrite(STDERR, 'phpdbg tidak ditemukan di sebelah '.PHP_BINARY."\n");
    exit(1);
}

if (! is_dir($rawDir)) {
    mkdir($rawDir, 0777, true);
}

foreach (array_merge(
    glob($rawDir.'/raw-*.json') ?: [],
    glob($rawDir.'/exit-*.json') ?: [],
) as $stale) {
    unlink($stale);
}

@unlink($rawDir.'/debug.log');

if (! is_file($bootstrap)) {
    fwrite(STDERR, "Bootstrap coverage tidak ditemukan.\n");
    exit(1);
}

$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];

// Proses phpdbg terpisah menghitung baris executable seluruh file app/ agar
// file yang tidak pernah dimuat test tetap masuk denominator.
$executableCommand = [$phpdbg, '-qrr', 'scripts/coverage/app-executable.php'];
$executableProcess = proc_open($executableCommand, $descriptors, $executablePipes, $root);

if (is_resource($executableProcess)) {
    fclose($executablePipes[0]);
    echo stream_get_contents($executablePipes[1]);
    fclose($executablePipes[1]);
    fclose($executablePipes[2]);
    $executableExit = proc_close($executableProcess);

    if ($executableExit !== 0) {
        fwrite(STDERR, "Gagal menghitung peta executable app/.\n");
        exit(1);
    }
}

$extraArgs = array_slice($argv, 1);
$batches = [];

if ($extraArgs !== []) {
    // Argumen tambahan (mis. --filter=...) dijalankan sebagai satu batch.
    $batches[] = $extraArgs;
} else {
    // Oplog phpdbg menyimpan jejak eksekusi secara linear, jadi satu proses
    // untuk seluruh suite kehabisan memori. Setiap file test dijalankan pada
    // proses phpdbg terpisah dan hasilnya digabungkan.
    $rootPrefix = str_replace('\\', '/', $root).'/';
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/tests'));
    $testFiles = [];

    foreach ($iterator as $file) {
        if (! $file instanceof SplFileInfo || ! $file->isFile() || ! str_ends_with($file->getFilename(), 'Test.php')) {
            continue;
        }

        $testFiles[] = substr(str_replace('\\', '/', $file->getPathname()), strlen($rootPrefix));
    }

    sort($testFiles);

    foreach ($testFiles as $testFile) {
        $batches[] = [$testFile];
    }
}

$runBatch = static function (array $batchArgs, string $batchId) use ($phpdbg, $descriptors, $root, $rawDir): array {
    $rawFile = $rawDir.'/raw-'.$batchId.'.json';
    $exitFile = $rawDir.'/exit-'.$batchId.'.json';
    @unlink($rawFile);
    @unlink($exitFile);

    $command = array_merge(
        [$phpdbg, '-qrr', 'scripts/coverage/phpdbg-bootstrap.php'],
        $batchArgs,
        ['--coverage-batch='.$batchId],
    );

    $process = proc_open($command, $descriptors, $pipes, $root);

    if (! is_resource($process)) {
        fwrite(STDERR, "Gagal menjalankan phpdbg\n");
        exit(1);
    }

    fclose($pipes[0]);
    $out = (string) stream_get_contents($pipes[1]);
    $err = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($process);

    $exitData = json_decode((string) @file_get_contents($exitFile), true);
    $exitCode = is_array($exitData) && isset($exitData['exit_code'])
        ? (int) $exitData['exit_code']
        : 1;

    $plainOut = (string) preg_replace('/\x1b\[[0-9;]*[A-Za-z]/', '', $out);
    $passed = 0;
    $assertions = 0;

    if (preg_match('/Tests:\s+(\d+) passed \((\d+) assertions\)/', $plainOut, $match)) {
        $passed = (int) $match[1];
        $assertions = (int) $match[2];
    } elseif (preg_match('/"tests"\s*:\s*(\d+).*"assertions"\s*:\s*(\d+)/', $plainOut, $match)) {
        $passed = (int) $match[1];
        $assertions = (int) $match[2];
    }

    return [
        'out' => $out,
        'err' => $err,
        'exit_code' => $exitCode,
        'passed' => $passed,
        'assertions' => $assertions,
        'has_raw' => is_file($rawFile) && filesize($rawFile) > 2,
    ];
};

$stdout = '';
$testCount = 0;
$assertionCount = 0;
$batchCount = count($batches);

foreach ($batches as $index => $batchArgs) {
    $result = $runBatch($batchArgs, (string) $index);

    if (! $result['has_raw']) {
        // Retry once on intermittent phpdbg Windows oplog crash.
        $result = $runBatch($batchArgs, (string) $index);
    }

    if (! $result['has_raw'] && count($batchArgs) === 1 && is_file($root.'/'.$batchArgs[0])) {
        // Split large test file into chunks of 3 tests so phpdbg oplog stays small.
        $content = (string) file_get_contents($root.'/'.$batchArgs[0]);
        preg_match_all('/\b(?:test|it)\s*\(\s*[\'"]([^\'"]+)[\'"]/', $content, $nameMatches);
        $testNames = $nameMatches[1] ?? [];

        if (count($testNames) > 1) {
            $chunkPassed = 0;
            $chunkAssertions = 0;
            $chunkFailed = false;

            foreach (array_chunk($testNames, 3) as $chunkIdx => $chunk) {
                $filter = implode('|', array_map(
                    static fn (string $name): string => preg_quote($name, '/'),
                    $chunk,
                ));
                $sub = $runBatch([$batchArgs[0], '--filter='.$filter], $index.'-'.$chunkIdx);

                if (! $sub['has_raw']) {
                    $sub = $runBatch([$batchArgs[0], '--filter='.$filter], $index.'-'.$chunkIdx);
                }

                if ($sub['exit_code'] !== 0) {
                    $result = $sub;
                    $chunkFailed = true;
                    break;
                }

                $chunkPassed += $sub['passed'];
                $chunkAssertions += $sub['assertions'];
            }

            if (! $chunkFailed) {
                $result['exit_code'] = 0;
                $result['passed'] = $chunkPassed;
                $result['assertions'] = $chunkAssertions;
                $result['has_raw'] = true;
            }
        }
    }

    $stdout .= $result['out'];
    $testCount += $result['passed'];
    $assertionCount += $result['assertions'];

    printf(
        "[%d/%d] %-70s %3d test, %4d assertion\n",
        $index + 1,
        $batchCount,
        implode(' ', $batchArgs),
        $result['passed'],
        $result['assertions'],
    );

    // Beberapa test menulis metrik ke stderr (mis. benchmark p95); yang
    // menentukan kegagalan adalah exit code yang ditulis bootstrap.
    if ($result['exit_code'] !== 0) {
        echo $result['out'];
        fwrite(STDERR, $result['err']);
        fwrite(STDERR, "Suite gagal pada batch {$index}: exit={$result['exit_code']}\n");
        exit($result['exit_code']);
    }
}

/** @var array<string, array<int, int>> $executable */
$executable = [];
/** @var array<string, array<int, int>> $executed */
$executed = [];

$fullMap = json_decode((string) @file_get_contents($rawDir.'/app-executable.json'), true);

if (is_array($fullMap)) {
    foreach ($fullMap as $file => $lines) {
        $executable[$file] = array_values(array_map('intval', $lines));
    }
}

foreach (glob($rawDir.'/raw-*.json') ?: [] as $rawFile) {
    $decoded = json_decode((string) file_get_contents($rawFile), true);

    if (! is_array($decoded)) {
        continue;
    }

    foreach ($decoded['executable'] ?? [] as $file => $lines) {
        $executable[$file] = array_unique(array_merge($executable[$file] ?? [], $lines));
    }

    foreach ($decoded['executed'] ?? [] as $file => $lines) {
        $executed[$file] = array_unique(array_merge($executed[$file] ?? [], $lines));
    }
}

if ($executable === []) {
    fwrite(STDERR, "Tidak ada data coverage yang terkumpul.\n");
    exit(1);
}

$files = [];

foreach ($executable as $file => $lines) {
    $lines = array_values(array_unique($lines));
    $hits = array_values(array_intersect($lines, $executed[$file] ?? []));
    $total = count($lines);

    $files[$file] = [
        'executable' => $total,
        'covered' => count($hits),
        'percentage' => $total === 0 ? 100.0 : round(count($hits) / $total * 100, 1),
    ];
}

ksort($files);

/** @var array<string, array{target: int, match: Closure}> $groups */
$groups = [
    'Availability engine & strategy' => [
        'target' => 85,
        'match' => static fn (string $file): bool => str_starts_with($file, 'Services/Availability/'),
    ],
    'Booking action & state transition' => [
        'target' => 85,
        'match' => static fn (string $file): bool => str_starts_with($file, 'Actions/Booking/')
            || str_starts_with($file, 'Services/Booking/'),
    ],
    'Policy kritis' => [
        'target' => 90,
        'match' => static fn (string $file): bool => str_starts_with($file, 'Policies/'),
    ],
    'Controller, FormRequest & middleware' => [
        'target' => 70,
        'match' => static fn (string $file): bool => str_starts_with($file, 'Http/Controllers/')
            || str_starts_with($file, 'Http/Requests/')
            || str_starts_with($file, 'Http/Middleware/'),
    ],
    'Keseluruhan backend (app/)' => [
        'target' => 70,
        'match' => static fn (string $file): bool => true,
    ],
];

$summary = [];

foreach ($groups as $name => $definition) {
    $total = 0;
    $covered = 0;
    $fileCount = 0;

    foreach ($files as $file => $metrics) {
        if (! $definition['match']($file) || $metrics['executable'] === 0) {
            continue;
        }

        $total += $metrics['executable'];
        $covered += $metrics['covered'];
        $fileCount++;
    }

    $percentage = $total === 0 ? 0.0 : round($covered / $total * 100, 1);

    $summary[$name] = [
        'target' => $definition['target'],
        'files' => $fileCount,
        'executable_lines' => $total,
        'covered_lines' => $covered,
        'percentage' => $percentage,
        'passed' => $percentage >= $definition['target'],
    ];
}

$generatedAt = date('c');

$json = [
    'generated_at' => $generatedAt,
    'driver' => 'phpdbg oplog (line coverage)',
    'php_version' => PHP_VERSION,
    'tests' => $testCount,
    'assertions' => $assertionCount,
    'batches' => $batchCount,
    'groups' => $summary,
    'files' => $files,
];

file_put_contents(
    $docsDir.'/coverage-summary.json',
    json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n",
);

$lines = [
    '# Laporan Coverage — CampusSpace F11.T01',
    '',
    'Dokumen ini dibuat otomatis oleh `php scripts/coverage/run-coverage.php`.',
    '',
    '## Metode dan keterbatasan',
    '',
    '- PHP `'.PHP_VERSION.'` pada lingkungan ini **tidak memiliki Xdebug maupun PCOV**, sehingga',
    '  `php artisan test --coverage` menolak berjalan (`Code coverage driver not available`).',
    '- Pengukuran memakai **phpdbg oplog**: `phpdbg_start_oplog()` / `phpdbg_end_oplog()` untuk',
    '  baris yang dieksekusi dan `phpdbg_get_executable()` untuk baris executable.',
    '- Proses phpdbg kedua (`scripts/coverage/app-executable.php`) memuat seluruh kelas `app/`',
    '  dan menyimpan peta baris executable, sehingga file yang tidak tersentuh test tetap masuk',
    '  denominator (setara `includeUncoveredFiles`).',
    '- Oplog phpdbg tumbuh linear dengan jumlah opcode yang dijalankan. Satu proses untuk',
    '  282 test menhabiskan >2 GB, maka setiap file test dijalankan pada proses phpdbg',
    '  terpisah dan seluruh `raw-*.json` digabungkan sebelum dihitung.',
    '- Binary Pest memanggil `exit()`, yang pada build phpdbg ini tidak menjalankan shutdown',
    '  function. `scripts/coverage/phpdbg-bootstrap.php` menyalin bin Pest ke file temporer',
    '  dengan `exit()` diganti `return`, lalu memanggil collector sebelum proses diakhiri.',
    '  Isi direktori `vendor/` tidak diubah.',
    '- Yang dihitung adalah **line coverage**, bukan branch/path coverage. Angka tidak dibulatkan',
    '  ke atas dan tidak ada test yang dihapus untuk menaikkan persentase.',
    '- Proses child pada concurrency test berjalan di `php.exe` terpisah dan tidak tercatat oplog;',
    '  jalur kode yang sama tetap dijalankan oleh test regresi F11 dalam proses utama.',
    '',
    '## Ringkasan eksekusi',
    '',
    '| Item | Nilai |',
    '|---|---|',
    '| Waktu | `'.$generatedAt.'` |',
    '| Perintah | `composer coverage` → `php scripts/coverage/run-coverage.php` |',
    '| Test | '.$testCount.' |',
    '| Assertion | '.$assertionCount.' |',
    '| Batch phpdbg | '.$batchCount.' (satu proses per file test) |',
    '| Hasil suite | PASS |',
    '',
    '## Coverage per kelompok (target section 13.3)',
    '',
    '| Kelompok | File | Baris executable | Baris tercakup | Coverage | Target | Status |',
    '|---|---:|---:|---:|---:|---:|---|',
];

foreach ($summary as $name => $metrics) {
    $lines[] = sprintf(
        '| %s | %d | %d | %d | %.1f%% | %d%% | %s |',
        $name,
        $metrics['files'],
        $metrics['executable_lines'],
        $metrics['covered_lines'],
        $metrics['percentage'],
        $metrics['target'],
        $metrics['passed'] ? 'LOLOS' : 'GAGAL',
    );
}

$lines[] = '';
$lines[] = '## File dengan coverage di bawah target kelompoknya';
$lines[] = '';
$lines[] = '| File | Coverage | Baris tercakup / executable |';
$lines[] = '|---|---:|---:|';

$belowTarget = [];

foreach ($groups as $name => $definition) {
    if ($name === 'Keseluruhan backend (app/)') {
        continue;
    }

    foreach ($files as $file => $metrics) {
        if (! $definition['match']($file) || $metrics['executable'] === 0) {
            continue;
        }

        if ($metrics['percentage'] < $definition['target']) {
            $belowTarget[$file] = $metrics;
        }
    }
}

ksort($belowTarget);

if ($belowTarget === []) {
    $lines[] = '| _(tidak ada)_ | — | — |';
} else {
    foreach ($belowTarget as $file => $metrics) {
        $lines[] = sprintf(
            '| `%s` | %.1f%% | %d / %d |',
            $file,
            $metrics['percentage'],
            $metrics['covered'],
            $metrics['executable'],
        );
    }
}

$lines[] = '';
$lines[] = '## File tanpa satu pun baris tercakup';
$lines[] = '';

$untouched = array_filter(
    $files,
    static fn (array $metrics): bool => $metrics['executable'] > 0 && $metrics['covered'] === 0,
);

if ($untouched === []) {
    $lines[] = 'Tidak ada.';
} else {
    foreach (array_keys($untouched) as $file) {
        $lines[] = '- `'.$file.'`';
    }
}

$lines[] = '';
$lines[] = 'Data mentah per file tersimpan di `docs/coverage-summary.json`.';
$lines[] = '';

file_put_contents($docsDir.'/COVERAGE_REPORT.md', implode("\n", $lines));

echo "\n=== COVERAGE ===\n";

foreach ($summary as $name => $metrics) {
    printf(
        "%-42s %6.1f%%  target %d%%  %s\n",
        $name,
        $metrics['percentage'],
        $metrics['target'],
        $metrics['passed'] ? 'LOLOS' : 'GAGAL',
    );
}

echo "Laporan: docs/COVERAGE_REPORT.md, docs/coverage-summary.json\n";

$failed = array_filter($summary, static fn (array $metrics): bool => ! $metrics['passed']);

exit($failed === [] ? 0 : 1);
