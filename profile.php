<?php session_start(); ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет - MusicShop</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/admin.css">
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
    <h1 class="page-title animate-fade-in">Личный кабинет</h1>

    <div class="admin-layout">
        <aside class="admin-sidebar">
            <h3>Меню</h3>
            <a href="#profile" class="active" onclick="showTab('profile', event)">Профиль</a>
            <a href="#orders" onclick="showTab('orders', event)">Мои заказы</a>
        </aside>

        <div class="admin-content">
            <div id="profile-tab">
                <h3 style="margin-bottom:1.5rem;">Настройки профиля</h3>
                <section class="avatar-editor">
                    <img id="avatar-preview" src="images/avatar-placeholder.svg" alt="Фото профиля">
                    <div><h4>Фото профиля</h4><p>JPG, PNG или WebP, до 2 МБ.</p>
                    <form id="avatar-form"><label class="btn btn-outline" for="avatar-file">Выбрать фото</label>
                    <input id="avatar-file" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" hidden></form>
                    <div id="avatar-alert" class="form-feedback" role="status"></div></div>
                </section>
                <div id="profile-alert" class="alert" style="display:none;"></div>
                <form class="admin-form" onsubmit="updateProfile(event)">
                    <div class="form-group">
                        <label>Имя пользователя</label>
                        <input type="text" name="username" id="profile-username" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="profile-email" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                </form>
            </div>

            <div id="orders-tab" style="display:none;">
                <h3 style="margin-bottom:1.5rem;">История заказов</h3>
                <div id="orders-list"></div>
            </div>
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
<script>
    document.addEventListener('DOMContentLoaded', () => { loadProfile(); document.getElementById('avatar-file').addEventListener('change', uploadAvatar); });
    let profileCsrf = '';
    async function loadCsrfToken() { const r = await fetch('api/engagement.php?action=token'); const d = await r.json(); profileCsrf = d.csrf || ''; }
    async function uploadAvatar(event) {
        const file = event.target.files[0]; if (!file) return;
        const feedback = document.getElementById('avatar-alert');
        if (file.size > 2 * 1024 * 1024) { feedback.textContent = 'Файл больше 2 МБ.'; return; }
        if (!profileCsrf) await loadCsrfToken();
        const formData = new FormData(); formData.append('avatar', file);
        try { const response = await fetch('api/auth.php?action=upload_avatar', {method:'POST', headers:{'X-CSRF-Token':profileCsrf}, body:formData}); const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.error || 'Не удалось сохранить фото');
            document.getElementById('avatar-preview').src = data.avatar_path + '?v=' + Date.now(); feedback.textContent = 'Фото профиля обновлено.';
        } catch (error) { feedback.textContent = error.message; }
    }

    async function loadProfile() {
        try {
            const res = await fetch('api/auth.php?action=check');
            const data = await res.json();
            if (!data.logged_in) {
                window.location.href = 'login.php';
                return;
            }
            document.getElementById('profile-username').value = data.user.username;
            document.getElementById('profile-email').value = data.user.email || '';
            if (data.user.avatar_path) document.getElementById('avatar-preview').src = data.user.avatar_path;
            await loadCsrfToken();
            loadOrders();
        } catch(e) {
            window.location.href = 'login.php';
        }
    }

    async function loadOrders() {
        try {
            const res = await fetch('api/auth.php?action=get_orders');
            const data = await res.json();
            const container = document.getElementById('orders-list');
            if (!data.orders || data.orders.length === 0) {
                container.innerHTML = '<p style="color:var(--text-light);">У вас пока нет заказов</p>';
                return;
            }
            container.innerHTML = `
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>№</th>
                            <th>Дата</th>
                            <th>Сумма</th>
                            <th>Статус</th>
                            <th>Товары</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${data.orders.map(o => `
                            <tr>
                                <td>#${o.id}</td>
                                <td>${new Date(o.created_at).toLocaleDateString('ru-RU')}</td>
                                <td>${formatPrice(o.total)}</td>
                                <td><span class="status-badge status-${o.status}">${statusText(o.status)}</span></td>
                                <td style="max-width:300px; font-size:0.85rem;">${o.items || ''}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        } catch(e) {}
    }

    async function updateProfile(e) {
        e.preventDefault();
        const form = e.target;
        const alertEl = document.getElementById('profile-alert');

        try {
            if (!profileCsrf) await loadCsrfToken();
            const res = await fetch('api/auth.php?action=update_profile', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': profileCsrf },
                body: `username=${encodeURIComponent(form.username.value)}&email=${encodeURIComponent(form.email.value)}`
            });
            const data = await res.json();
            if (data.success) {
                alertEl.className = 'alert alert-success';
                alertEl.textContent = 'Профиль обновлён';
                alertEl.style.display = 'block';
            } else {
                alertEl.className = 'alert alert-error';
                alertEl.textContent = data.error;
                alertEl.style.display = 'block';
            }
        } catch(err) {
            alertEl.className = 'alert alert-error';
            alertEl.textContent = 'Ошибка сети';
            alertEl.style.display = 'block';
        }
    }

    function showTab(tab, e) {
        document.getElementById('profile-tab').style.display = tab === 'profile' ? 'block' : 'none';
        document.getElementById('orders-tab').style.display = tab === 'orders' ? 'block' : 'none';
        document.querySelectorAll('.admin-sidebar a').forEach(a => a.classList.remove('active'));
        e.currentTarget.classList.add('active');
    }

    function statusText(status) {
        const map = {new:'Новый', processing:'В обработке', shipped:'Отправлен', delivered:'Доставлен', cancelled:'Отменён'};
        return map[status] || status;
    }
</script>
</body>
</html>
