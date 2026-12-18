<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Сопоставляет метод и путь с парой «контроллер — действие».
 * Контроллеры создаются через фабрики, которые передаются в конструктор.
 * HTML Router не формирует.
 */
final class Router
{
    /** @var array<int, array{0: string, 1: string, 2: string, 3: string}> метод, regex, контроллер, действие */
    private array $routes = [];

    /**
     * @param array<string, callable> $factories имя контроллера => функция, создающая объект
     */
    public function __construct(private array $factories)
    {
    }

    public static function fromCsv(string $file, array $factories): self
    {
        $router = new self($factories);

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return $router;
        }

        // Убираем BOM в начале файла и пропускаем строку заголовка.
        $lines[0] = preg_replace('/^\xEF\xBB\xBF/', '', $lines[0]);
        array_shift($lines);

        foreach ($lines as $line) {
            $parts = str_getcsv($line, ';', '"', '');
            if (count($parts) < 4) {
                continue;
            }
            [$method, $path, $controller, $action] = array_map('trim', $parts);
            $router->add($method, $path, $controller, $action);
        }

        return $router;
    }

    /** Путь может содержать параметры вида /product/{id}. */
    public function add(string $method, string $path, string $controller, string $action): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $path) . '$#';
        $this->routes[] = [strtoupper($method), $regex, $controller, $action];
    }

    /** Выполняет запрос; любое неожиданное исключение превращается в страницу 500. */
    public function dispatch(string $method, string $path): void
    {
        try {
            $this->handle($method, $path);
        } catch (\Throwable $e) {
            ($this->factories['ErrorController'])()->serverError($e);
        }
    }

    private function handle(string $method, string $path): void
    {
        foreach ($this->routes as [$routeMethod, $regex, $controller, $action]) {
            if ($routeMethod !== strtoupper($method) || !preg_match($regex, $path, $matches)) {
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[] = $value;
                }
            }

            if (isset($this->factories[$controller])) {
                $object = ($this->factories[$controller])();
                if (method_exists($object, $action)) {
                    $object->$action(...$params);
                    return;
                }
            }
        }

        ($this->factories['ErrorController'])()->notFound();
    }
}
