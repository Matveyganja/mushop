<?php session_start(); ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Корзина - MusicShop</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/cart.css">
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
            <a href="favorites.php">Избранное</a>
            <a href="request.php">Заявка</a>
        </nav>
        <div class="header-actions">
            <a href="cart.php" class="cart-btn" aria-label="Корзина" style="color:#fff;">
                Корзина
                <span class="cart-badge" id="cart-badge" style="display:none">0</span>
            </a>
            <div id="auth-area"></div>
        </div>
    </div>
</header>

<main class="container page-transition">
    <h1 class="page-title animate-fade-in">Корзина</h1>

    <div id="cart-empty" class="cart-empty">
        <h3>Корзина пуста</h3>
        <p>Добавьте товары из каталога, чтобы оформить заказ</p>
        <a href="catalog.php" class="btn btn-primary">Перейти в каталог</a>
    </div>

    <div id="cart-layout" style="display:none;">
        <div class="cart-layout">
            <div class="cart-items" id="cart-items"></div>
            <div class="cart-summary" id="cart-summary"></div>
        </div>
    </div>
</main>

<footer class="footer">
    <div class="footer-bottom">
        &copy; 2026 MusicShop. Все права защищены.
    </div>
</footer>

<script src="js/main.js"></script>
<script src="js/shop.js"></script>
<script>document.addEventListener('DOMContentLoaded', function() { renderCart(); });</script>
</body>
</html>
