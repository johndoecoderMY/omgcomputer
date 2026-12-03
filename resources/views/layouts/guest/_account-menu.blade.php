<div class="account-menu-content rounded-2 py-2">
    <div class="px-3 py-2">
        <div class="fw-bold text-body">{{ auth()->user()->name }}</div>
        <div class="small text-body-secondary text-break">{{ auth()->user()->email }}</div>
    </div>
    @include('notifications._navbar', [
        'notificationButtonId' => $notificationButtonId ?? 'navbarDropdownNotification',
        'notificationCountId' => $notificationCountId ?? 'unread-notifications-count',
    ])
    <div class="dropdown-divider"></div>
    <a class="dropdown-item" href="{{ route('dashboard') }}">
        <span class="bi bi-grid me-2 text-body-secondary" aria-hidden="true"></span>Go to panel
    </a>
    @if (auth()->user()->hasRole('customer'))
        <a class="dropdown-item" href="{{ route('shop.tracking') }}">
            <span class="bi bi-geo-alt me-2 text-body-secondary" aria-hidden="true"></span>Track parcel
        </a>
        <a class="dropdown-item" href="{{ route('shop.my-orders.index') }}">
            <span class="bi bi-receipt me-2 text-body-secondary" aria-hidden="true"></span>My orders
        </a>
        @if (!config('services.shop.maintenance', false))
            <div class="px-3 py-2" data-cart-preview>
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-semibold">Cart</span>
                    <span class="badge rounded-pill text-bg-primary {{ $cartItemCount > 0 ? '' : 'd-none' }}" data-cart-count>{{ $cartItemCount > 99 ? '99+' : $cartItemCount }}</span>
                </div>
                <div class="small text-body-secondary mb-2" data-cart-item-summary>
                    {{ $cartItemCount }} {{ \Illuminate\Support\Str::plural('item', $cartItemCount) }}
                </div>
                <div class="mb-2" data-cart-preview-list>
                    @forelse ($cartPreviewItems as $item)
                        <a class="d-flex align-items-center gap-2 py-2 text-decoration-none border-top" href="{{ route('shop.cart') }}" data-cart-preview-item="{{ $item['id'] }}">
                            <span class="bi bi-box-seam text-primary" aria-hidden="true"></span>
                            <span class="flex-grow-1 text-truncate">
                                <span class="d-block fw-semibold text-body text-truncate">{{ $item['name'] }}</span>
                                <span class="small text-body-secondary">{{ $item['quantity'] }} × RM {{ number_format($item['unitPrice'], 2) }}</span>
                            </span>
                            <span class="small fw-semibold text-body text-nowrap">RM {{ number_format($item['lineTotal'], 2) }}</span>
                        </a>
                    @empty
                        <p class="small text-body-secondary text-center py-2 mb-0" data-cart-preview-empty>Your cart is empty.</p>
                    @endforelse
                </div>
                <a class="btn btn-primary btn-sm w-100" href="{{ route('shop.cart') }}">View full cart</a>
            </div>
        @endif
        <div class="dropdown-divider"></div>
    @else
        <a class="dropdown-item" href="{{ route('email.inbox') }}">
            <span class="bi bi-envelope me-2 text-body-secondary" aria-hidden="true"></span>Email inbox
        </a>
        @if (auth()->user()->hasRole('admin') || auth()->user()->can('projects.calendar.manage'))
            <a class="dropdown-item" href="{{ route('calendar') }}">
                <span class="bi bi-calendar3 me-2 text-body-secondary" aria-hidden="true"></span>Calendar
            </a>
        @endif
        <a class="dropdown-item" href="{{ route('tasks.index') }}">
            <span class="bi bi-list-task me-2 text-body-secondary" aria-hidden="true"></span>Tasks
        </a>
        <div class="dropdown-divider"></div>
    @endif
    <a class="dropdown-item" href="{{ route('profile.edit') }}">
        <span class="bi bi-person me-2 text-body-secondary" aria-hidden="true"></span>Profile and account
    </a>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="dropdown-item" type="submit">
            <span class="bi bi-box-arrow-right me-2" aria-hidden="true"></span>Log out
        </button>
    </form>
</div>
