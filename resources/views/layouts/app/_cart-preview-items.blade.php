@forelse ($cartPreviewItems as $item)
    <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-2"
        href="{{ $item['url'] }}" data-cart-preview-item="{{ $item['id'] }}">
        <span class="text-primary" aria-hidden="true"><i class="bi bi-box-seam"></i></span>
        <span class="flex-grow-1 text-truncate">
            <span class="d-block fw-semibold text-truncate">{{ $item['name'] }}</span>
            <span class="small text-body-secondary">{{ $item['quantity'] }} × RM {{ number_format($item['unitPrice'], 2) }}</span>
        </span>
        <span class="small fw-semibold text-nowrap">RM {{ number_format($item['lineTotal'], 2) }}</span>
    </a>
@empty
    <p class="small text-body-secondary text-center py-4 mb-0" data-cart-preview-empty>Your cart is empty.</p>
@endforelse
