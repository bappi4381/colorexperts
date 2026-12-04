const reducedMotion = () =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const slidesPerView = () => {
    if (window.matchMedia('(min-width: 1024px)').matches) {
        return 3;
    }

    if (window.matchMedia('(min-width: 640px)').matches) {
        return 2;
    }

    return 1;
};

const initServicePriceCarousel = (root) => {
    const track = root.querySelector('[data-spc-track]');
    const slides = [...root.querySelectorAll('[data-spc-slide]')];
    const prev = root.querySelector('[data-spc-prev]');
    const next = root.querySelector('[data-spc-next]');
    const dotsHost = root.querySelector('[data-spc-dots]');

    if (!track || slides.length === 0) {
        return;
    }

    let index = 0;

    const pageCount = () => Math.max(1, Math.ceil(slides.length / slidesPerView()));

    const renderDots = () => {
        if (!dotsHost) {
            return;
        }

        dotsHost.innerHTML = '';
        const pages = pageCount();

        for (let i = 0; i < pages; i += 1) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'ce-service-price-carousel__dot';
            button.setAttribute('aria-label', `Go to pricing page ${i + 1}`);
            button.setAttribute('aria-current', i === index ? 'true' : 'false');
            button.addEventListener('click', () => goTo(i));
            dotsHost.appendChild(button);
        }
    };

    const goTo = (pageIndex) => {
        const pages = pageCount();
        index = Math.max(0, Math.min(pageIndex, pages - 1));
        const perView = slidesPerView();
        const target = slides[index * perView];

        if (target) {
            track.scrollTo({
                left: target.offsetLeft,
                behavior: reducedMotion() ? 'auto' : 'smooth',
            });
        }

        renderDots();
    };

    prev?.addEventListener('click', () => goTo(index - 1));
    next?.addEventListener('click', () => goTo(index + 1));

    root.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight') {
            event.preventDefault();
            goTo(index + 1);
        }

        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            goTo(index - 1);
        }
    });

    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => goTo(Math.min(index, pageCount() - 1)), 120);
    });

    renderDots();
};

document.querySelectorAll('[data-service-price-carousel]').forEach(initServicePriceCarousel);
