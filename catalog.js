let currentPage = 1;
let requestVersion = 0;
const filters = { category: '', brand: '', min_price: '', max_price: '', sort: 'new', in_stock: '' };

async function loadFilters() {
    try {
        const [categories, brands] = await Promise.all(['categories', 'brands'].map(async action => {
            const res = await fetch('api/products.php?action=' + action);
            if (!res.ok) throw new Error('Ошибка загрузки фильтров');
            return (await res.json())[action];
        }));
        for (const [type, values] of [['category', categories], ['brand', brands]]) {
            const container = document.getElementById(type + '-filters');
            container.replaceChildren();
            values.forEach(item => {
                const label = document.createElement('label');
                const input = document.createElement('input');
                input.type = 'checkbox';
                input.value = item.id;
                input.checked = (filters[type] || '').split(',').includes(String(item.id));
                input.addEventListener('change', () => toggleFilter(type));
                label.append(input, document.createTextNode(item.name));
                container.append(label);
            });
        }
    } catch (error) { shopNotice(error.message); }
}

function toggleFilter(type) {
    const checked = document.querySelectorAll('#' + type + '-filters input:checked');
    filters[type] = Array.from(checked, item => item.value).join(',');
    currentPage = 1;
    loadProducts();
}

function setPriceFilter() {
    filters.min_price = document.getElementById('min-price').value;
    filters.max_price = document.getElementById('max-price').value;
    currentPage = 1;
    loadProducts();
}

function resetFilters() {
    Object.assign(filters, { category: '', brand: '', min_price: '', max_price: '', sort: 'new', in_stock: '' });
    document.querySelectorAll('.filters-panel input').forEach(input => {
        if (input.type === 'checkbox') input.checked = false;
        else input.value = '';
    });
    document.getElementById('sort-select').value = 'new';
    document.getElementById('stock-filter').checked = false;
    history.replaceState(null, '', 'catalog.php');
    currentPage = 1;
    loadProducts();
}

async function loadProducts() {
    const version = ++requestVersion;
    const params = new URLSearchParams({ action: 'list', page: currentPage });
    Object.entries(filters).forEach(([key, value]) => { if (value) params.set(key, value); });
    const search = new URLSearchParams(location.search).get('search');
    if (search) params.set('search', search);
    const grid = document.getElementById('products-grid');
    const count = document.getElementById('results-count');
    const pages = document.getElementById('pagination');
    grid.innerHTML = '<p class="empty-state">Загрузка товаров…</p>';
    pages.replaceChildren();
    try {
        const res = await fetch('api/products.php?' + params);
        const data = await res.json();
        if (version !== requestVersion) return;
        if (!res.ok || data.error) throw new Error(data.error || 'Ошибка загрузки');
        currentPage = data.page;
        grid.replaceChildren();
        if (!data.products.length) {
            grid.innerHTML = '<div class="empty-state"><h3>Ничего не найдено</h3><p>Попробуйте изменить фильтры.</p></div>';
        } else data.products.forEach(product => grid.append(productCard(product)));
        count.textContent = 'Найдено: ' + data.total;
        if (data.pages > 1) {
            for (let page = 1; page <= data.pages; page++) {
                const button = document.createElement('button');
                button.textContent = page;
                button.classList.toggle('active', page === currentPage);
                button.addEventListener('click', () => goToPage(page));
                pages.append(button);
            }
        }
    } catch (error) {
        if (version !== requestVersion) return;
        grid.innerHTML = '<p class="empty-state">Не удалось загрузить каталог. Проверьте подключение к базе данных.</p>';
        count.textContent = '';
    }
}

function goToPage(page) {
    currentPage = page;
    loadProducts();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function toggleFilters() {
    document.getElementById('filters-panel').classList.toggle('show');
}

document.addEventListener('DOMContentLoaded', () => {
    const query = new URLSearchParams(location.search);
    filters.category = query.get('category') || '';
    filters.brand = query.get('brand') || '';
    const search = query.get('search');
    if (search) document.getElementById('search-term').textContent = 'Поиск: «' + search + '»';
    document.getElementById('sort-select').addEventListener('change', event => {
        filters.sort = event.target.value;
        currentPage = 1;
        loadProducts();
    });
    document.getElementById('stock-filter').addEventListener('change', event => {
        filters.in_stock = event.target.checked ? '1' : '';
        currentPage = 1;
        loadProducts();
    });
    loadFilters();
    loadProducts();
});
