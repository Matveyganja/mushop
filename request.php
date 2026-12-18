<?php session_start(); ?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Заявка консультанту — MusicShop</title>
    <link rel="stylesheet" href="css/style.css"><link rel="stylesheet" href="css/animations.css"><link rel="stylesheet" href="css/shop.css">
</head>
<body>
<header class="header"><div class="header-inner">
    <a href="index.php" class="logo">Music<span>Shop</span></a>
    <nav class="nav"><a href="index.php">Главная</a><a href="catalog.php">Каталог</a><a href="favorites.php">Избранное</a><a href="request.php" class="active">Заявка</a></nav>
    <div class="header-actions"><div class="search-box"><input id="search-input" type="text" placeholder="Поиск товаров..." aria-label="Поиск товаров"></div>
        <a href="cart.php" class="cart-btn" aria-label="Корзина">Корзина<span class="cart-badge" id="cart-badge" style="display:none">0</span></a><div id="auth-area"></div></div>
</div></header>
<main class="container page-transition">
    <div class="page-intro"><span class="eyebrow">Помощь с выбором</span><h1 class="page-title">Заявка консультанту</h1>
    <p>Расскажите, какой инструмент ищете и как планируете его использовать. Магазин свяжется с вами по указанным контактам.</p></div>
    <div class="request-layout">
        <div id="request-access" class="request-access" role="status">Проверяем вход в аккаунт…</div>
        <form id="request-form" class="form-card request-form" hidden>
            <div class="form-row">
                <div class="form-group"><label for="request-name">Имя *</label><input id="request-name" name="name" required maxlength="120" autocomplete="name"></div>
                <div class="form-group"><label for="request-email">Email *</label><input id="request-email" name="email" type="email" required maxlength="255" autocomplete="email" inputmode="email" spellcheck="false" aria-describedby="email-hint"><small id="email-hint" class="field-hint">Проверьте адрес: в нём должны быть имя, знак @ и домен.</small></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="request-phone">Телефон *</label><div class="phone-field"><span aria-hidden="true">+7</span><input id="request-phone" name="phone" type="tel" required maxlength="18" autocomplete="tel-national" inputmode="numeric" placeholder="(999) 123-45-67" aria-describedby="phone-hint"></div><small id="phone-hint" class="field-hint">Российский номер из 10 цифр.</small></div>
                <div class="form-group"><label for="request-topic">Тема</label><select id="request-topic" name="topic"><option>Подбор инструмента</option><option>Наличие и характеристики</option><option>Доставка и заказ</option><option>Другой вопрос</option></select></div>
            </div>
            <div class="form-group"><label for="request-message">Сообщение *</label><textarea id="request-message" name="message" rows="5" minlength="10" maxlength="2000" required placeholder="Например, ищу первую электрогитару для дома"></textarea></div>
            <div class="form-honeypot" aria-hidden="true"><label>Оставьте это поле пустым<input name="website" tabindex="-1" autocomplete="off"></label></div>
            <input type="hidden" name="product_id" id="request-product-id">
            <p class="form-note">Отправляя заявку, вы разрешаете связаться с вами по указанным контактам.</p>
            <button class="btn btn-primary" type="submit">Отправить заявку</button>
            <div id="request-feedback" class="form-feedback" role="status"></div>
        </form>
        <aside class="request-aside"><h2>Подскажем по делу</h2><p>Поможем сравнить инструменты, разобраться в характеристиках и проверить наличие товара.</p><a href="catalog.php" class="text-link">Перейти в каталог</a></aside>
    </div>
</main>
<footer class="footer"><div class="footer-bottom">© 2026 MusicShop.</div></footer>
<script src="js/main.js"></script><script src="js/shop.js"></script>
<script>
const requestedProduct = new URLSearchParams(location.search).get('product_id');
const requestReturnUrl = requestedProduct && /^\d+$/.test(requestedProduct)
    ? 'request.php?product_id=' + requestedProduct
    : 'request.php';
if (requestedProduct && /^\d+$/.test(requestedProduct)) {
    document.getElementById('request-product-id').value = requestedProduct;
    document.getElementById('request-topic').value = 'Подбор инструмента';
    document.getElementById('request-message').placeholder = 'Вопрос о товаре №' + requestedProduct + ': напишите, что хотите уточнить';
}
let requestUser = null;
const requestForm = document.getElementById('request-form');
const requestAccess = document.getElementById('request-access');
const phoneInput = document.getElementById('request-phone');
const emailInput = document.getElementById('request-email');

function formatRussianPhone(value) {
    let digits = value.replace(/\D/g, '');
    if (digits.length > 10 && /^[78]/.test(digits)) digits = digits.slice(1);
    digits = digits.slice(0, 10);

    let formatted = '';
    if (digits.length) formatted = '(' + digits.slice(0, 3);
    if (digits.length >= 4) formatted += ') ' + digits.slice(3, 6);
    if (digits.length >= 7) formatted += '-' + digits.slice(6, 8);
    if (digits.length >= 9) formatted += '-' + digits.slice(8, 10);
    phoneInput.value = formatted;

    const isValid = digits.length === 10 && /^[3-9]/.test(digits);
    phoneInput.setCustomValidity(digits.length && !isValid ? 'Введите российский номер: 10 цифр после кода +7.' : '');
}

phoneInput.addEventListener('input', () => formatRussianPhone(phoneInput.value));
emailInput.addEventListener('input', () => {
    emailInput.setCustomValidity('');
    if (emailInput.value && emailInput.validity.typeMismatch) {
        emailInput.setCustomValidity('Введите email в формате name@example.ru.');
    }
});

async function checkRequestAccess() {
    try {
        const response = await fetch('api/auth.php?action=check');
        const data = await response.json();
        if (!response.ok || !data.logged_in) {
            requestAccess.innerHTML = `<h2>Войдите, чтобы отправить заявку</h2><p>Заявки доступны только авторизованным покупателям.</p><div class="request-access-actions"><a class="btn btn-primary" href="login.php?next=${encodeURIComponent(requestReturnUrl)}">Войти</a><a class="text-link" href="register.php?next=${encodeURIComponent(requestReturnUrl)}">Создать аккаунт</a></div>`;
            return;
        }
        requestUser = data.user;
        document.getElementById('request-name').value = requestUser.username || '';
        emailInput.value = requestUser.email || '';
        requestAccess.hidden = true;
        requestForm.hidden = false;
    } catch (error) {
        requestAccess.textContent = 'Не удалось проверить вход. Обновите страницу и попробуйте снова.';
    }
}
checkRequestAccess();

document.getElementById('request-form').addEventListener('submit', async event => {
    event.preventDefault(); const form = event.currentTarget; const feedback = document.getElementById('request-feedback');
    if (!form.reportValidity()) return;
    try {
        const tokenResponse = await fetch('api/engagement.php?action=token');
        const token = (await tokenResponse.json()).csrf;
        const response = await fetch('api/engagement.php?action=request', {method:'POST', headers:{'X-CSRF-Token':token}, body:new FormData(form)});
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Не удалось отправить заявку');
        form.reset();
        document.getElementById('request-name').value = requestUser.username || '';
        emailInput.value = requestUser.email || '';
        feedback.textContent = data.message;
    } catch (error) { feedback.textContent = error.message; }
});
</script>
</body></html>
