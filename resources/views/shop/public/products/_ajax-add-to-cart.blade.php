@push('scripts')
<script>
    document.addEventListener('submit', async function (event) {
        const form = event.target.closest('.js-add-to-cart');
        if (!form) return;

        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        const label = button.querySelector('span');
        button.disabled = true;
        label.textContent = 'Adding...';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(form)
            });
            const data = await response.json();

            if (!response.ok) {
                const firstError = data.errors ? Object.values(data.errors)[0][0] : (data.message || 'Unable to add this product.');
                throw new Error(firstError);
            }

            const hasItems = data.cartCount > 0;
            document.querySelectorAll('[data-cart-count]').forEach(function (counter) {
                counter.textContent = data.cartCount > 99 ? '99+' : data.cartCount;
                counter.classList.toggle('d-none', !hasItems);
            });

            document.querySelectorAll('[data-shop-cart-button]').forEach(function (cartToggle) {
                cartToggle.setAttribute('aria-label', `Shopping cart, ${data.cartCount} ${data.cartCount === 1 ? 'item' : 'items'}`);
                cartToggle.classList.toggle('notification-indicator', hasItems);
                cartToggle.classList.toggle('notification-indicator-primary', hasItems);
                cartToggle.classList.toggle('notification-indicator-fill', hasItems);
            });

            document.querySelectorAll('[data-cart-item-summary]').forEach(function (cartSummary) {
                cartSummary.textContent = `${data.cartCount} ${data.cartCount === 1 ? 'item' : 'items'}`;
            });

            const cartPreviewLists = document.querySelectorAll('[data-cart-preview-list]');
            if (cartPreviewLists.length && Array.isArray(data.cartPreview)) {
                const previewItems = document.createDocumentFragment();
                if (data.cartPreview.length === 0) {
                    const emptyMessage = document.createElement('p');
                    emptyMessage.className = 'small text-body-secondary text-center py-4 mb-0';
                    emptyMessage.dataset.cartPreviewEmpty = '';
                    emptyMessage.textContent = 'Your cart is empty.';
                    previewItems.append(emptyMessage);
                } else {
                    data.cartPreview.forEach(function (item) {
                        const link = document.createElement('a');
                        link.className = 'list-group-item list-group-item-action d-flex align-items-center gap-2 py-2';
                        link.href = item.url;
                        link.dataset.cartPreviewItem = item.id;

                        const icon = document.createElement('span');
                        icon.className = 'text-primary';
                        icon.setAttribute('aria-hidden', 'true');
                        icon.innerHTML = '<i class="bi bi-box-seam"></i>';

                        const details = document.createElement('span');
                        details.className = 'flex-grow-1 text-truncate';
                        const name = document.createElement('span');
                        name.className = 'd-block fw-semibold text-truncate';
                        name.textContent = item.name;
                        const quantity = document.createElement('span');
                        quantity.className = 'small text-body-secondary';
                        quantity.textContent = `${item.quantity} × RM ${Number(item.unitPrice).toFixed(2)}`;
                        details.append(name, quantity);

                        const total = document.createElement('span');
                        total.className = 'small fw-semibold text-nowrap';
                        total.textContent = `RM ${Number(item.lineTotal).toFixed(2)}`;
                        link.append(icon, details, total);
                        previewItems.append(link);
                    });
                }

                cartPreviewLists.forEach(function (cartPreviewList) {
                    cartPreviewList.replaceChildren(previewItems.cloneNode(true));
                });
            }

            label.textContent = 'Added!';
            window.setTimeout(function () { label.textContent = 'Add to cart'; }, 1500);
        } catch (error) {
            label.textContent = error.message || 'Try again';
            window.setTimeout(function () { label.textContent = 'Add to cart'; }, 2500);
        } finally {
            button.disabled = false;
        }
    });
</script>
@endpush
