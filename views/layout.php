<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> — <?= e($storeName) ?></title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <header class="header">
        <img class="logo" src="/assets/shop-logo.svg" alt="Логотип магазина">
        <span class="store-name"><?= e($storeName) ?></span>
        <nav>
            <a href="/">Главная</a>
            <a href="/catalog">Каталог</a>
            <a href="/about">О магазине</a>
            <a href="/cart">Корзина (<span id="cart-count"><?= (int) $cartCount ?></span>)</a>
        </nav>
    </header>

    <main class="main">
        <?php if (!empty($flash)): ?>
            <div class="flash flash-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>
        <?= $content ?>
    </main>

    <footer class="footer">
        &copy; <?= e($storeName) ?>
    </footer>
</body>
</html>
