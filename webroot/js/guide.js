(() => {
    const dialog = document.querySelector('[data-app-guide]');
    const trigger = document.querySelector('[data-guide-open]');
    if (!dialog || !trigger || typeof dialog.showModal !== 'function') return;

    const shell = document.querySelector('[data-app-shell]');
    const settings = shell.querySelector('[data-sidebar-settings]');
    const shade = shell.querySelector('[data-guide-shade]');
    const mask = shade.querySelector('path');
    const config = JSON.parse(dialog.dataset.guideConfig);
    const main = document.getElementById('main');
    const title = dialog.querySelector('[data-guide-title]');
    const description = dialog.querySelector('[data-guide-description]');
    const kind = dialog.querySelector('[data-guide-kind]');
    const choices = dialog.querySelector('[data-guide-choices]');
    const controls = dialog.querySelector('[data-guide-controls]');
    const progress = dialog.querySelector('[data-guide-progress]');
    const count = dialog.querySelector('[data-guide-count]');
    const link = dialog.querySelector('[data-guide-link]');
    const back = dialog.querySelector('[data-guide-back]');
    const next = dialog.querySelector('[data-guide-next]');
    const guides = {
        welcome: { key: 'welcome', label: 'Bienvenida', steps: config.welcome },
        tour: { key: 'tour', label: 'Recorrido por el panel', steps: config.tour },
        walkthrough: config.walkthrough && {
            key: 'section:' + config.route,
            label: config.walkthrough.title,
            steps: config.walkthrough.steps,
        },
    };
    const localPrefix = 'atletalab.guide.v1:' + config.key + ':';
    const memory = new Map();
    let mode = null;
    let index = 0;
    let highlighted = null;
    let settingsBeforeGuide = null;
    let layoutFrame = null;
    const layoutObserver = new ResizeObserver(scheduleLayout);
    layoutObserver.observe(dialog);

    function saved(guide) {
        if (memory.has(guide.key)) return memory.get(guide.key);
        try {
            return JSON.parse(localStorage.getItem(localPrefix + guide.key));
        } catch {
            return null;
        }
    }

    function save(status) {
        const guide = guides[mode];
        const state = { status, index };
        memory.set(guide.key, state);
        try { localStorage.setItem(localPrefix + guide.key, JSON.stringify(state)); } catch {}
    }

    function firstVisible(root, selector) {
        return [...root.querySelectorAll(selector)].find(element => element.getClientRects().length > 0
            && getComputedStyle(element).visibility === 'visible') ?? null;
    }

    function clearHighlight() {
        if (highlighted) {
            layoutObserver.unobserve(highlighted);
            highlighted.classList.remove('app-guide-target');
        }
        highlighted = null;
        dialog.classList.remove('app-guide--compact');
    }

    function revealNavigation(target) {
        const inSidebar = Boolean(target?.closest('[data-sidebar]'));
        shell.classList.toggle('app-shell--guide-nav', inSidebar);
        if (!settings) return;

        if (target && settings.contains(target)) {
            settingsBeforeGuide ??= settings.open;
            settings.open = true;
        } else if (settingsBeforeGuide !== null) {
            settings.open = settingsBeforeGuide;
            settingsBeforeGuide = null;
        }
    }

    function visibleTarget(width, height) {
        if (!highlighted?.isConnected || getComputedStyle(highlighted).visibility !== 'visible') return null;
        const bounds = highlighted.getBoundingClientRect();
        if (!bounds.width || !bounds.height) return null;

        const padding = 7;
        const spot = {
            left: Math.max(0, bounds.left - padding),
            top: Math.max(0, bounds.top - padding),
            right: Math.min(width, bounds.right + padding),
            bottom: Math.min(height, bounds.bottom + padding),
        };
        for (let parent = highlighted.parentElement; parent && parent !== shell; parent = parent.parentElement) {
            const style = getComputedStyle(parent);
            if (style.overflowX === 'visible' && style.overflowY === 'visible') continue;

            const clip = parent.getBoundingClientRect();
            if (style.overflowX !== 'visible') {
                spot.left = Math.max(spot.left, clip.left + parent.clientLeft);
                spot.right = Math.min(spot.right, clip.left + parent.clientLeft + parent.clientWidth);
            }
            if (style.overflowY !== 'visible') {
                spot.top = Math.max(spot.top, clip.top + parent.clientTop);
                spot.bottom = Math.min(spot.bottom, clip.top + parent.clientTop + parent.clientHeight);
            }
        }
        return spot.right > spot.left && spot.bottom > spot.top ? spot : null;
    }

    function chooseCorner(spot, width, height, gap) {
        const panel = dialog.getBoundingClientRect();
        const bottom = height - gap - panel.height;
        const right = width - gap - panel.width;
        const candidates = [
            { name: 'bottom-left', left: gap, top: bottom },
            { name: 'bottom-right', left: right, top: bottom },
            { name: 'top-left', left: gap, top: gap },
            { name: 'top-right', left: right, top: gap },
        ];
        let best = null;
        for (const corner of candidates) {
            const across = spot ? Math.max(0, Math.min(spot.right, corner.left + panel.width) - Math.max(spot.left, corner.left)) : 0;
            const down = spot ? Math.max(0, Math.min(spot.bottom, corner.top + panel.height) - Math.max(spot.top, corner.top)) : 0;
            const overlap = across * down;
            if (best === null || overlap < best.overlap) best = { ...corner, overlap, height: panel.height };
            if (overlap === 0) break;
        }
        return best;
    }

    function layout(alignTarget = false) {
        if (!mode) return;

        const { clientWidth: width, clientHeight: height } = document.documentElement;
        const gap = parseFloat(getComputedStyle(document.documentElement).fontSize);
        let spot = visibleTarget(width, height);
        let corner = chooseCorner(spot, width, height, gap);
        if (corner.overlap && !dialog.classList.contains('app-guide--compact')) {
            dialog.classList.add('app-guide--compact');
            corner = chooseCorner(spot, width, height, gap);
        }
        if (corner.overlap && alignTarget) {
            highlighted.scrollIntoView({ block: corner.name.startsWith('bottom') ? 'start' : 'end', inline: 'nearest' });
            spot = visibleTarget(width, height);
            corner = chooseCorner(spot, width, height, gap);
        }
        dialog.dataset.placement = corner.name;

        // An oversized section remains scrollable. Leave its visible area beside the guide lit.
        if (spot && corner.overlap) {
            if (corner.name.startsWith('bottom')) spot.bottom = Math.min(spot.bottom, corner.top - gap / 2);
            else spot.top = Math.max(spot.top, corner.top + corner.height + gap / 2);
        }
        const cutout = spot && spot.bottom > spot.top
            ? ` M${spot.left} ${spot.top}H${spot.right}V${spot.bottom}H${spot.left}Z`
            : '';
        shade.setAttribute('viewBox', `0 0 ${width} ${height}`);
        mask.setAttribute('d', `M0 0H${width}V${height}H0Z${cutout}`);
    }

    function scheduleLayout() {
        if (!mode || layoutFrame !== null) return;
        layoutFrame = requestAnimationFrame(() => {
            layoutFrame = null;
            layout();
        });
    }

    function clearPresentation() {
        clearHighlight();
        revealNavigation(null);
        shade.setAttribute('hidden', '');
        dialog.classList.remove('app-guide--spotlight');
        delete dialog.dataset.placement;
        if (layoutFrame !== null) cancelAnimationFrame(layoutFrame);
        layoutFrame = null;
    }

    function showTarget(step, navTarget) {
        clearHighlight();
        revealNavigation(navTarget);
        if (navTarget) {
            highlighted = navTarget;
        } else if (mode === 'walkthrough' || (mode === 'welcome' && config.startWelcome && step.target)) {
            highlighted = (step.target && firstVisible(main, step.target)) || firstVisible(main, 'h1');
        }

        if (highlighted) {
            highlighted.classList.add('app-guide-target');
            layoutObserver.observe(highlighted);
            highlighted.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        }
        dialog.classList.add('app-guide--spotlight');
        shade.removeAttribute('hidden');
        layout(true);
    }

    function render() {
        const guide = guides[mode];
        choices.hidden = Boolean(guide);
        controls.hidden = !guide;
        kind.hidden = !guide;
        link.hidden = true;
        if (!guide) {
            clearPresentation();
            title.textContent = 'Guías de AtletaLab';
            description.textContent = 'Elige una guía para empezar o continuar.';
            return;
        }

        const step = guide.steps[index];
        const navTarget = step.nav ? shell.querySelector('[data-guide-nav="' + step.nav + '"]') : null;
        const group = navTarget?.closest('[data-sidebar-settings]')?.querySelector('summary').getAttribute('aria-label');
        kind.textContent = group ? guide.label + ' · ' + group : guide.label;
        title.textContent = step.title;
        description.textContent = step.text;
        progress.max = guide.steps.length;
        progress.value = index + 1;
        count.textContent = 'Paso ' + (index + 1) + ' de ' + guide.steps.length;
        back.disabled = index === 0;
        next.textContent = index + 1 === guide.steps.length ? 'Finalizar' : 'Siguiente';
        if (step.url && new URL(step.url, window.location.href).pathname !== window.location.pathname) {
            link.href = step.url;
            link.textContent = 'Abrir ' + step.title;
            link.hidden = false;
        }
        showTarget(step, navTarget);
    }

    function open(selected = null) {
        mode = selected;
        const guide = guides[mode];
        index = 0;
        if (guide) {
            const state = saved(guide);
            if (state?.status === 'active' && Number.isInteger(state.index)) {
                index = Math.max(0, Math.min(state.index, guide.steps.length - 1));
            }
            save('active');
        }

        const modal = mode !== 'walkthrough';
        if (dialog.open && dialog.matches(':modal') !== modal) dialog.close();
        if (!dialog.open) {
            if (modal) dialog.showModal();
            else dialog.show();
        }
        render();
        title.focus({ preventScroll: true });
    }

    function close(status) {
        const currentFocus = document.activeElement;
        const focusOutside = currentFocus !== document.body && !dialog.contains(currentFocus);
        const preferred = mode === 'walkthrough' ? (focusOutside ? currentFocus : highlighted) : trigger;
        if (mode && status) save(status);
        mode = null;
        clearPresentation();
        dialog.close();

        const fallback = trigger.closest('[inert]') ? document.querySelector('[data-sidebar-dismiss]') : trigger;
        const available = preferred instanceof HTMLElement && preferred.getClientRects().length > 0
            && !preferred.closest('[inert]') && !preferred.matches(':disabled');
        const focus = available ? preferred : fallback;
        if (focus.tabIndex < 0 && !focus.hasAttribute('tabindex')) {
            focus.setAttribute('tabindex', '-1');
            focus.addEventListener('blur', () => focus.removeAttribute('tabindex'), { once: true });
        }
        focus.focus();
    }

    function move(change) {
        index += change;
        save('active');
        render();
        title.focus({ preventScroll: true });
    }

    trigger.hidden = false;
    trigger.addEventListener('click', () => open());
    for (const button of choices.querySelectorAll('[data-guide-start]')) {
        button.addEventListener('click', () => open(button.dataset.guideStart));
    }
    back.addEventListener('click', () => move(-1));
    next.addEventListener('click', () => {
        if (index + 1 === guides[mode].steps.length) close('completed');
        else move(1);
    });
    dialog.querySelector('[data-guide-skip]').addEventListener('click', () => close('skipped'));
    dialog.querySelector('[data-guide-close]').addEventListener('click', () => close());
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        close();
    });
    document.addEventListener('keydown', event => {
        if (mode === 'walkthrough' && event.key === 'Escape' && !trigger.closest('[inert]')) {
            event.preventDefault();
            close();
        }
    }, { capture: true });
    window.addEventListener('resize', scheduleLayout);
    window.addEventListener('scroll', scheduleLayout, { capture: true, passive: true });

    if (config.startWelcome && !saved(guides.welcome)) open('welcome');
})();
