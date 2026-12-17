// Sales document lines: fill the unit price from the catalog price of the selected product.
(() => {
    const bind = (selectId, priceId) => {
        const productSelect = document.getElementById(selectId);
        const priceInput = document.getElementById(priceId);
        if (!productSelect || !priceInput) return;

        const syncPrice = () => {
            const option = productSelect.options[productSelect.selectedIndex];
            const price = option ? option.getAttribute('data-price') : '';
            if (price) priceInput.value = price;
        };

        productSelect.addEventListener('change', syncPrice);
        if (productSelect.value) syncPrice();
    };

    bind('quote-line-product', 'quote-line-price');
    bind('order-line-product', 'order-line-price');
})();
