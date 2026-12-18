<h1>Заказ оформлен</h1>
<p>Спасибо! Номер вашего заказа: <strong>№<?= $order->getId() ?></strong></p>
<p>Способ доставки: <?= e($order->getDeliveryTitle()) ?></p>
<p class="total">Итого к оплате: <strong><?= e($total) ?></strong></p>
<p><a href="/catalog">Вернуться в каталог</a></p>
