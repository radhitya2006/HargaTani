// Keep the native select as the form value and fallback when JavaScript is unavailable.
function initializeMarketSelects() {
    for (const root of document.querySelectorAll('[data-market-select]:not([data-ready])')) {
        const select = root.querySelector('select');
        const enhanced = root.querySelector('.market-select-enhanced');
        const input = root.querySelector('input');
        const popup = root.querySelector('.market-select-popup');
        const list = root.querySelector('[role="listbox"]');
        const options = [...list.children];
        const empty = root.querySelector('.market-select-empty');
        const searchable = root.hasAttribute('data-searchable');
        let active = null;

        function highlight(option) {
            active?.removeAttribute('data-active');
            active = option;
            if (active) {
                active.dataset.active = '';
                input.setAttribute('aria-activedescendant', active.id);
                active.scrollIntoView({ block: 'nearest' });
            } else input.removeAttribute('aria-activedescendant');
        }
        function close() {
            popup.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.value = select.selectedOptions[0].text;
            highlight(null);
        }
        function filter(query = '') {
            for (const option of options) option.hidden = !option.textContent.toLocaleLowerCase('id').includes(query.trim().toLocaleLowerCase('id'));
            empty.hidden = options.some(option => !option.hidden);
            highlight(options.find(option => !option.hidden && option.dataset.value === select.value) ?? options.find(option => !option.hidden));
        }
        function open() {
            popup.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            if (searchable) input.value = '';
            filter();
        }
        function choose(option) {
            if (!option) return;
            select.value = option.dataset.value;
            const image = root.querySelector('.market-select-current-image');
            if (image) image.src = option.querySelector('img').src;
            for (const item of options) item.setAttribute('aria-selected', String(item === option));
            select.dispatchEvent(new Event('change', { bubbles: true }));
            close();
        }
        input.addEventListener('click', () => popup.hidden ? open() : !searchable && close());
        input.addEventListener('input', () => {
            popup.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            filter(input.value);
        });
        input.addEventListener('keydown', event => {
            if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
                if (popup.hidden && ['Home', 'End'].includes(event.key)) return;
                event.preventDefault();
                if (popup.hidden) { open(); return; }
                const visible = options.filter(option => !option.hidden);
                const position = visible.indexOf(active);
                const index = event.key === 'Home' ? 0 : event.key === 'End' ? visible.length - 1
                    : Math.max(0, Math.min(visible.length - 1, position + (event.key === 'ArrowDown' ? 1 : -1)));
                highlight(visible[index]);
            } else if (event.key === ' ' && !searchable) {
                event.preventDefault();
                if (popup.hidden) open(); else choose(active);
            } else if (event.key === 'Enter') {
                event.preventDefault();
                if (popup.hidden) open(); else choose(active);
            } else if (event.key === 'Escape' && !popup.hidden) {
                event.preventDefault();
                close();
            } else if (event.key === 'Tab') close();
        });
        list.addEventListener('pointerdown', event => event.preventDefault());
        list.addEventListener('click', event => choose(event.target.closest('[role="option"]')));
        root.addEventListener('focusout', event => { if (!root.contains(event.relatedTarget)) close(); });
        select.hidden = true;
        enhanced.hidden = false;
        root.querySelector('label').htmlFor = input.id;
        root.dataset.ready = '';
        close();
    }
}

initializeMarketSelects();
document.addEventListener('livewire:navigated', initializeMarketSelects);
