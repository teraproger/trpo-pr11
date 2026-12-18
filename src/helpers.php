<?php

declare(strict_types=1);

/**
 * Экранирование строки для вывода в HTML. Используется во всех представлениях
 * вместо длинного htmlspecialchars(..., ENT_QUOTES, 'UTF-8').
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
