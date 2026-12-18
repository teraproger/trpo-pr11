<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\View;
use Throwable;

final class ErrorController
{
    /** @param bool $debug true — показывать текст исключения (только для локального режима) */
    public function __construct(
        private View $view,
        private bool $debug
    ) {
    }

    /** Единый обработчик неизвестного маршрута. */
    public function notFound(): void
    {
        $this->view->render('404', ['title' => 'Страница не найдена'], 404);
    }

    /** Неожиданная ошибка: подробности видны только в локальном режиме. */
    public function serverError(Throwable $e): void
    {
        error_log(get_class($e) . ': ' . $e->getMessage());

        $this->view->render('500', [
            'title' => 'Ошибка сервера',
            'details' => $this->debug ? get_class($e) . ': ' . $e->getMessage() : null,
        ], 500);
    }
}
