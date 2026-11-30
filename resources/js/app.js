const menuBuilderRoot = document.querySelector('[data-menu-builder]');

if (menuBuilderRoot) {
    import('./menu-builder');
}

if (document.querySelector('[data-testimonial-carousel]')) {
    import('./testimonial-carousel');
}

if (document.querySelector('[data-before-after]')) {
    import('./before-after');
}

const siteHeader = document.querySelector('[data-site-header]');

if (siteHeader) {
    const syncHeaderShadow = () => {
        siteHeader.classList.toggle('is-scrolled', window.scrollY > 8);
    };

    syncHeaderShadow();
    window.addEventListener('scroll', syncHeaderShadow, { passive: true });
}
