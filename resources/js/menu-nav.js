const HEADER_SELECTOR = '[data-site-header]';

const closeAllMenus = (exceptPanelId = null) => {
    const header = document.querySelector(HEADER_SELECTOR);

    if (!header) {
        return;
    }

    header.querySelectorAll('[data-menu-item]').forEach((item) => {
        item.removeAttribute('data-menu-open');
        const trigger = item.querySelector('[data-menu-trigger]');

        if (trigger) {
            trigger.setAttribute('aria-expanded', 'false');
        }
    });

    header.querySelectorAll('[data-mega-panel], [data-dropdown-panel]').forEach((panel) => {
        if (exceptPanelId && panel.id === exceptPanelId) {
            return;
        }

        panel.dataset.open = 'false';
    });
};

const openPanel = (panelId) => {
    closeAllMenus(panelId);

    const panel = document.getElementById(panelId);

    if (panel) {
        panel.dataset.open = 'true';
    }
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

        const panelId = trigger.getAttribute('aria-controls');

        const openMenu = () => {
            if (panelId) {
                openPanel(panelId);
            }

            item.setAttribute('data-menu-open', '');
            item.dataset.menuHover = '';
            trigger.setAttribute('aria-expanded', 'true');
        };

        const closeMenu = () => {
            item.removeAttribute('data-menu-open');
            delete item.dataset.menuHover;

            if (panelId) {
                const panel = document.getElementById(panelId);
                if (panel) {
                    panel.dataset.open = 'false';
                }
            }

            trigger.setAttribute('aria-expanded', 'false');
        };

        item.addEventListener('mouseenter', () => {
            openMenu();
        });

        item.addEventListener('mouseleave', (event) => {
            const panel = panelId ? document.getElementById(panelId) : null;
            const next = event.relatedTarget;

            if (panel && next instanceof Node && panel.contains(next)) {
                return;
            }

            if (!item.contains(document.activeElement)) {
                closeMenu();
            }
        });

        if (panelId) {
            const panel = document.getElementById(panelId);

            if (panel) {
                panel.addEventListener('mouseenter', () => {
                    openMenu();
                });

                panel.addEventListener('mouseleave', (event) => {
                    const next = event.relatedTarget;

                    if (next instanceof Node && item.contains(next)) {
                        return;
                    }

                    closeMenu();
                });
            }
        }

        trigger.addEventListener('click', (event) => {
            const divisionUrl = trigger.dataset.divisionNavUrl;

            if (divisionUrl) {
                window.location.href = divisionUrl;

                return;
            }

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

    const drawer = header.querySelector('[data-nav-drawer]');
    const openBtn = header.querySelector('[data-nav-drawer-open]');
    const closeBtn = header.querySelector('[data-nav-drawer-close]');

    const closeDrawer = () => {
        if (!drawer) {
            return;
        }

        drawer.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');

        if (openBtn) {
            openBtn.setAttribute('aria-expanded', 'false');
        }
    };

    const openDrawer = () => {
        if (!drawer) {
            return;
        }

        drawer.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        closeAllMenus();

        if (openBtn) {
            openBtn.setAttribute('aria-expanded', 'true');
        }
    };

    openBtn?.addEventListener('click', openDrawer);
    closeBtn?.addEventListener('click', closeDrawer);
};

bindMenuNav();