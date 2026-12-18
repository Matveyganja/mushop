let productData = null;
let quantity = 1;

document.addEventListener('DOMContentLoaded', async () => {
    const container = document.getElementById('product-content');
    const id = Number(new URLSearchParams(location.search).get('id'));
    if (!Number.isInteger(id) || id < 1) {
        container.innerHTML = '<p class="empty-state">Товар не найден</p>';
        return;
    }
    try {
        const res = await fetch('api/products.php?action=get&id=' + id);
        const data = await res.json();
        if (!res.ok || !data.product) throw new Error();
        productData = data.product;
        const p = productData;
        document.title = p.name + ' — MusicShop';
        container.innerHTML = `
            <div class="product-detail">
                <div class="product-image"><img src="${escapeShop(p.image || 'images/placeholder.svg')}" alt="${escapeShop(p.name)}"></div>
                <div class="product-info">
                    <span class="product-category-badge">${escapeShop(p.category_name)}</span>
                    <h1 class="product-title">${escapeShop(p.name)}</h1>
                    <p class="product-brand">Бренд: ${escapeShop(p.brand_name || 'Не указан')}</p>
                    <div class="product-price">${formatPrice(p.price)}</div>
                    <p class="product-description">${escapeShop(p.description)}</p>
                    <span class="product-stock ${Number(p.stock) > 0 ? 'in-stock' : 'out-of-stock'}">${Number(p.stock) > 0 ? 'В наличии: ' + Number(p.stock) + ' шт.' : 'Нет в наличии'}</span>
                    <div class="product-actions">
                        ${Number(p.stock) > 0 ? '<div class="quantity-control"><button id="qty-minus" aria-label="Меньше">−</button><span id="qty-display">1</span><button id="qty-plus" aria-label="Больше">+</button></div><button class="add-to-cart-btn" id="detail-add">В корзину</button>' : ''}
                        <button class="favorite-btn detail-favorite" data-favorite="${id}" aria-label="В избранное">В избранное</button>
                    </div>
                    <a class="text-link product-question-link" href="request.php?product_id=${id}">Задать вопрос об инструменте</a>
                </div>
            </div>`;
        container.querySelector('img').onerror = event => {
            event.target.onerror = null; event.target.src = 'images/placeholder.svg';
        };
        const update = () => { document.getElementById('qty-display').textContent = quantity; };
        document.getElementById('qty-minus')?.addEventListener('click', () => { quantity = Math.max(1, quantity - 1); update(); });
        document.getElementById('qty-plus')?.addEventListener('click', () => { quantity = Math.min(Number(p.stock), 99, quantity + 1); update(); });
        document.getElementById('detail-add')?.addEventListener('click', () => addToCart(id, p.name, p.price, p.image, quantity));
        container.querySelector('[data-favorite]').addEventListener('click', event => toggleFavorite(id, event.currentTarget));
        await shopFavorites.ready;
        refreshFavoriteButtons();
    } catch {
        container.innerHTML = '<p class="empty-state">Не удалось загрузить товар.</p>';
    }
});
