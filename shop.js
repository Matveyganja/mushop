/* Shared product cards and favorites. Guest favorites stay in this browser. */
const shopFavorites = { ids: [], loggedIn: false, token: '', ready: null };
const guestKey = 'musicshop_favorites';

function escapeShop(value) {
    return String(value ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
}

function readGuestFavorites() {
    try {
        const ids = JSON.parse(localStorage.getItem(guestKey) || '[]');
        return Array.isArray(ids) ? [...new Set(ids.map(Number).filter(n => Number.isInteger(n) && n > 0))].slice(0, 200) : [];
    } catch { return []; }
}

async function favoriteRequest(action, values = {}) {
    const body = new URLSearchParams({ action, ...values });
    const res = await fetch('api/favorites.php', {
        method: 'POST', headers: { 'X-CSRF-Token': shopFavorites.token }, body
    });
    const data = await res.json();
    if (!res.ok || data.error) throw new Error(data.error || 'Не удалось сохранить избранное');
    return data;
}

async function initFavorites() {
    try {
        const res = await fetch('api/favorites.php');
        const data = await res.json();
        if (!res.ok || data.error) throw new Error(data.error || 'Ошибка избранного');
        shopFavorites.loggedIn = data.logged_in;
        shopFavorites.token = data.csrf;
        const guest = readGuestFavorites();
        shopFavorites.ids = data.logged_in ? data.ids : guest;
        if (data.logged_in && guest.length) {
            const merged = await favoriteRequest('merge', { ids: JSON.stringify(guest) });
            shopFavorites.ids = merged.ids;
            localStorage.removeItem(guestKey);
        }
    } catch (error) {
        shopFavorites.ids = readGuestFavorites();
        shopFavorites.error = true;
        shopNotice('Не удалось загрузить избранное. Проверьте подключение к БД и импорт upgrade.sql.');
    }
    refreshFavoriteButtons();
}

function refreshFavoriteButtons() {
    document.querySelectorAll('[data-favorite]').forEach(button => {
        const selected = shopFavorites.ids.includes(Number(button.dataset.favorite));
        button.classList.toggle('is-favorite', selected);
        button.setAttribute('aria-pressed', String(selected));
        button.setAttribute('aria-label', selected ? 'Убрать из избранного' : 'В избранное');
        button.textContent = selected ? 'В избранном' : 'В избранное';
    });
    document.querySelectorAll('[data-favorites-count]').forEach(el => {
        el.textContent = shopFavorites.ids.length;
    });
}

async function toggleFavorite(id, button) {
    await shopFavorites.ready;
    if (shopFavorites.error) return;
    if (button) button.disabled = true;
    const selected = shopFavorites.ids.includes(id);
    try {
        if (shopFavorites.loggedIn) {
            const data = await favoriteRequest(selected ? 'remove' : 'add', { id });
            shopFavorites.ids = data.ids;
        } else {
            shopFavorites.ids = selected ? shopFavorites.ids.filter(n => n !== id) : [...shopFavorites.ids, id].slice(0, 200);
            localStorage.setItem(guestKey, JSON.stringify(shopFavorites.ids));
        }
        refreshFavoriteButtons();
        shopNotice(selected ? 'Удалено из избранного' : 'Добавлено в избранное');
        document.dispatchEvent(new CustomEvent('favorites:changed'));
    } catch (error) {
        shopNotice(error.message);
    } finally {
        if (button) button.disabled = false;
    }
}

function productCard(product) {
    const id = Number(product.id);
    const card = document.createElement('article');
    card.className = 'product-card shop-card';
    const img = product.image || '';
    card.innerHTML = `
        <div class="shop-card-media">
            <a href="product.php?id=${id}" class="shop-image-link">
                <img loading="lazy" src="${escapeShop(img || 'images/placeholder.svg')}" alt="${escapeShop(product.name)}">
            </a>
            <button type="button" class="favorite-btn" data-favorite="${id}" aria-label="В избранное" aria-pressed="false">В избранное</button>
        </div>
        <div class="product-card-info">
            <span class="product-card-category">${escapeShop(product.category_name)}</span>
            <a href="product.php?id=${id}"><h3 class="product-card-name">${escapeShop(product.name)}</h3></a>
            <span class="product-card-brand">${escapeShop(product.brand_name)}</span>
            <div class="product-card-price">${formatPrice(product.price)}</div>
            <button type="button" class="product-card-btn" ${Number(product.stock) < 1 ? 'disabled' : ''}>
                ${Number(product.stock) > 0 ? 'В корзину' : 'Нет в наличии'}
            </button>
        </div>`;
    card.querySelector('img').addEventListener('error', event => {
        if (!event.target.src.endsWith('/images/placeholder.svg')) event.target.src = 'images/placeholder.svg';
    });
    card.querySelector('[data-favorite]').addEventListener('click', event => toggleFavorite(id, event.currentTarget));
    card.querySelector('.product-card-btn').addEventListener('click', () => addToCart(id, product.name, product.price, img));
    shopFavorites.ready.then(refreshFavoriteButtons);
    return card;
}

document.addEventListener('DOMContentLoaded', () => {
    shopFavorites.ready = initFavorites();
});
