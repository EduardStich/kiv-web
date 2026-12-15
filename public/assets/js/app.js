const navigationToggle = document.querySelector('#site-navigation-toggle');
const navigationMenu = document.querySelector('#site-navigation-menu');

if (navigationToggle && navigationMenu) {
    /** Zavře mobilní navigační nabídku. */
    const closeNavigation = () => {
        navigationToggle.setAttribute('aria-expanded', 'false');
        navigationMenu.classList.remove('show');
    };

    /** Přepíná stav rozbalení navigace po kliknutí na tlačítko. */
    navigationToggle.addEventListener('click', () => {
        const isExpanded = navigationToggle.getAttribute('aria-expanded') === 'true';
        navigationToggle.setAttribute('aria-expanded', String(!isExpanded));
        navigationMenu.classList.toggle('show', !isExpanded);
    });

    /** Zavře mobilní nabídku po přepnutí do desktopového rozložení. */
    window.matchMedia('(min-width: 768px)').addEventListener('change', event => {
        if (event.matches) {
            closeNavigation();
        }
    });
}

const productSearch = document.querySelector('#product-search');

if (productSearch) {
    const rows = [...document.querySelectorAll('[data-product-id]')];
    const status = document.querySelector('#search-status');
    let requestId = 0;

    /** Načte odpovídající produkty a aktualizuje viditelnost řádků. */
    productSearch.addEventListener('input', async () => {
        const currentRequest = ++requestId;
        const query = productSearch.value.trim();
        try {
            const response = await fetch(`/produkt/hledat?q=${encodeURIComponent(query)}`, {
                headers: { Accept: 'application/json' }
            });
            if (!response.ok) {
                throw new Error('Search failed');
            }
            const products = await response.json();
            if (currentRequest !== requestId) {
                return;
            }
            // Převede nalezená ID na řetězce pro porovnání s atributy řádků.
            const matchingIds = new Set(products.map(product => String(product.id)));
            let visible = 0;
            // Skryje neodpovídající řádky a spočítá zobrazené produkty.
            rows.forEach(row => {
                row.hidden = !matchingIds.has(row.dataset.productId);
                visible += Number(!row.hidden);
            });
            status.textContent = query ? `Nalezeno produktů: ${visible}` : '';
        } catch {
            status.textContent = 'Filtrování není dostupné.';
        }
    });
}