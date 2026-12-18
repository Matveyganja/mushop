function formatPrice(price) {
    return new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 2 }).format(Number(price) || 0) + ' ₽';
}

function shopNotice(message) {
    let notice = document.getElementById('shop-notice');
    if (!notice) {
        notice = document.createElement('div');
        notice.id = 'shop-notice';
        notice.className = 'shop-notice';
        notice.setAttribute('role', 'status');
        document.body.append(notice);
    }
    notice.textContent = message;
    notice.classList.add('visible');
    clearTimeout(notice.hideTimer);
    notice.hideTimer = setTimeout(() => notice.classList.remove('visible'), 2800);
}

function getCart() {
    try {
        const items = JSON.parse(localStorage.getItem('music_cart') || '[]');
        return Array.isArray(items) ? items.filter(i => Number.isInteger(Number(i.id)) && Number(i.id) > 0 &&
            Number.isFinite(Number(i.price)) && Number(i.price) > 0 && Number.isInteger(Number(i.quantity)) && Number(i.quantity) > 0)
            .map(i => ({ id: Number(i.id), name: String(i.name || ''), price: Number(i.price),
                image: String(i.image || ''), quantity: Math.min(99, Number(i.quantity)) })) : [];
    } catch { return []; }
}

function saveCart(cart) {
    localStorage.setItem('music_cart', JSON.stringify(cart));
    updateCartBadge();
}

function addToCart(id, name, price, image, amount = 1) {
    id = Number(id);
    const cart = getCart();
    const item = cart.find(item => item.id === id);
    if (item) item.quantity = Math.min(99, item.quantity + amount);
    else cart.push({ id, name, price: Number(price), image, quantity: Math.min(99, amount) });
    saveCart(cart);
    shopNotice('Товар добавлен в корзину');
}

function removeFromCart(id) {
    saveCart(getCart().filter(item => item.id !== Number(id)));
    renderCart();
}

function updateCartQuantity(id, quantity) {
    const cart = getCart();
    const item = cart.find(item => item.id === Number(id));
    if (!item) return;
    if (quantity <= 0) return removeFromCart(id);
    item.quantity = Math.min(99, Number(quantity));
    saveCart(cart);
    renderCart();
}

function updateCartBadge() {
    const badge = document.getElementById('cart-badge');
    if (!badge) return;
    const count = getCart().reduce((sum, item) => sum + item.quantity, 0);
    badge.textContent = count;
    badge.style.display = count ? 'flex' : 'none';
}

function renderCart() {
    const items = document.getElementById('cart-items');
    if (!items) return;
    const cart = getCart();
    document.getElementById('cart-empty').style.display = cart.length ? 'none' : 'block';
    document.getElementById('cart-layout').style.display = cart.length ? 'block' : 'none';
    items.replaceChildren();
    cart.forEach(item => {
        const row = document.createElement('div');
        row.className = 'cart-item';
        const img = document.createElement('img');
        img.src = item.image || 'images/placeholder.svg';
        img.alt = '';
        img.onerror = () => { img.onerror = null; img.src = 'images/placeholder.svg'; };
        const info = document.createElement('div');
        const name = document.createElement('a');
        name.className = 'cart-item-name';
        name.href = 'product.php?id=' + item.id;
        name.textContent = item.name;
        const price = document.createElement('div');
        price.className = 'cart-item-price';
        price.textContent = formatPrice(item.price);
        const controls = document.createElement('div');
        controls.className = 'quantity-control';
        for (const [label, delta] of [['−', -1], ['+', 1]]) {
            const button = document.createElement('button');
            button.textContent = label;
            button.setAttribute('aria-label', delta < 0 ? 'Уменьшить количество' : 'Увеличить количество');
            button.onclick = () => updateCartQuantity(item.id, item.quantity + delta);
            controls.append(button);
            if (delta < 0) controls.append(document.createTextNode(item.quantity));
        }
        info.append(name, price, controls);
        const remove = document.createElement('button');
        remove.className = 'cart-item-remove';
        remove.textContent = 'Удалить';
        remove.setAttribute('aria-label', 'Удалить товар');
        remove.onclick = () => removeFromCart(item.id);
        row.append(img, info, remove);
        items.append(row);
    });
    const subtotal = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
    const shipping = subtotal >= 10000 ? 0 : 500;
    document.getElementById('cart-summary').innerHTML = `
        <h3>Итого</h3>
        <div class="summary-row"><span>Товары</span><span>${formatPrice(subtotal)}</span></div>
        <div class="summary-row"><span>Доставка</span><span>${shipping ? formatPrice(shipping) : 'Бесплатно'}</span></div>
        <div class="summary-total"><span>Итого</span><span class="total-price">${formatPrice(subtotal + shipping)}</span></div>
        <a href="checkout.php" class="btn btn-primary">Оформить заказ</a>`;
}

async function checkAuth() {
    const area = document.getElementById('auth-area');
    if (!area || location.pathname.includes('/admin/')) return;
    try {
        const res = await fetch('api/auth.php?action=check');
        const data = await res.json();
        if (!data.logged_in) {
            area.innerHTML = '<a href="login.php" class="auth-btn">Войти</a>';
            return;
        }
        const menu = document.createElement('details');
        menu.className = 'account-menu';
        const summary = document.createElement('summary');
        if (data.user.avatar_path) {
            const avatar = document.createElement('img');
            avatar.src = data.user.avatar_path;
            avatar.alt = '';
            avatar.className = 'header-avatar';
            summary.append(avatar);
        }
        summary.append(document.createTextNode(data.user.username));
        const links = document.createElement('div');
        links.className = 'account-links';
        const profile = document.createElement('a');
        profile.href = 'profile.php'; profile.textContent = 'Личный кабинет';
        links.append(profile);
        if (data.user.role === 'admin') {
            const admin = document.createElement('a');
            admin.href = 'admin/'; admin.textContent = 'Админ-панель'; links.append(admin);
        }
        const logoutButton = document.createElement('button');
        logoutButton.textContent = 'Выйти'; logoutButton.onclick = logout;
        links.append(logoutButton); menu.append(summary, links); area.replaceChildren(menu);
    } catch { area.innerHTML = '<a href="login.php" class="auth-btn">Войти</a>'; }
}

async function logout() {
    try {
        const res = await fetch('api/auth.php?action=logout', { method: 'POST' });
        if (!res.ok) throw new Error();
        location.href = 'index.php';
    } catch { shopNotice('Не удалось выйти из аккаунта'); }
}

document.addEventListener('DOMContentLoaded', () => {
    updateCartBadge();
    checkAuth();
    renderCart();
    const input = document.getElementById('search-input');
    if (input) {
        input.value = new URLSearchParams(location.search).get('search') || '';
        input.addEventListener('keydown', event => {
            if (event.key === 'Enter' && input.value.trim()) location.href = 'catalog.php?search=' + encodeURIComponent(input.value.trim());
        });
    }
});
window.addEventListener('storage', () => { updateCartBadge(); renderCart(); });
