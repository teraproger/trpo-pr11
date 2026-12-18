<?php

declare(strict_types=1);

// Проверка сценариев из order_cases.json. Запуск: php tests/check_orders.php
require __DIR__ . '/../src/autoload.php';

use App\Model\Order;
use App\Repository\DeliveryRepository;
use App\Repository\OrderRepository;
use App\Validator\OrderValidator;

$root = dirname(__DIR__);
$validator = new OrderValidator(new DeliveryRepository($root . '/data/delivery_methods.json'));
$cases = json_decode(file_get_contents(__DIR__ . '/data/order_cases.json'), true);

$failed = 0;
$report = function (string $name, bool $ok) use (&$failed): void {
    echo ($ok ? 'OK   ' : 'FAIL ') . $name . "\n";
    $failed += $ok ? 0 : 1;
};

foreach ($cases as $case) {
    $errors = $validator->validate($case['input']);
    $report('order_cases: ' . $case['case'] . ' (ошибок: ' . count($errors) . ')', (count($errors) === 0) === $case['valid']);
}

// Дополнительные сценарии
$report('неизвестный способ доставки отклонён', isset($validator->validate(['name' => 'Иван', 'email' => 'a@b.test', 'delivery' => 'drone'])['delivery']));
$report('курьер без адреса отклонён', isset($validator->validate(['name' => 'Иван', 'email' => 'a@b.test', 'delivery' => 'courier'])['address']));
$report('имя из пробелов считается пустым', isset($validator->validate(['name' => '   ', 'email' => 'a@b.test', 'delivery' => 'pickup'])['name']));

// Запись заказов во временный файл и защита от повреждённого файла
$tmp = sys_get_temp_dir() . '/orders_check_' . getmypid() . '.json';
$repo = new OrderRepository($tmp, $root . '/data/orders_seed.json');
$order = new Order($repo->nextId(), 'Иван', 'ivan@example.test', '', 'pickup', 'Самовывоз', 0, [['product_id' => 1, 'name' => 'Товар', 'price' => 100, 'qty' => 2]], '2026-01-01 10:00:00');
$repo->save($order);
$report('заказ сохранён и читается, итог 200', $repo->find(1)?->getTotal() === 200 && $repo->nextId() === 2);

file_put_contents($tmp, '{broken');
try {
    $repo->save($order);
    $report('повреждённый файл не перезаписывается', false);
} catch (RuntimeException) {
    $report('повреждённый файл не перезаписывается', file_get_contents($tmp) === '{broken');
}
@unlink($tmp);

exit($failed === 0 ? 0 : 1);
