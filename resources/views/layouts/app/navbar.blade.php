<style>
    @media (min-width: 1200px) {
        html.navbar-vertical-collapsed .navbar-vertical.navbar-expand-xl + .content .navbar-top,
        html.navbar-vertical-collapsed .navbar-vertical.navbar-expand-xl.navbar-card + .content .navbar-top,
        html.navbar-vertical-collapsed .navbar-vertical.navbar-expand-xl.navbar-inverted + .content .navbar-top,
        html.navbar-vertical-collapsed .navbar-vertical.navbar-expand-xl.navbar-vibrant + .content .navbar-top {
            padding-left: 1rem;
        }
    }
</style>

<nav class="navbar navbar-light navbar-glass navbar-top navbar-expand">
    <button class="btn navbar-toggler-humburger-icon navbar-toggler me-1 me-sm-3" type="button"
        data-bs-toggle="collapse" data-bs-target="#navbarVerticalCollapse" aria-controls="navbarVerticalCollapse"
        aria-expanded="false" aria-label="Toggle Navigation"><span class="navbar-toggle-icon"><span
                class="toggle-line"></span></span></button>
    <a class="navbar-brand me-1 me-sm-3" href="{{ route('dashboard') }}">
        <div class="d-flex align-items-center">
            <img class="me-2 brand-logo brand-logo-light" src="{{ asset('assets/img/omg/logoex2.png') }}"
                alt="OMG Computer logo" width="80" />
            <img class="me-2 brand-logo brand-logo-dark" src="{{ asset('assets/img/omg/logoex2w.png') }}"
                alt="" aria-hidden="true" width="80" />
        </div>
    </a>
    <ul class="navbar-nav navbar-nav-icons ms-auto flex-row align-items-center">
        <li class="nav-item d-flex align-items-center px-2">
            <button class="nav-link border-0 bg-transparent px-0" type="button" aria-label="{{ __('Settings') }}"
                data-bs-toggle="modal" data-bs-target="#guestSettingsModal" data-navbar-settings-button>
                <span class="bi bi-gear" style="font-size: 20px;" aria-hidden="true"></span>
            </button>
        </li>

        @if (auth()->user()->hasRole('customer'))
            @php
                $cartSessionItems = collect(session('shop_cart', []));
                $cartItemCount = $cartSessionItems->sum();
                $cartPreviewIds = array_reverse(array_slice($cartSessionItems->keys()->all(), -3));
                $cartPreviewProducts = $cartPreviewIds === []
                    ? collect()
                    : \App\Models\InventoryPart::query()->whereIn('id', $cartPreviewIds)->get()->keyBy('id');
                $cartPreviewItems = collect($cartPreviewIds)->map(function ($productId) use ($cartPreviewProducts, $cartSessionItems) {
                    $product = $cartPreviewProducts->get($productId);
                    if (! $product) {
                        return null;
                    }
                    $quantity = (int) $cartSessionItems->get($productId, 0);
                    $unitPrice = (float) $product->selling_price;

                    return [
                        'id' => $product->id,
                        'name' => $product->name,
                        'quantity' => $quantity,
                        'unitPrice' => $unitPrice,
                        'lineTotal' => $unitPrice * $quantity,
                        'url' => route('shop.panel.products.show', $product),
                    ];
                })->filter()->values();
            @endphp
            @if (!config('services.shop.maintenance', false))
                <li class="nav-item dropdown d-none d-md-flex align-items-center px-2">
                    <a class="nav-link px-0 {{ $cartItemCount > 0 ? 'notification-indicator notification-indicator-primary notification-indicator-fill' : '' }}"
                        href="{{ route('shop.cart') }}" id="navbarDropdownCart" role="button"
                        data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                        aria-label="Shopping cart, {{ $cartItemCount }} {{ \Illuminate\Support\Str::plural('item', $cartItemCount) }}"
                        data-shop-cart-button data-hide-on-body-scroll="data-hide-on-body-scroll">
                        <span class="bi bi-cart3" style="font-size: 22px;" aria-hidden="true"></span>
                        <span class="notification-indicator-number bg-primary rounded-pill {{ $cartItemCount > 0 ? '' : 'd-none' }}"
                            style="width: auto; min-width: 1rem; padding: 0 .15rem;" aria-live="polite" data-cart-count>
                            {{ $cartItemCount > 99 ? '99+' : $cartItemCount }}
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-caret dropdown-menu-end dropdown-menu-card dropdown-menu-notification dropdown-caret-bg"
                        aria-labelledby="navbarDropdownCart">
                        <div class="card card-notification shadow-none">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h2 class="card-header-title h6 mb-0">Shopping cart</h2>
                                <span class="small text-body-secondary" data-cart-item-summary>
                                    {{ $cartItemCount }} {{ \Illuminate\Support\Str::plural('item', $cartItemCount) }}
                                </span>
                            </div>
                            <div class="scrollbar-overlay notification-list" style="max-height: 19rem;">
                                <div class="list-group list-group-flush fw-normal" data-cart-preview-list>
                                    @include('layouts.app._cart-preview-items')
                                </div>
                            </div>
                            <div class="card-footer text-center">
                                <a class="card-link d-block" href="{{ route('shop.cart') }}">View full cart</a>
                            </div>
                        </div>
                    </div>
                </li>
                <li class="nav-item d-md-none d-flex align-items-center px-2">
                    <button class="nav-link position-relative px-0 {{ $cartItemCount > 0 ? 'notification-indicator notification-indicator-primary notification-indicator-fill' : '' }}"
                        type="button" id="navbarMobileCartButton" data-bs-toggle="modal"
                        data-bs-target="#navbarMobileCartModal"
                        aria-label="Shopping cart, {{ $cartItemCount }} {{ \Illuminate\Support\Str::plural('item', $cartItemCount) }}"
                        data-shop-cart-button>
                        <span class="bi bi-cart3" style="font-size: 22px;" aria-hidden="true"></span>
                        <span class="notification-indicator-number bg-primary rounded-pill {{ $cartItemCount > 0 ? '' : 'd-none' }}"
                            style="width: auto; min-width: 1rem; padding: 0 .15rem;" aria-live="polite" data-cart-count>
                            {{ $cartItemCount > 99 ? '99+' : $cartItemCount }}
                        </span>
                    </button>
                </li>
            @endif
        @endif

        @include('notifications._panel-button')

        <li class="nav-item dropdown d-none d-md-block">
            <a class="nav-link pe-0 ps-2" href="{{ route('profile.edit') }}" id="navbarDropdownUser" role="button"
                data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
                aria-label="Open account menu for {{ auth()->user()->name }}">
                <div class="avatar avatar-xl">
                    @if (auth()->user()?->profile_photo_url)
                        <img class="rounded-circle" src="{{ auth()->user()->profile_photo_url }}" alt="{{ auth()->user()->name }} profile photo">
                    @else
                        <div class="avatar-name rounded-circle bg-primary-subtle text-primary">
                            <span>{{ str(auth()->user()?->name ?? 'U')->substr(0, 1)->upper() }}</span>
                        </div>
                    @endif
                </div>
            </a>
            <div class="dropdown-menu dropdown-caret dropdown-menu-end py-0"
                aria-labelledby="navbarDropdownUser">
                @include('layouts.app._account-menu')
            </div>
        </li>
        <li class="nav-item d-md-none">
            <button class="nav-link pe-0 ps-2" type="button" id="navbarMobileAccountButton"
                data-bs-toggle="modal" data-bs-target="#navbarMobileAccountModal"
                aria-label="Open account menu for {{ auth()->user()->name }}">
                <div class="avatar avatar-xl">
                    @if (auth()->user()?->profile_photo_url)
                        <img class="rounded-circle" src="{{ auth()->user()->profile_photo_url }}" alt="{{ auth()->user()->name }} profile photo">
                    @else
                        <div class="avatar-name rounded-circle bg-primary-subtle text-primary">
                            <span>{{ str(auth()->user()?->name ?? 'U')->substr(0, 1)->upper() }}</span>
                        </div>
                    @endif
                </div>
            </button>
        </li>
    </ul>
</nav>

@if (auth()->user()->hasRole('customer') && !config('services.shop.maintenance', false))
    <div class="modal fade cart-preview-modal" id="navbarMobileCartModal" tabindex="-1"
        aria-labelledby="navbarMobileCartModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header d-flex align-items-center gap-3">
                    <span class="d-grid flex-shrink-0 rounded-circle bg-primary-subtle text-primary" style="width: 2.5rem; height: 2.5rem; place-items: center;">
                        <span class="bi bi-cart3 fs-5" aria-hidden="true"></span>
                    </span>
                    <div class="flex-grow-1">
                        <h2 class="modal-title fs-5 mb-0" id="navbarMobileCartModalLabel">Shopping cart</h2>
                        <span class="small text-body-secondary" data-cart-item-summary>
                            {{ $cartItemCount }} {{ \Illuminate\Support\Str::plural('item', $cartItemCount) }}
                        </span>
                    </div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="list-group" data-cart-preview-list>
                        @include('layouts.app._cart-preview-items')
                    </div>
                </div>
                <div class="modal-footer">
                    <a class="btn btn-primary" href="{{ route('shop.cart') }}">View full cart</a>
                </div>
            </div>
        </div>
    </div>
    @include('layouts._cart-preview-modal-styles')
@endif

<div class="modal fade account-menu-modal" id="navbarMobileAccountModal" tabindex="-1"
    aria-labelledby="navbarMobileAccountModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-sm">
        <div class="modal-content">
            <div class="modal-header d-flex align-items-center gap-3">
                <span class="d-grid flex-shrink-0 rounded-circle bg-primary-subtle text-primary" style="width: 2.5rem; height: 2.5rem; place-items: center;">
                    <span class="bi bi-person-circle fs-5" aria-hidden="true"></span>
                </span>
                <h2 class="modal-title fs-5 mb-0" id="navbarMobileAccountModalLabel">Account</h2>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @include('layouts.app._account-menu')
            </div>
        </div>
    </div>
</div>

@include('layouts._account-menu-modal-styles')
@include('layouts.guest.settings-modal')
@include('notifications._modal')