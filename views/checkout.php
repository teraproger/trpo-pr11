<h1>Оформление заказа</h1>

<?php if (!empty($formError)): ?>
    <div class="flash flash-error"><?= e($formError) ?></div>
<?php endif; ?>

<section>
    <h2>Состав заказа</h2>
    <ul>
        <?php foreach ($items as $item): ?>
            <li><?= e($item->getProduct()->getName()) ?> × <?= $item->getQuantity() ?> — <?= e($item->getFormattedTotal()) ?></li>
        <?php endforeach; ?>
    </ul>
    <p>Товары: <strong><?= e($cartTotal) ?></strong> (доставка добавится к итогу)</p>
</section>

<form method="post" action="/checkout" class="form" novalidate>
    <p>
        <label>Имя<br>
            <input type="text" name="name" value="<?= e($old['name'] ?? '') ?>">
        </label>
        <?php if (isset($errors['name'])): ?><span class="error"><?= e($errors['name']) ?></span><?php endif; ?>
    </p>
    <p>
        <label>Email<br>
            <input type="text" name="email" value="<?= e($old['email'] ?? '') ?>">
        </label>
        <?php if (isset($errors['email'])): ?><span class="error"><?= e($errors['email']) ?></span><?php endif; ?>
    </p>
    <p>
        <label>Способ доставки<br>
            <select name="delivery">
                <option value="">— выберите —</option>
                <?php foreach ($deliveries as $method): ?>
                    <option value="<?= e($method->getId()) ?>"<?= ($old['delivery'] ?? '') === $method->getId() ? ' selected' : '' ?>>
                        <?= e($method->getTitle()) ?> (<?= $method->getPrice() ?> ₽)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if (isset($errors['delivery'])): ?><span class="error"><?= e($errors['delivery']) ?></span><?php endif; ?>
    </p>
    <p>
        <label>Адрес доставки (для платной доставки)<br>
            <input type="text" name="address" value="<?= e($old['address'] ?? '') ?>">
        </label>
        <?php if (isset($errors['address'])): ?><span class="error"><?= e($errors['address']) ?></span><?php endif; ?>
    </p>
    <!-- CSRF-токен будет добавлен здесь позже, см. README -->
    <button type="submit">Оформить заказ</button>
</form>
