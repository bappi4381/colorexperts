const menuBuilderRoot = document.querySelector('[data-menu-builder]');

if (menuBuilderRoot) {
    import('./menu-builder');
}

if (document.querySelector('[data-testimonial-carousel]')) {
    import('./testimonial-carousel');
}
