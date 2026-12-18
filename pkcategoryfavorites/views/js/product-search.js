(() => {
    'use strict';

    const form = document.querySelector('[data-pkcf-product-form]');
    if (!form) {
        return;
    }

    form.querySelectorAll('[data-pkcf-product-picker]').forEach((picker) => {
        const query = picker.querySelector('[data-pkcf-query]');
        const product = picker.querySelector('input[type="hidden"]');
        const current = picker.querySelector('[data-pkcf-current]');
        const currentLabel = picker.querySelector('[data-pkcf-current-label]');
        const clear = picker.querySelector('[data-pkcf-clear]');
        const suggestions = picker.querySelector('[data-pkcf-suggestions]');
        const list = suggestions.querySelector('[role="listbox"]');
        const status = picker.querySelector('[data-pkcf-status]');
        let timer;
        let request;
        let active = -1;

        function closeSuggestions() {
            clearTimeout(timer);
            if (request) {
                request.abort();
                request = null;
            }
            suggestions.hidden = true;
            list.replaceChildren();
            query.setAttribute('aria-expanded', 'false');
            query.removeAttribute('aria-activedescendant');
            status.textContent = '';
            active = -1;
        }

        function selectProduct(option) {
            product.value = option.dataset.productId;
            currentLabel.textContent = option.textContent;
            current.hidden = false;
            query.value = '';
            closeSuggestions();
            query.focus();
        }

        async function search(term) {
            const pending = new AbortController();
            request = pending;
            status.textContent = form.dataset.searching;
            const data = new URLSearchParams({
                pkcf_search: '1',
                pkcf_category: form.elements.pkcf_category.value,
                pkcf_token: form.elements.pkcf_token.value,
                pkcf_query: term,
            });

            try {
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    body: data,
                    signal: pending.signal,
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) {
                    throw new Error('Search request failed');
                }

                const results = await response.json();
                if (request !== pending) {
                    return;
                }

                results.forEach((result, index) => {
                    const option = document.createElement('li');
                    option.id = `${list.id}-${index}`;
                    option.className = 'list-group-item list-group-item-action';
                    option.tabIndex = -1;
                    option.setAttribute('role', 'option');
                    option.setAttribute('aria-selected', 'false');
                    option.dataset.productId = result.id_product;
                    const name = result.name || `#${result.id_product}`;
                    option.textContent = result.reference ? `${name} · ${result.reference}` : name;
                    option.addEventListener('mousedown', (event) => event.preventDefault());
                    option.addEventListener('click', () => selectProduct(option));
                    list.appendChild(option);
                });

                suggestions.hidden = results.length === 0;
                query.setAttribute('aria-expanded', String(results.length > 0));
                status.textContent = results.length ? '' : form.dataset.noResults;
            } catch (error) {
                if (request === pending && error.name !== 'AbortError') {
                    status.textContent = form.dataset.searchError;
                }
            } finally {
                if (request === pending) {
                    request = null;
                }
            }
        }

        query.addEventListener('input', () => {
            closeSuggestions();
            const term = query.value.trim();
            if (term) {
                timer = setTimeout(() => search(term), 250);
            }
        });

        query.addEventListener('keydown', (event) => {
            const options = list.children;
            if (event.key === 'Escape') {
                closeSuggestions();
            } else if (event.key === 'Enter' && query.value.trim()) {
                event.preventDefault();
                if (active >= 0) {
                    selectProduct(options[active]);
                }
            } else if (options.length && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
                event.preventDefault();
                if (active >= 0) {
                    options[active].classList.remove('active');
                    options[active].setAttribute('aria-selected', 'false');
                }
                if (event.key === 'ArrowDown') {
                    active = (active + 1) % options.length;
                } else {
                    active = active <= 0 ? options.length - 1 : active - 1;
                }
                options[active].classList.add('active');
                options[active].setAttribute('aria-selected', 'true');
                query.setAttribute('aria-activedescendant', options[active].id);
            }
        });

        picker.addEventListener('focusout', (event) => {
            if (!picker.contains(event.relatedTarget)) {
                closeSuggestions();
            }
        });

        clear.addEventListener('click', () => {
            product.value = '';
            currentLabel.textContent = '';
            current.hidden = true;
            query.value = '';
            closeSuggestions();
            query.focus();
        });
    });
})();
