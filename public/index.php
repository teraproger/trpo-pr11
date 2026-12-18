<?php

declare(strict_types=1);

// Единая точка входа: вся сборка приложения (автозагрузка, session, зависимости) — в src/bootstrap.php.
[$router, $request] = require dirname(__DIR__) . '/src/bootstrap.php';

$router->dispatch($request->method(), $request->path());
