const productSearch = document.querySelector('#product-search');

if (productSearch) {
    const rows = [...document.querySelectorAll('[data-product-id]')];
    const status = document.querySelector('#search-status');
    let requestId = 0;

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
            const matchingIds = new Set(products.map(product => String(product.id)));
            let visible = 0;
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