<?php session_start(); ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MusicShop - Музыкальные инструменты</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/animations.css">
    <link rel="stylesheet" href="css/shop.css">
</head>
<body>

<header class="header">
    <div class="header-inner">
        <a href="index.php" class="logo">Music<span>Shop</span></a>
        <nav class="nav">
            <a href="index.php" class="active">Главная</a>
            <a href="catalog.php">Каталог</a>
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

    <!-- Slider -->
    <section class="slider-section animate-fade-in">
        <div class="slider" id="slider"></div>
        <button class="slider-btn prev" type="button" aria-label="Предыдущий слайд" onclick="prevSlide()">Назад</button>
        <button class="slider-btn next" type="button" aria-label="Следующий слайд" onclick="nextSlide()">Вперёд</button>
        <div class="slider-dots" id="slider-dots"></div>
    </section>

    <!-- Featured Products -->
    <section class="section reveal">
        <h2 class="section-title">Популярные товары</h2>
        <div class="product-grid stagger-children" id="featured-products"></div>
        <div style="text-align:center; margin-top:2rem;">
            <a href="catalog.php" class="btn btn-primary">Смотреть весь каталог</a>
        </div>
    </section>

    <section class="section shop-intro">
        <span class="eyebrow">Инструменты для музыки</span>
        <h2 class="section-title">Выбирай. Играй. Создавай.</h2>
        <p>Гитары, клавишные и ударные в одном каталоге. Если не уверены с выбором, оставьте заявку, и консультант поможет подобрать инструмент.</p>
        <a href="request.php" class="btn btn-outline">Спросить консультанта</a>
    </section>

    <!-- Contacts -->
    <section class="section reveal" style="background:var(--card-bg); border-radius:var(--radius); padding:3rem; box-shadow:var(--shadow);">
        <h2 class="section-title">Контакты</h2>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(250px,1fr)); gap:2rem; margin-top:1.5rem;">
            <div><h4 style="margin-bottom:0.5rem;">Подбор инструмента</h4>
                <p style="color:var(--text-light);">Опишите задачу — поможем сравнить модели и характеристики.</p></div>
            <div><h4 style="margin-bottom:0.5rem;">Наличие товара</h4>
                <p style="color:var(--text-light);">Актуальный остаток указан в карточке каждого инструмента.</p></div>
            <div><h4 style="margin-bottom:0.5rem;">Вопрос по заказу</h4>
                <p style="color:var(--text-light);">Напишите нам через форму заявки, указав номер заказа.</p></div>
        </div>
    </section>

</main>

<footer class="footer">
    <div class="footer-grid">
        <div>
            <h4>MusicShop</h4>
            <p>Каталог музыкальных инструментов. Задайте вопрос или подпишитесь на новости магазина.</p>
        </div>
        <div>
            <h4>Каталог</h4>
            <ul>
                <li><a href="catalog.php?category=1">Гитары</a></li>
                <li><a href="catalog.php?category=2">Клавишные</a></li>
                <li><a href="catalog.php?category=3">Ударные</a></li>
                <li><a href="catalog.php?category=4">Духовые</a></li>
                <li><a href="catalog.php?category=6">Электронные</a></li>
            </ul>
        </div>
        <div>
            <h4>Покупателям</h4>
            <ul>
                <li><a href="request.php">Задать вопрос</a></li>
                <li><a href="favorites.php">Избранное</a></li>
                <li><a href="profile.php">Мои заказы</a></li>
            </ul>
        </div>
        <div>
            <h4>Контакты</h4>
            <p>Оставьте заявку, чтобы задать вопрос по товару или заказу.</p>
        </div>
    </div>
    <div class="newsletter-box">
        <div><h3>Новости магазина</h3><p>Новые поступления и полезные новости. Отписаться можно в любой момент.</p></div>
        <form id="newsletter-form" class="newsletter-form">
            <label class="sr-only" for="newsletter-email">Email для рассылки</label>
            <input id="newsletter-email" name="email" type="email" required placeholder="Ваш email">
            <label class="newsletter-consent"><input type="checkbox" name="consent" required> Согласен получать письма</label>
            <button type="submit" class="btn btn-primary">Подписаться</button>
            <span id="newsletter-feedback" class="form-feedback" role="status"></span>
        </form>
    </div>
    <div class="footer-bottom">&copy; 2026 MusicShop.</div>
</footer>

<script src="js/main.js"></script>
<script src="js/shop.js"></script>
<script src="js/slider.js"></script>
<script>
document.getElementById('newsletter-form').addEventListener('submit', async event => {
    event.preventDefault();
    const form = event.currentTarget;
    const feedback = document.getElementById('newsletter-feedback');
    try {
        const tokenResponse = await fetch('api/engagement.php?action=token');
        const tokenData = await tokenResponse.json();
        const body = new FormData(form);
        body.append('csrf', tokenData.csrf);
        const response = await fetch('api/engagement.php?action=subscribe', {method:'POST', body});
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Не удалось подписаться');
        feedback.textContent = data.message;
        form.reset();
    } catch (error) { feedback.textContent = error.message; }
});
</script>
<script>
    document.addEventListener('DOMContentLoaded', async () => {
        initSlider();
        const grid = document.getElementById('featured-products');
        try {
            const response = await fetch('api/products.php?action=featured');
            const data = await response.json();
            if (!response.ok || data.error) throw new Error();
            grid.replaceChildren(...data.products.map(productCard));
            if (!data.products.length) grid.innerHTML = '<p class="empty-state">Товаров пока нет.</p>';
        } catch {
            grid.innerHTML = '<p class="empty-state">Не удалось загрузить товары. Проверьте подключение к БД.</p>';
        }
    });
</script>
</body>
</html>
