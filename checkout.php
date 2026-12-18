<?php session_start(); ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оформление заказа - MusicShop</title>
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
    <h1 class="page-title animate-fade-in">Оформление заказа</h1>

    <div class="auth-container" style="max-width:600px;" id="checkout-form-container">
        <div id="checkout-alert" class="alert" style="display:none;"></div>
        <form id="checkout-form" onsubmit="handleCheckout(event)">
            <div class="form-group">
                <label>ФИО получателя *</label>
                <input type="text" name="full_name" required placeholder="Иванов Иван Иванович">
            </div>
            <div class="form-group">
                <label>Телефон *</label>
                <input type="tel" name="phone" required placeholder="+7 (999) 123-45-67">
            </div>
            <div class="form-group">
                <label>Адрес доставки *</label>
                <textarea name="address" rows="3" required placeholder="Город, улица, дом, квартира"></textarea>
            </div>
            <div class="form-group">
                <label>Комментарий к заказу</label>
                <textarea name="comment" rows="2" placeholder="Пожелания по доставке..."></textarea>
            </div>

            <div id="order-summary" style="margin:1.5rem 0; padding:1rem; background:var(--bg); border-radius:8px;"></div>

            <button type="submit" class="btn btn-primary" style="width:100%;">Подтвердить заказ</button>
        </form>
    </div>
</main>

<footer class="footer">
    <div class="footer-bottom">
        &copy; 2026 MusicShop. Все права защищены.
    </div>
</footer>

<script src="js/main.js"></script>
<script src="js/shop.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const cart = JSON.parse(localStorage.getItem('music_cart') || '[]');
        if (cart.length === 0) {
            window.location.href = 'cart.php';
            return;
        }
        const total = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
        const summary = document.getElementById('order-summary');
        if (summary) {
            summary.innerHTML = `
                <strong>Ваш заказ:</strong><br>
                ${cart.map(item => `${item.name} &times; ${item.quantity} = ${formatPrice(item.price * item.quantity)}`).join('<br>')}
                <hr style="margin:0.8rem 0; border:none; border-top:1px solid var(--border);">
                <strong>Итого: ${formatPrice(total)}</strong>
            `;
        }
    });

    async function handleCheckout(e) {
        e.preventDefault();
        const cart = JSON.parse(localStorage.getItem('music_cart') || '[]');
        if (cart.length === 0) return;

        const form = e.target;
        const alertEl = document.getElementById('checkout-alert');

        const formData = new FormData();
        formData.append('full_name', form.full_name.value);
        formData.append('phone', form.phone.value);
        formData.append('address', form.address.value);
        formData.append('comment', form.comment.value);
        formData.append('items', JSON.stringify(cart.map(i => ({ id: i.id, quantity: i.quantity }))));

        try {
            const res = await fetch('api/orders.php?action=create', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();

            if (data.success) {
                localStorage.removeItem('music_cart');
                document.getElementById('checkout-form-container').innerHTML = `
                    <div style="text-align:center; padding:2rem;">
                        <h2>Заказ оформлен!</h2>
                        <p style="color:var(--text-light); margin:1rem 0;">Номер вашего заказа: <strong>#${data.order_id}</strong></p>
                        <p style="color:var(--text-light);">Мы свяжемся с вами для подтверждения.</p>
                        <a href="index.php" class="btn btn-primary" style="margin-top:1.5rem;">На главную</a>
                    </div>
                `;
            } else {
                alertEl.className = 'alert alert-error';
                alertEl.textContent = data.error;
                alertEl.style.display = 'block';
            }
        } catch(err) {
            alertEl.className = 'alert alert-error';
            alertEl.textContent = 'Ошибка сети. Попробуйте ещё раз.';
            alertEl.style.display = 'block';
        }
    }
</script>
</body>
</html>
