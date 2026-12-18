<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Обёртка над массивом сессии. В bootstrap.php ей передаётся $_SESSION,
 * в проверках — обычный массив, поэтому остальной код не трогает глобальные переменные.
 */
final class Session
{
    private array $data;

    public function __construct(array &$data)
    {
        $this->data = &$data;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function flash(string $type, string $message): void
    {
        $this->data['_flash'] = ['type' => $type, 'message' => $message];
    }

    /** Возвращает сообщение и сразу удаляет его — оно показывается один раз. */
    public function pullFlash(): ?array
    {
        $flash = $this->data['_flash'] ?? null;
        unset($this->data['_flash']);

        return $flash;
    }
}
