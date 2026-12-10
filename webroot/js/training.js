(() => {
    'use strict';

    const appendFields = (template, list, index) => {
        const fragment = template.content.cloneNode(true);
        fragment.querySelectorAll('[name]').forEach((field) => {
            field.name = field.name.replace('__index__', String(index));
        });
        const number = fragment.querySelector('[data-set-number]');
        if (number) number.textContent = String(index + 1);
        const focus = fragment.querySelector('select, input[type="number"]');
        list.append(fragment);
        focus?.focus();
    };

    document.querySelectorAll('[data-plan-editor]').forEach((form) => {
        form.addEventListener('change', (event) => {
            const select = event.target;
            if (!select.matches('[data-plan-exercise]')) return;
            const image = select.closest('[data-plan-row]').querySelector('[data-plan-preview]');
            const src = select.selectedOptions[0].dataset.image;
            image.hidden = !src;
            if (src) image.src = src;
            else image.removeAttribute('src');
        });
        const add = form.querySelector('[data-add-plan]');
        const list = form.querySelector('[data-plan-items]');
        if (!add || !list) return;
        add.addEventListener('click', () => {
            const index = list.querySelectorAll('[data-plan-row]').length;
            if (index < 30) appendFields(form.querySelector('[data-plan-template]'), list, index);
            add.disabled = index >= 29;
        });
    });

    document.querySelectorAll('[data-session-exercise]').forEach((exercise) => {
        const record = exercise.querySelector('[data-record-exercise]');
        const list = exercise.querySelector('[data-set-list]');
        const add = exercise.querySelector('[data-add-set]');
        exercise.addEventListener('input', (event) => {
            if (event.target instanceof HTMLInputElement && event.target.type === 'number' && event.target.value !== '') record.checked = true;
        });
        add.addEventListener('click', () => {
            const index = list.querySelectorAll('[data-set-row]').length;
            if (index < 50) appendFields(exercise.querySelector('[data-set-template]'), list, index);
            add.disabled = index >= 49;
        });
    });

    document.querySelectorAll('[data-local-datetime]').forEach((input) => {
        input.type = 'datetime-local';
        input.step = '1';
    });

    document.querySelectorAll('[data-confirm-action]').forEach((button) => {
        button.addEventListener('click', (event) => {
            if (!window.confirm(button.dataset.confirmAction)) event.preventDefault();
        });
    });
})();
