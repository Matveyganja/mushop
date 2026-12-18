let currentSlide = 0;
let slideInterval;
const slidesData = [
    { label: 'Электрогитары', title: 'Найди своё звучание', text: 'Электрогитары, клавишные и ударные для репетиций, сцены и студии.', image: 'Fender Stratocaster.jpg', search: 'Fender' },
    { label: 'Клавишные', title: 'От первой ноты до сцены', text: 'Цифровые пианино и синтезаторы в одном каталоге.', image: 'Yamaha P-45.jpg', search: 'Yamaha' },
    { label: 'Ударные', title: 'Держи свой ритм', text: 'Акустические и электронные ударные установки.', image: 'Pearl Export EXX.jpg', search: 'Pearl' },
    { label: 'Синтезаторы', title: 'Исследуй новые тембры', text: 'Инструменты для саунд-дизайна и музыкальных экспериментов.', image: 'Korg Minilogue XD.webp', search: 'Korg' }
];

function initSlider() {
    const slider = document.getElementById('slider');
    const dots = document.getElementById('slider-dots');
    if (!slider || !dots) return;
    slidesData.forEach((slide, i) => {
        const panel = document.createElement('article');
        panel.className = 'slide';
        panel.innerHTML = `
            <div class="hero-copy">
                <span class="hero-label">MusicShop / ${slide.label}</span>
                <h2>${slide.title}</h2><p>${slide.text}</p>
                <a class="hero-link" href="catalog.php?search=${encodeURIComponent(slide.search)}">Смотреть подборку</a>
            </div>
            <div class="hero-art"><img alt="" src="images/products/${encodeURIComponent(slide.image)}"></div>`;
        slider.append(panel);
        const dot = document.createElement('button');
        dot.type = 'button'; dot.className = 'dot' + (i === 0 ? ' active' : '');
        dot.setAttribute('aria-label', 'Слайд ' + (i + 1));
        dot.onclick = () => goToSlide(i); dots.append(dot);
    });
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches) startSlider();
    const section = slider.closest('.slider-section');
    section.addEventListener('mouseenter', () => clearInterval(slideInterval));
    section.addEventListener('mouseleave', () => { if (!matchMedia('(prefers-reduced-motion: reduce)').matches) startSlider(); });
    section.addEventListener('focusin', () => clearInterval(slideInterval));
    section.addEventListener('focusout', event => {
        if (!section.contains(event.relatedTarget) && !matchMedia('(prefers-reduced-motion: reduce)').matches) startSlider();
    });
}

function goToSlide(index) {
    currentSlide = (index + slidesData.length) % slidesData.length;
    document.getElementById('slider').style.transform = 'translateX(-' + currentSlide * 100 + '%)';
    document.querySelectorAll('.slider-dots .dot').forEach((dot, i) => dot.classList.toggle('active', i === currentSlide));
    if (slideInterval) startSlider();
}
function nextSlide() { goToSlide(currentSlide + 1); }
function prevSlide() { goToSlide(currentSlide - 1); }
function startSlider() {
    clearInterval(slideInterval);
    slideInterval = setInterval(nextSlide, 6500);
}
