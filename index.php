<?php session_start(); ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель - MusicShop</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="../css/animations.css">
    <link rel="stylesheet" href="../css/shop.css">
</head>
<body>

<header class="header">
    <div class="header-inner">
        <a href="../index.php" class="logo">Music<span>Shop</span></a>
        <nav class="nav">
            <a href="../index.php">На сайт</a>
            <a href="index.php" class="active">Админ-панель</a>
        </nav>
        <div class="header-actions">
            <div id="auth-area"></div>
        </div>
    </div>
</header>

<main class="container page-transition">
    <h1 class="page-title animate-fade-in">Админ-панель</h1>

    <div class="admin-layout">
        <aside class="admin-sidebar">
            <h3>Управление</h3>
            <a href="#dashboard" class="active" onclick="showAdminTab('dashboard', event)">Обзор</a>
            <a href="#products" onclick="showAdminTab('products', event)">Товары</a>
            <a href="#orders" onclick="showAdminTab('orders', event)">Заказы</a>
            <a href="#requests" onclick="showAdminTab('requests', event)">Заявки</a>
            <a href="#newsletter" onclick="showAdminTab('newsletter', event)">Рассылка</a>
        </aside>

        <div class="admin-content">
            <!-- Dashboard -->
            <div id="dashboard-tab">
                <div class="admin-header dashboard-heading">
                    <div><h3>Обзор магазина</h3><p class="admin-muted">Сводка заказов и товаров в базе.</p></div>
                    <button class="btn btn-outline" type="button" onclick="loadDashboard()">Обновить</button>
                </div>
                <div class="admin-stats" id="admin-stats"></div>
                <div class="dashboard-orders-heading"><h3>Последние заказы</h3><button class="text-link" type="button" onclick="showAdminTab('orders')">Все заказы</button></div>
                <div id="dashboard-recent-orders"></div>
            </div>

            <!-- Products -->
            <div id="products-tab" style="display:none;">
                <div class="admin-header">
                    <h3>Товары</h3>
                    <button class="btn btn-primary" onclick="showProductForm()">+ Добавить товар</button>
                </div>
                <div id="products-table-container"></div>
            </div>

            <!-- Product Form Modal -->
            <div id="product-form-modal" style="display:none;">
                <div class="admin-header">
                    <h3 id="product-form-title">Добавить товар</h3>
                    <button class="btn btn-outline" onclick="closeProductForm()">Отмена</button>
                </div>
                <form class="admin-form" id="product-form" onsubmit="handleProductSubmit(event)">
                    <input type="hidden" name="id" id="pf-id">
                    <div class="form-group">
                        <label>Название *</label>
                        <input type="text" name="name" id="pf-name" required>
                    </div>
                    <div class="form-group">
                        <label>Описание</label>
                        <textarea name="description" id="pf-desc" rows="3"></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Цена (₽) *</label>
                            <input type="number" name="price" id="pf-price" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label>Остаток</label>
                            <input type="number" name="stock" id="pf-stock" value="0">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Категория</label>
                            <select name="category_id" id="pf-category"></select>
                        </div>
                        <div class="form-group">
                            <label>Бренд</label>
                            <select name="brand_id" id="pf-brand"></select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>URL изображения</label>
                        <input type="text" name="image" id="pf-image" placeholder="images/products/photo.jpg">
                    </div>
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                </form>
            </div>

            <!-- Orders -->
            <div id="orders-tab" style="display:none;">
                <div class="admin-header"><h3>Заказы</h3><button class="btn btn-outline" type="button" onclick="loadAdminOrders()">Обновить</button></div>
                <div id="orders-table-container"></div>
            </div>

            <section id="requests-tab" style="display:none;">
                <div class="admin-header"><div><h3>Заявки покупателей</h3><p class="admin-muted">Вопросы по подбору, наличию и заказам.</p></div>
                    <button class="btn btn-outline" onclick="loadAdminRequests()">Обновить</button></div>
                <div id="requests-table-container"></div>
            </section>

            <section id="newsletter-tab" style="display:none;">
                <div class="admin-header"><div><h3>Рассылка новостей</h3><p class="admin-muted">Активных подписчиков: <strong id="subscriber-count">0</strong></p></div></div>
                <form id="newsletter-admin-form" class="admin-form newsletter-admin-form" onsubmit="sendAdminNewsletter(event)">
                    <div class="form-group"><label for="campaign-subject">Тема письма</label><input id="campaign-subject" name="subject" maxlength="140" required></div>
                    <div class="form-group"><label for="campaign-message">Текст письма</label><textarea id="campaign-message" name="message" rows="7" maxlength="8000" required placeholder="Напишите новость или предложение магазина"></textarea></div>
                    <p class="admin-muted">Письмо получат только пользователи, которые подписались на новости. В каждом письме есть ссылка для отписки.</p>
                    <button class="btn btn-primary" type="submit">Отправить подписчикам</button>
                    <span id="newsletter-admin-feedback" class="form-feedback" role="status"></span>
                </form>
                <h4 class="campaign-heading">История рассылок</h4>
                <div id="campaigns-container"></div>
            </section>
        </div>
    </div>
</main>

<script src="../js/main.js"></script>
<script>
    let categories = [];
    let brands = [];

    document.addEventListener('DOMContentLoaded', async () => {
        const res = await fetch('../api/auth.php?action=check');
        const data = await res.json();
        if (!data.logged_in || data.user.role !== 'admin') {
            window.location.href = '../login.php';
            return;
        }
        loadDashboard();
        loadAdminProducts();
        loadAdminOrders();
        loadAdminRequests();
        loadAdminNewsletter();
        loadDropdowns();
    });

    async function loadDashboard() {
        const stats = document.getElementById('admin-stats');
        const recent = document.getElementById('dashboard-recent-orders');
        stats.innerHTML = '<p class="admin-muted">Загружаем сводку…</p>';
        try {
            const [prodRes, orderRes] = await Promise.all([
                fetch('../api/products.php?action=list'),
                fetch('../api/orders.php?action=list')
            ]);
            const prodData = await prodRes.json();
            const orderData = await orderRes.json();
            if (!prodRes.ok || prodData.error) throw new Error(prodData.error || 'Не удалось загрузить список товаров');
            if (!orderRes.ok || orderData.error) throw new Error(orderData.error || 'Не удалось загрузить заказы');

            const totalRevenue = (orderData.orders || []).reduce((sum, o) => sum + parseFloat(o.total), 0);
            const newOrders = (orderData.orders || []).filter(o => o.status === 'new').length;

            stats.innerHTML = `
                <div class="stat-card">
                    <div class="stat-number">${Number(prodData.total) || 0}</div>
                    <div class="stat-label">Товаров</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">${(orderData.orders || []).length}</div>
                    <div class="stat-label">Заказов</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">${newOrders}</div>
                    <div class="stat-label">Новых заказов</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">${formatPrice(totalRevenue)}</div>
                    <div class="stat-label">Выручка</div>
                </div>
            `;
            const latest = (orderData.orders || []).slice(0, 5);
            if (!latest.length) {
                recent.innerHTML = '<p class="admin-muted dashboard-empty">Заказов пока нет. Оформленный через корзину заказ появится здесь.</p>';
            } else {
                recent.innerHTML = `<div class="dashboard-table-wrap"><table class="admin-table"><thead><tr><th>Номер</th><th>Покупатель</th><th>Дата</th><th>Сумма</th><th>Статус</th></tr></thead><tbody>
                    ${latest.map(o => `<tr><td>#${Number(o.id)}</td><td>${adminEscape(o.full_name || o.username || 'Покупатель')}<br><small>${adminEscape(o.email || '')}</small></td>
                    <td>${adminEscape(new Date(o.created_at).toLocaleString('ru-RU'))}</td><td>${formatPrice(o.total)}</td><td><span class="status-badge status-${adminEscape(o.status)}">${statusText(o.status)}</span></td></tr>`).join('')}</tbody></table></div>`;
            }
        } catch (error) {
            stats.innerHTML = `<p class="admin-error">Не удалось загрузить обзор: ${adminEscape(error.message)}</p>`;
            recent.replaceChildren();
        }
    }

    async function loadDropdowns() {
        try {
            const [catRes, brandRes] = await Promise.all([
                fetch('../api/products.php?action=categories'),
                fetch('../api/products.php?action=brands')
            ]);
            const catData = await catRes.json();
            const brandData = await brandRes.json();
            categories = catData.categories || [];
            brands = brandData.brands || [];
        } catch(e) {}
    }

    async function loadAdminProducts() {
        try {
            const res = await fetch('../api/products.php?action=list');
            const data = await res.json();
            const container = document.getElementById('products-table-container');
            if (container && data.products) {
                container.innerHTML = `
                    <table class="admin-table">
                        <thead>
                            <tr><th>ID</th><th>Название</th><th>Цена</th><th>Категория</th><th>Бренд</th><th>Остаток</th><th>Действия</th></tr>
                        </thead>
                        <tbody>
                            ${data.products.map(p => `
                                <tr>
                                    <td>${p.id}</td>
                                    <td>${p.name}</td>
                                    <td>${formatPrice(p.price)}</td>
                                    <td>${p.category_name || '-'}</td>
                                    <td>${p.brand_name || '-'}</td>
                                    <td>${p.stock}</td>
                                    <td>
                                        <div class="table-actions">
                                            <button class="btn-edit" onclick='editProduct(${JSON.stringify(p)})'>Ред.</button>
                                            <button class="btn-delete" onclick="deleteProduct(${p.id})">Удал.</button>
                                        </div>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                `;
            }
        } catch(e) {}
    }

    function showProductForm(product = null) {
        document.getElementById('products-tab').style.display = 'none';
        document.getElementById('product-form-modal').style.display = 'block';

        const catSelect = document.getElementById('pf-category');
        const brandSelect = document.getElementById('pf-brand');
        catSelect.innerHTML = '<option value="">-- Не выбрана --</option>' + categories.map(c => `<option value="${c.id}">${c.name}</option>`).join('');
        brandSelect.innerHTML = '<option value="">-- Не выбран --</option>' + brands.map(b => `<option value="${b.id}">${b.name}</option>`).join('');

        if (product) {
            document.getElementById('product-form-title').textContent = 'Редактировать товар';
            document.getElementById('pf-id').value = product.id;
            document.getElementById('pf-name').value = product.name;
            document.getElementById('pf-desc').value = product.description || '';
            document.getElementById('pf-price').value = product.price;
            document.getElementById('pf-stock').value = product.stock;
            document.getElementById('pf-category').value = product.category_id || '';
            document.getElementById('pf-brand').value = product.brand_id || '';
            document.getElementById('pf-image').value = product.image || '';
        } else {
            document.getElementById('product-form-title').textContent = 'Добавить товар';
            document.getElementById('product-form').reset();
            document.getElementById('pf-id').value = '';
        }
    }

    function editProduct(p) {
        showProductForm(p);
    }

    function closeProductForm() {
        document.getElementById('product-form-modal').style.display = 'none';
        document.getElementById('products-tab').style.display = 'block';
    }

    async function handleProductSubmit(e) {
        e.preventDefault();
        const form = e.target;
        const id = document.getElementById('pf-id').value;
        const action = id ? 'update' : 'create';

        const formData = new FormData(form);
        if (id) formData.append('id', id);

        try {
            const res = await fetch(`../api/products.php?action=${action}`, {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            if (data.success) {
                closeProductForm();
                loadAdminProducts();
                loadDashboard();
            } else {
                alert(data.error);
            }
        } catch(e) {
            alert('Ошибка сети');
        }
    }

    async function deleteProduct(id) {
        if (!confirm('Удалить товар?')) return;
        try {
            const formData = new FormData();
            formData.append('id', id);
            await fetch('../api/products.php?action=delete', { method: 'POST', body: formData });
            loadAdminProducts();
            loadDashboard();
        } catch(e) {}
    }

    async function loadAdminOrders() {
        const container = document.getElementById('orders-table-container');
        container.innerHTML = '<p class="admin-muted">Загружаем заказы…</p>';
        try {
            const res = await fetch('../api/orders.php?action=list');
            const data = await res.json();
            if (!res.ok || data.error) throw new Error(data.error || 'Не удалось загрузить заказы');
            if (container && data.orders) {
                if (data.orders.length === 0) {
                    container.innerHTML = '<p style="color:var(--text-light);">Заказов пока нет</p>';
                    return;
                }
                container.innerHTML = `
                    <table class="admin-table">
                        <thead>
                            <tr><th>№</th><th>Покупатель</th><th>Дата</th><th>Сумма</th><th>Статус</th><th>Действие</th></tr>
                        </thead>
                        <tbody>
                            ${data.orders.map(o => `
                                <tr>
                                    <td>#${o.id}</td>
                                    <td>${o.username || 'Гость'}<br><small>${o.email || ''}</small></td>
                                    <td>${new Date(o.created_at).toLocaleDateString('ru-RU')}</td>
                                    <td>${formatPrice(o.total)}</td>
                                    <td><span class="status-badge status-${o.status}">${statusText(o.status)}</span></td>
                                    <td>
                                        <select onchange="updateOrderStatus(${o.id}, this.value)" style="padding:6px; border-radius:6px; border:1px solid var(--border);">
                                            <option value="new" ${o.status==='new'?'selected':''}>Новый</option>
                                            <option value="processing" ${o.status==='processing'?'selected':''}>В обработке</option>
                                            <option value="shipped" ${o.status==='shipped'?'selected':''}>Отправлен</option>
                                            <option value="delivered" ${o.status==='delivered'?'selected':''}>Доставлен</option>
                                            <option value="cancelled" ${o.status==='cancelled'?'selected':''}>Отменён</option>
                                        </select>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                `;
            }
        } catch(e) {
            container.innerHTML = `<p class="admin-error">Не удалось загрузить заказы: ${adminEscape(e.message)}</p>`;
        }
    }

    async function updateOrderStatus(id, status) {
        try {
            const formData = new FormData();
            formData.append('id', id);
            formData.append('status', status);
            await fetch('../api/orders.php?action=update_status', { method: 'POST', body: formData });
            loadAdminOrders();
            loadDashboard();
        } catch(e) {}
    }

    async function loadAdminRequests() {
        const container = document.getElementById('requests-table-container');
        try {
            const response = await fetch('../api/engagement.php?action=requests');
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Не удалось загрузить заявки');
            const requests = data.requests || [];
            if (!requests.length) { container.innerHTML = '<p class="admin-muted">Заявок пока нет.</p>'; return; }
            container.innerHTML = `<table class="admin-table"><thead><tr><th>Дата</th><th>Покупатель</th><th>Тема и сообщение</th><th>Статус</th></tr></thead><tbody>
                ${requests.map(r => `<tr><td>${adminEscape(new Date(r.created_at).toLocaleString('ru-RU'))}</td>
                    <td><strong>${adminEscape(r.name)}</strong><br><a href="mailto:${adminEscape(r.email)}">${adminEscape(r.email)}</a><br>${adminEscape(r.phone)}</td>
                    <td><strong>${adminEscape(r.topic)}</strong>${r.product_name ? `<br><small>Товар: ${adminEscape(r.product_name)}</small>` : ''}<p class="request-message">${adminEscape(r.message)}</p></td>
                    <td><select class="admin-select" onchange="setRequestStatus(${Number(r.id)}, this.value)">
                        <option value="new" ${r.status === 'new' ? 'selected' : ''}>Новая</option>
                        <option value="in_progress" ${r.status === 'in_progress' ? 'selected' : ''}>В работе</option>
                        <option value="closed" ${r.status === 'closed' ? 'selected' : ''}>Закрыта</option>
                    </select></td></tr>`).join('')}</tbody></table>`;
        } catch (error) { container.innerHTML = `<p class="admin-error">${adminEscape(error.message)}</p>`; }
    }

    async function setRequestStatus(id, status) {
        const body = new FormData(); body.append('id', id); body.append('status', status);
        const token = await getAdminCsrf();
        const response = await fetch('../api/engagement.php?action=request_status', {method:'POST', headers:{'X-CSRF-Token':token}, body});
        const data = await response.json();
        if (!response.ok) alert(data.error || 'Не удалось изменить статус');
    }

    async function getAdminCsrf() {
        const response = await fetch('../api/engagement.php?action=token');
        const data = await response.json();
        if (!response.ok || !data.csrf) throw new Error('Обновите страницу и войдите снова');
        return data.csrf;
    }

    async function loadAdminNewsletter() {
        const container = document.getElementById('campaigns-container');
        try {
            const response = await fetch('../api/engagement.php?action=campaigns');
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Не удалось загрузить историю');
            document.getElementById('subscriber-count').textContent = data.subscribers || 0;
            const campaigns = data.campaigns || [];
            if (!campaigns.length) { container.innerHTML = '<p class="admin-muted">Отправок пока не было.</p>'; return; }
            const labels = {sent:'Отправлена', partial:'Частично отправлена', failed:'Не отправлена', sending:'Отправляется'};
            container.innerHTML = `<table class="admin-table"><thead><tr><th>Дата</th><th>Тема</th><th>Получатели</th><th>Результат</th></tr></thead><tbody>
                ${campaigns.map(c => `<tr><td>${adminEscape(new Date(c.created_at).toLocaleString('ru-RU'))}</td><td>${adminEscape(c.subject)}</td>
                    <td>${Number(c.sent_count)} из ${Number(c.recipient_count)}</td><td>${labels[c.status] || adminEscape(c.status)}</td></tr>`).join('')}</tbody></table>`;
        } catch (error) { container.innerHTML = `<p class="admin-error">${adminEscape(error.message)}</p>`; }
    }

    async function sendAdminNewsletter(event) {
        event.preventDefault();
        const form = event.currentTarget;
        const feedback = document.getElementById('newsletter-admin-feedback');
        if (!confirm('Отправить это письмо всем активным подписчикам?')) return;
        feedback.textContent = 'Отправляем письма…';
        try {
            const response = await fetch('../api/engagement.php?action=send_newsletter', {
                method:'POST', headers:{'X-CSRF-Token':await getAdminCsrf()}, body:new FormData(form)
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.error || 'Не удалось отправить рассылку');
            feedback.textContent = data.message;
            form.reset();
            loadAdminNewsletter();
        } catch (error) { feedback.textContent = error.message; }
    }

    function adminEscape(value) {
        const node = document.createElement('span'); node.textContent = value == null ? '' : String(value); return node.innerHTML;
    }

    function showAdminTab(tab, e) {
        ['dashboard', 'products', 'orders', 'requests', 'newsletter'].forEach(t => {
            document.getElementById(`${t}-tab`).style.display = t === tab ? 'block' : 'none';
        });
        document.getElementById('product-form-modal').style.display = 'none';
        document.querySelectorAll('.admin-sidebar a').forEach(a => a.classList.remove('active'));
        const activeLink = e ? e.currentTarget : document.querySelector(`.admin-sidebar a[href="#${tab}"]`);
        activeLink?.classList.add('active');
        if (tab === 'dashboard') loadDashboard();
        if (tab === 'orders') loadAdminOrders();
        if (tab === 'requests') loadAdminRequests();
        if (tab === 'newsletter') loadAdminNewsletter();
    }

    function statusText(s) {
        return {new:'Новый', processing:'В обработке', shipped:'Отправлен', delivered:'Доставлен', cancelled:'Отменён'}[s] || s;
    }
</script>
</body>
</html>
