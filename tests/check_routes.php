<?php

declare(strict_types=1);

// Проверка route_tests.csv по HTTP. Сначала запустите сервер: php -S localhost:8000 -t public
// Затем: php tests/check_routes.php http://localhost:8000
$base = rtrim($argv[1] ?? 'http://localhost:8000', '/');

function httpStatus(string $base, string $method, string $path): int
{
    $http = ['method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 5];
    if ($method === 'POST') {
        $http['header'] = "Content-Type: application/x-www-form-urlencoded\r\n";
        $http['content'] = '';
    }

    @file_get_contents($base . $path, false, stream_context_create(['http' => $http]));
    preg_match('#HTTP/\S+ (\d{3})#', $http_response_header[0] ?? '', $m);

    return (int) ($m[1] ?? 0);
}

$lines = file(__DIR__ . '/data/route_tests.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$lines[0] = preg_replace('/^\xEF\xBB\xBF/', '', $lines[0]);
array_shift($lines);

$checks = [];
foreach ($lines as $line) {
    [$method, $path, $expected] = str_getcsv($line, ';', '"', '');
    $checks[] = [$method, $path, (int) $expected];
}

// Дополнительно: изменение состояния через GET запрещено, неизвестные id дают 404.
$checks[] = ['GET', '/cart/add', 404];
$checks[] = ['GET', '/cart/remove', 404];
$checks[] = ['GET', '/product/99999', 404];
$checks[] = ['GET', '/order/99999', 404];
$checks[] = ['POST', '/cart/add', 302];
$checks[] = ['GET', '/missing', 404];

$failed = 0;
foreach ($checks as [$method, $path, $expected]) {
    $actual = httpStatus($base, $method, $path);
    $ok = $actual === $expected;
    echo ($ok ? 'OK   ' : 'FAIL ') . "$method $path -> $actual (ожидали $expected)\n";
    $failed += $ok ? 0 : 1;
}

exit($failed === 0 ? 0 : 1);
