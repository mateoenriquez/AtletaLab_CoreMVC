(() => {
    const shell = document.querySelector('[data-app-shell]');
    if (!shell) return;

    for (const photo of shell.querySelectorAll('.profile-avatar__image')) {
        if (photo.complete && photo.naturalWidth === 0) photo.remove();
        else photo.addEventListener('error', () => photo.remove(), { once: true });
    }

    const toggle = shell.querySelector('[data-sidebar-toggle]');
    const sidebar = shell.querySelector('[data-sidebar]');
    const body = shell.querySelector('.app-shell__body');
    const overlay = shell.querySelector('[data-sidebar-close]');
    const skipLink = shell.querySelector('.skip-link');
    const mobile = window.matchMedia('(max-width: 760px)');
    let collapsed = false;
    try { collapsed = localStorage.getItem('atletalab.sidebar') === 'collapsed'; } catch {}

    function sync(open = false) {
        const mobileOpen = mobile.matches && open;
        shell.classList.toggle('app-shell--drawer', mobileOpen);
        shell.classList.toggle('app-shell--collapsed', !mobile.matches && collapsed);
        sidebar.inert = mobile.matches && !mobileOpen;
        body.inert = mobileOpen;
        skipLink.inert = mobileOpen;
        overlay.hidden = !mobileOpen;
        toggle.setAttribute('aria-expanded', String(mobile.matches ? mobileOpen : !collapsed));
    }

    toggle.addEventListener('click', () => {
        if (mobile.matches) {
            const open = !shell.classList.contains('app-shell--drawer');
            sync(open);
            if (open) sidebar.querySelector('a').focus();
            return;
        }
        collapsed = !collapsed;
        try { localStorage.setItem('atletalab.sidebar', collapsed ? 'collapsed' : 'open'); } catch {}
        sync();
    });

    shell.querySelector('[data-sidebar-settings] summary')?.addEventListener('click', () => {
        if (!mobile.matches && collapsed) {
            collapsed = false;
            sync();
        }
    });

    function closeDrawer() {
        sync();
        toggle.focus();
    }

    overlay.addEventListener('click', closeDrawer);
    shell.querySelector('[data-sidebar-dismiss]').addEventListener('click', closeDrawer);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && shell.classList.contains('app-shell--drawer')) closeDrawer();
    });
    mobile.addEventListener('change', () => {
        const focusInSidebar = sidebar.contains(document.activeElement);
        sync();
        if (mobile.matches && focusInSidebar) toggle.focus();
    });
    shell.setAttribute('data-drawer-ready', '');
    sync();
})();
