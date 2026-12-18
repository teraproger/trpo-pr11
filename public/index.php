<?php

declare(strict_types=1);

// Единая точка входа: вся сборка приложения (автозагрузка, session, зависимости) — в src/bootstrap.php.
$router = require dirname(__DIR__) . '/src/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$router->dispatch($method, $path);
