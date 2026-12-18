<h1>Каталог</h1>

<div class="filters">
    <p>Категория:
        <?php foreach ($categoryLinks as $link): ?>
            <a class="chip<?= $link['active'] ? ' active' : '' ?>" href="<?= e($link['url']) ?>"><?= e($link['title']) ?></a>
        <?php endforeach; ?>
    </p>
    <p>Сортировка:
        <?php foreach ($sortLinks as $link): ?>
            <a class="chip<?= $link['active'] ? ' active' : '' ?>" href="<?= e($link['url']) ?>"><?= e($link['title']) ?></a>
        <?php endforeach; ?>
    </p>
</div>

<?php if (empty($items)): ?>
    <p class="empty">В этой категории товаров нет.</p>
<?php else: ?>
    <div class="cards">
        <?php foreach ($items as $item): ?>
            <article class="card">
                <h2><a href="/product/<?= $item->getId() ?>"><?= e($item->getName()) ?></a></h2>
                <p class="category"><?= e($categoryNames[$item->getCategoryId()] ?? 'Без категории') ?></p>
                <p class="price"><?= e($item->getFormattedPrice()) ?></p>
                <form method="post" action="/cart/add">
                    <input type="hidden" name="product_id" value="<?= $item->getId() ?>">
                    <button type="submit">В корзину</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
