function initBeforeAfter(root) {
    const range = root.querySelector('.ce-ba-range');

    if (! range) {
        return;
    }

    const sync = () => {
        root.style.setProperty('--ce-ba-pos', `${range.value}%`);
    };

    range.addEventListener('input', sync);
    sync();
}

document.querySelectorAll('[data-before-after]').forEach(initBeforeAfter);
