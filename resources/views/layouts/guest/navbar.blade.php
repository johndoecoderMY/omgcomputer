<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top guest-navbar  ">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="{{ url('/') }}">
            <picture>
                <source type="image/webp" srcset="{{ asset('assets/img/omg/logoex2w-120.webp') }} 1x, {{ asset('assets/img/omg/logoex2w-240.webp') }} 2x">
                <img src="{{ asset('assets/img/omg/logoex2w.png') }}" alt="OMG Computer" width="91" height="48" class="me-2">
            </picture>
        </a>
        <a class="btn btn-primary btn-sm rounded-pill px-3 py-1 ms-auto me-2 d-lg-none" href="{{ route('bookings.create') }}">{{ __('Book a service') }}</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#guestNavbar" aria-controls="guestNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="guestNavbar">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item my-2 my-lg-0 ms-lg-2">
                    <a class="btn btn-outline-light btn-sm rounded-pill px-3 py-1" href="{{ auth()->check() && auth()->user()->hasRole('customer') ? route('shop.panel') : route('shop.public') }}">
                        <span class="bi bi-shop me-1" aria-hidden="true"></span>{{ __('Shop') }}
                    </a>
                </li>
                <li class="nav-item"><a class="nav-link px-lg-2 text-center text-lg-start" href="{{ url('/') }}#services">{{ __('Services') }}</a></li>
                <li class="nav-item"><a class="nav-link px-lg-2 text-center text-lg-start" href="{{ url('/') }}#website-pricing">{{ __('Website') }}</a></li>
                <li class="nav-item"><a class="nav-link px-lg-2 text-center text-lg-start" href="{{ url('/') }}#faq">{{ __('Q&A') }}</a></li>
                <li class="nav-item"><a class="nav-link px-lg-2 text-center text-lg-start" href="{{ url('/') }}#contact">{{ __('Contact Us') }}</a></li>
                <li class="nav-item my-2 my-lg-0 ms-lg-4 d-none d-lg-flex"><a class="btn btn-primary btn-sm rounded-pill px-3 py-1" href="{{ route('bookings.create') }}">{{ __('Book a service') }}</a></li>
                <li class="nav-item my-2 my-lg-0 ms-lg-2">
                    <button class="nav-link border-0 bg-transparent" id="guest-settings-menu" type="button"
                        data-bs-toggle="modal" data-bs-target="#guestSettingsModal" aria-label="{{ __('Settings') }}">
                        <span class="bi bi-gear" aria-hidden="true"></span>
                        <span class="ms-1">{{ __('Settings') }}</span>
                    </button>
                </li>
                @auth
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
                                ];
                            })->filter()->values();
                        @endphp
                    @endif
                    <li class="nav-item dropdown my-2 my-lg-0 ms-lg-2 d-none d-lg-block">
                        <button class="nav-link dropdown-toggle border-0 bg-transparent" id="guest-account-menu" type="button"
                            data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="bi bi-person-circle me-1" aria-hidden="true"></span>{{ auth()->user()->name }}
                        </button>
                        <div class="dropdown-menu dropdown-menu-end py-0 guest-account-menu" aria-labelledby="guest-account-menu">
                            @include('layouts.guest._account-menu')
                        </div>
                    </li>
                    <li class="nav-item my-2 my-lg-0 ms-lg-2 d-lg-none">
                        <button class="nav-link border-0 bg-transparent" id="guest-mobile-account-menu" type="button"
                            data-bs-toggle="modal" data-bs-target="#guestMobileAccountModal"
                            aria-label="Open account menu for {{ auth()->user()->name }}">
                            <span class="bi bi-person-circle me-1" aria-hidden="true"></span>
                            <span class="guest-mobile-account-name">{{ auth()->user()->name }}</span>
                        </button>
                    </li>
                @else
                    <li class="nav-item my-2 mx-lg-0 ms-lg-2"><a class="btn btn-outline-light btn-sm rounded-pill px-3 py-1" href="{{ route('login') }}">{{ __('Sign in') }}</a></li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

@auth
    <div class="modal fade account-menu-modal" id="guestMobileAccountModal" tabindex="-1"
        aria-labelledby="guestMobileAccountModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-sm">
            <div class="modal-content">
                <div class="modal-header d-flex align-items-center gap-3">
                    <span class="d-grid flex-shrink-0 rounded-circle bg-primary-subtle text-primary" style="width: 2.5rem; height: 2.5rem; place-items: center;">
                        <span class="bi bi-person-circle fs-5" aria-hidden="true"></span>
                    </span>
                    <h2 class="modal-title fs-5 mb-0" id="guestMobileAccountModalLabel">Account</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @include('layouts.guest._account-menu', [
                        'notificationButtonId' => 'navbarDropdownNotificationMobile',
                        'notificationCountId' => 'unread-notifications-count-mobile',
                    ])
                </div>
            </div>
        </div>
    </div>
    @include('layouts._account-menu-modal-styles')
    @include('notifications._modal')
@endauth

@include('layouts.guest.settings-modal')
