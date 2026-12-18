<?php session_start(); ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Избранное — MusicShop</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/animations.css">
    <link rel="stylesheet" href="css/shop.css">
</head>
<body>
<header class="header">
    <div class="header-inner">
        <a href="index.php" class="logo">Music<span>Shop</span></a>
        <nav class="nav">
            <a href="index.php">Главная</a>
            <a href="catalog.php">Каталог</a>
            <a href="favorites.php" class="active">Избранное</a>
            <a href="request.php">Заявка</a>
        </nav>
        <div class="header-actions">
            <a href="cart.php" class="cart-btn" aria-label="Корзина">Корзина<span class="cart-badge" id="cart-badge" style="display:none">0</span></a>
            <div id="auth-area"></div>
        </div>
    </div>
</header>
<main class="container page-transition">
    <div class="page-intro"><span class="eyebrow">Личная подборка</span><h1 class="page-title">Избранное</h1>
    <p>Сохранённые инструменты всегда под рукой. Товаров <span data-favorites-count>0</span>.</p></div>
    <div class="product-grid" id="favorites-grid"></div>
</main>
<footer class="footer"><div class="footer-bottom">© 2026 MusicShop. Все права защищены.</div></footer>
<script src="js/main.js"></script>
<script src="js/shop.js"></script>
<script>
    async function renderFavorites() {
        await shopFavorites.ready;
        const grid = document.getElementById('favorites-grid');
        const ids = [...shopFavorites.ids];
        if (!ids.length) {
            grid.innerHTML = '<div class="empty-state"><h2>Пока ничего нет</h2><p>Нажмите на сердечко на карточке инструмента, чтобы сохранить его здесь.</p><a class="btn btn-primary" href="catalog.php">Перейти в каталог</a></div>';
            return;
        }
        grid.innerHTML = '<p class="empty-state">Загрузка…</p>';
        const products = await Promise.all(ids.map(async id => {
            try {
                const res = await fetch('api/products.php?action=get&id=' + id);
                const data = await res.json();
                return res.ok ? data.product : null;
            } catch { return null; }
        }));
        if (ids.join(',') !== shopFavorites.ids.join(',')) return;
        grid.replaceChildren(...products.filter(Boolean).map(productCard));
        if (!grid.children.length) grid.innerHTML = '<p class="empty-state">Не удалось загрузить сохранённые товары.</p>';
    }
    document.addEventListener('DOMContentLoaded', renderFavorites);
    document.addEventListener('favorites:changed', renderFavorites);
</script>
</body>
</html>
