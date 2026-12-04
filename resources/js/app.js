const menuBuilderRoot = document.querySelector('[data-menu-builder]');

if (menuBuilderRoot) {
    import('./menu-builder');
}

if (document.querySelector('[data-testimonial-carousel]')) {
    import('./testimonial-carousel');
}

if (document.querySelector('[data-pricing-sample-carousel]')) {
    import('./pricing-sample-carousel');
}

if (document.querySelector('[data-service-price-carousel]')) {
    import('./service-price-carousel');
}

if (document.querySelector('[data-before-after]')) {
    import('./before-after');
}

if (document.querySelector('[data-quote-form]')) {
    import('./quote-uploader');
}

document.addEventListener('livewire:init', () => {
    if (document.querySelector('[data-quote-form]')) {
        import('./quote-uploader');
    }
});

const siteHeader = document.querySelector('[data-site-header]');

if (siteHeader) {
    const syncHeaderShadow = () => {
        siteHeader.classList.toggle('is-scrolled', window.scrollY > 8);
    };

    syncHeaderShadow();
    window.addEventListener('scroll', syncHeaderShadow, { passive: true });

    import('./menu-nav');
}
