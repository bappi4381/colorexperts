const HEADER_SELECTOR = '[data-site-header]';

const closeAllMenus = (except = null) => {
    document.querySelectorAll(`${HEADER_SELECTOR} [data-menu-item]`).forEach((item) => {
        if (except && item === except) {
            return;
        }

        item.removeAttribute('data-menu-open');
        const trigger = item.querySelector('[data-menu-trigger]');

        if (trigger) {
            trigger.setAttribute('aria-expanded', 'false');
        }
    });
};

const bindMenuNav = () => {
    const header = document.querySelector(HEADER_SELECTOR);

    if (!header || header.dataset.menuNavBound === '1') {
        return;
    }

    header.dataset.menuNavBound = '1';

    header.querySelectorAll('[data-menu-item]').forEach((item) => {
        const trigger = item.querySelector('[data-menu-trigger]');

        if (!trigger) {
            return;
        }

        const openMenu = () => {
            closeAllMenus(item);
            item.setAttribute('data-menu-open', '');
            item.dataset.menuHover = '';
            trigger.setAttribute('aria-expanded', 'true');
        };

        const closeMenu = () => {
            item.removeAttribute('data-menu-open');
            delete item.dataset.menuHover;
            trigger.setAttribute('aria-expanded', 'false');
        };

        item.addEventListener('mouseenter', () => {
            openMenu();
        });

        item.addEventListener('mouseleave', () => {
            if (!item.contains(document.activeElement)) {
                closeMenu();
            }
        });

        trigger.addEventListener('click', (event) => {
            event.preventDefault();

            if (item.hasAttribute('data-menu-open')) {
                closeMenu();
            } else {
                openMenu();
                trigger.focus();
            }
        });

        trigger.addEventListener('focus', () => {
            item.dataset.menuFocus = '';
            openMenu();
        });

        item.addEventListener('focusout', (event) => {
            if (item.contains(event.relatedTarget)) {
                return;
            }

            delete item.dataset.menuFocus;
            closeMenu();
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllMenus();
        }
    });
};

bindMenuNav();