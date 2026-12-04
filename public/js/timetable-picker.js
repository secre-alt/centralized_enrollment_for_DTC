/* Bounded resource pickers; the original select owns the submitted value. */
(function () {
    'use strict';
    document.querySelectorAll('select[data-timetable-picker]').forEach(select => {
        const wrapper = document.createElement('div');
        wrapper.className = 'tt-picker';
        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'form-control';
        input.id = select.id + '-picker';
        input.autocomplete = 'off';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-haspopup', 'listbox');
        input.setAttribute('aria-expanded', 'false');
        if (select.hasAttribute('aria-describedby')) input.setAttribute('aria-describedby', select.getAttribute('aria-describedby'));
        const popup = document.createElement('div');
        popup.className = 'tt-picker-options';
        popup.id = select.id + '-options';
        popup.setAttribute('role', 'listbox');
        popup.hidden = true;
        input.setAttribute('aria-controls', popup.id);
        const label = document.querySelector('label[for="' + select.id + '"]');
        if (label) {
            popup.setAttribute('aria-label', label.firstChild.textContent.trim());
            label.htmlFor = input.id;
        }
        select.before(wrapper);
        wrapper.append(input, popup);
        select.hidden = true;
        let matches = [];
        let active = -1;
        function sync() {
            input.value = select.selectedOptions[0]?.textContent || '';
            input.disabled = select.disabled || select.matches(':disabled');
        }
        function close() {
            popup.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            sync();
        }
        function position() {
            if (popup.hidden) return;
            const rect = input.getBoundingClientRect();
            const below = innerHeight - rect.bottom - 8;
            const above = rect.top - 8;
            const upward = below < 160 && above > below;
            popup.style.maxHeight = Math.max(0, Math.min(240, upward ? above : below)) + 'px';
            popup.style.width = rect.width + 'px';
            popup.style.left = rect.left + 'px';
            popup.style.top = (upward ? rect.top - popup.getBoundingClientRect().height - 4 : rect.bottom + 4) + 'px';
        }
        function choose(option) {
            select.value = option.value;
            close();
            select.dispatchEvent(new Event('input', { bubbles: true }));
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
        function render(query = '') {
            matches = Array.from(select.options).filter(option => !option.disabled && !option.hidden && option.textContent.toLocaleLowerCase().includes(query.toLocaleLowerCase()));
            popup.replaceChildren();
            active = -1;
            input.removeAttribute('aria-activedescendant');
            matches.forEach((option, index) => {
                const item = document.createElement('div');
                item.id = popup.id + '-' + index;
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', String(option.selected));
                item.textContent = option.textContent;
                item.addEventListener('pointerdown', event => event.preventDefault());
                item.addEventListener('click', () => choose(option));
                popup.appendChild(item);
            });
            if (!matches.length) {
                const empty = document.createElement('div');
                empty.className = 'tt-picker-empty';
                empty.setAttribute('role', 'status');
                empty.textContent = 'No matches. Try another search.';
                popup.appendChild(empty);
            }
            popup.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            position();
        }
        input.addEventListener('click', () => render());
        input.addEventListener('input', event => { event.stopPropagation(); render(input.value.trim()); });
        input.addEventListener('blur', close);
        input.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !popup.hidden) {
                event.preventDefault(); event.stopPropagation(); close(); return;
            }
            if (event.key === 'Tab') { close(); return; }
            if (event.key === 'Enter' && !popup.hidden) {
                event.preventDefault(); event.stopPropagation();
                if (active >= 0) choose(matches[active]);
                else if (matches.length === 1) choose(matches[0]);
                return;
            }
            if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            if (popup.hidden) render();
            if (!matches.length) return;
            active = event.key === 'Home' ? 0 : event.key === 'End' ? matches.length - 1
                : (active + (event.key === 'ArrowUp' ? -1 : 1) + matches.length) % matches.length;
            Array.from(popup.children).forEach((item, index) => item.setAttribute('aria-selected', String(index === active)));
            const item = popup.children[active];
            input.setAttribute('aria-activedescendant', item.id);
            item.scrollIntoView({ block: 'nearest' });
        });
        select.addEventListener('change', sync);
        select.form?.addEventListener('reset', () => setTimeout(sync, 0));
        new MutationObserver(() => {
            if (popup.hidden) sync();
            else render(input.value === select.selectedOptions[0]?.textContent ? '' : input.value);
        }).observe(select, { subtree: true, childList: true, characterData: true, attributes: true, attributeFilter: ['disabled', 'hidden', 'selected'] });
        window.addEventListener('resize', close);
        input.closest('.modal-body')?.addEventListener('scroll', close);
        if (window.jQuery) window.jQuery(input.closest('.modal')).on('hide.bs.modal', close);
        sync();
    });
})();
