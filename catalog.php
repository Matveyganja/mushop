<?php session_start(); ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Каталог - MusicShop</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/catalog.css">
    <link rel="stylesheet" href="css/animations.css">
    <link rel="stylesheet" href="css/shop.css">
</head>
<body>

<header class="header">
    <div class="header-inner">
        <a href="index.php" class="logo">Music<span>Shop</span></a>
        <nav class="nav">
            <a href="index.php">Главная</a>
            <a href="catalog.php" class="active">Каталог</a>
            <a href="favorites.php">Избранное</a>
            <a href="request.php">Заявка</a>
        </nav>
        <div class="header-actions">
            <div class="search-box">
                <input type="text" id="search-input" placeholder="Поиск товаров..." aria-label="Поиск товаров">
            </div>
            <a href="cart.php" class="cart-btn" aria-label="Корзина">
                Корзина
                <span class="cart-badge" id="cart-badge" style="display:none">0</span>
            </a>
            <div id="auth-area"></div>
        </div>
    </div>
</header>

<main class="container page-transition">
    <h1 class="page-title animate-fade-in">Каталог товаров</h1>
    <p id="search-term" class="search-term"></p>

    <button class="filters-toggle" onclick="toggleFilters()">Фильтры</button>

    <div class="catalog-layout">
        <aside class="filters-panel" id="filters-panel">
            <h3>Фильтры</h3>
            <button type="button" class="reset-filters" onclick="resetFilters()">Сбросить фильтры</button>

            <div class="filter-group"><label><input id="stock-filter" type="checkbox"> В наличии</label></div>

            <div class="filter-group">
                <h4>Тип инструмента</h4>
                <div id="category-filters"></div>
            </div>

            <div class="filter-group">
                <h4>Бренд</h4>
                <div id="brand-filters"></div>
            </div>

            <div class="filter-group">
                <h4>Цена</h4>
                <div class="price-range">
                    <input type="number" id="min-price" placeholder="От" onchange="setPriceFilter()">
                    <span>-</span>
                    <input type="number" id="max-price" placeholder="До" onchange="setPriceFilter()">
                </div>
            </div>
        </aside>

        <div>
            <div class="catalog-header">
                <span class="results-count" id="results-count"></span>
                <label class="sort-label">Сортировка
                    <select class="sort-select" id="sort-select">
                        <option value="new">Сначала новые</option>
                        <option value="price_asc">Сначала дешевле</option>
                        <option value="price_desc">Сначала дороже</option>
                        <option value="name">По названию</option>
                    </select>
                </label>
            </div>
            <div class="product-grid" id="products-grid"></div>
            <div class="pagination" id="pagination"></div>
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
<script src="js/catalog.js"></script>

</body>
</html>
