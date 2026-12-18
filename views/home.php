<h1><?= e($storeName) ?></h1>
<p class="tagline"><?= e($tagline) ?></p>

<section id="benefits">
    <h2>Преимущества</h2>
    <?php if (empty($benefits)): ?>
        <p class="empty">Список преимуществ пока пуст.</p>
    <?php else: ?>
        <ul class="benefits">
            <?php foreach ($benefits as $benefit): ?>
                <li><?= e($benefit) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
