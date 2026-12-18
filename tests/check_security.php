<?php

declare(strict_types=1);

// Проверка security_cases.json. Запуск: php tests/check_security.php
require __DIR__ . '/../src/autoload.php';
require __DIR__ . '/../src/helpers.php';

use App\Core\Session;
use App\Repository\DeliveryRepository;
use App\Repository\ProductRepository;
use App\Service\CartService;
use App\Validator\OrderValidator;

$root = dirname(__DIR__);
$products = new ProductRepository($root . '/data/products.json');
$store = [];
$cart = new CartService($products, new Session($store));
$cases = json_decode(file_get_contents(__DIR__ . '/data/security_cases.json'), true);

$failed = 0;
$report = function (string $name, bool $ok) use (&$failed): void {
    echo ($ok ? 'OK   ' : 'FAIL ') . $name . "\n";
    $failed += $ok ? 0 : 1;
};

foreach ($cases as $case) {
    switch ($case['expected']) {
        case 'escaped':
            $out = e($case['input']);
            $report('HTML экранируется: ' . $out, !str_contains($out, '<') && !str_contains($out, '>'));
            break;
        case 'rejected':
            $report('количество ' . $case['qty'] . ' отклонено', $cart->add(1, $case['qty']) === false && $cart->count() === 0);
            break;
        case 'not_found':
            $report('товар ' . $case['product_id'] . ' не найден', $products->find($case['product_id']) === null && $cart->add($case['product_id']) === false);
            break;
    }
}

// Пустые значения и кавычки
$validator = new OrderValidator(new DeliveryRepository($root . '/data/delivery_methods.json'));
$report('пустая форма заказа даёт ошибки', count($validator->validate([])) === 3);
$report('кавычки экранируются', e('" onmouseover="x') === '&quot; onmouseover=&quot;x');
$report('null и число не ломают e()', e(null) === '' && e(12) === '12');

exit($failed === 0 ? 0 : 1);
