<?php

declare(strict_types=1);

namespace App\Core;

/**
 * HTTP-слой: единственное место, которое знает про $_GET, $_POST и $_SERVER.
 * Контроллеры получают данные запроса только через этот класс.
 */
final class Request
{
    public function __construct(
        private array $query,
        private array $post,
        private array $server
    ) {
    }

    public static function fromGlobals(): self
    {
        return new self($_GET, $_POST, $_SERVER);
    }

    public function method(): string
    {
        return strtoupper((string) ($this->server['REQUEST_METHOD'] ?? 'GET'));
    }

    public function path(): string
    {
        return parse_url((string) ($this->server['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    }

    /** Параметр из query string (?a=b). */
    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /** Поле из тела POST-запроса. */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }
}
