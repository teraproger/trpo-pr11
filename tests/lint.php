<?php

declare(strict_types=1);

// PHP lint для всех .php файлов проекта. Запуск: php tests/lint.php
$root = dirname(__DIR__);
$failed = 0;
$count = 0;

foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
    $path = str_replace('\\', '/', $file->getPathname());
    if ($file->getExtension() !== 'php' || str_contains($path, '/.git/')) {
        continue;
    }

    $count++;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $output, $code);
    if ($code !== 0) {
        echo "FAIL $path\n" . implode("\n", $output) . "\n";
        $failed++;
    }
    $output = [];
}

echo ($failed === 0 ? 'OK   ' : 'FAIL ') . "проверено файлов: $count, с ошибками: $failed\n";
exit($failed === 0 ? 0 : 1);
