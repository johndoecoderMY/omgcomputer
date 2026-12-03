<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top guest-navbar  ">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="{{ url('/') }}">
            <picture>
                <source type="image/webp" srcset="{{ asset('assets/img/omg/logoex2w-120.webp') }} 1x, {{ asset('assets/img/omg/logoex2w-240.webp') }} 2x">
                <img src="{{ asset('assets/img/omg/logoex2w.png') }}" alt="OMG Computer" width="91" height="48" class="me-2">
            </picture>
        </a>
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
                <li class="nav-item"><a class="nav-link px-lg-2 text-center text-lg-start" href="{{ route('about') }}">{{ __('About us') }}</a></li>
                <li class="nav-item"><a class="nav-link px-lg-2 text-center text-lg-start" href="{{ url('/') }}#services">{{ __('Services') }}</a></li>
                <li class="nav-item"><a class="nav-link px-lg-2 text-center text-lg-start" href="{{ url('/') }}#website-pricing">{{ __('Website') }}</a></li>
                <li class="nav-item"><a class="nav-link px-lg-2 text-center text-lg-start" href="{{ url('/') }}#faq">{{ __('Q&A') }}</a></li>
                <li class="nav-item"><a class="nav-link px-lg-2 text-center text-lg-start" href="{{ url('/') }}#contact">{{ __('Contact Us') }}</a></li>
                <li class="nav-item my-2 my-lg-0 ms-lg-4"><a class="btn btn-primary btn-sm rounded-pill px-3 py-1" href="{{ route('bookings.create') }}">{{ __('Book a service') }}</a></li>
                <li class="nav-item my-2 my-lg-0 ms-lg-2">
                    <button class="nav-link border-0 bg-transparent" type="button" data-bs-toggle="modal" data-bs-target="#guestSettingsModal" aria-label="{{ __('Settings') }}">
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
                    <li class="nav-item dropdown my-2 my-lg-0 ms-lg-2">
                        <button class="nav-link dropdown-toggle border-0 bg-transparent" id="guest-account-menu" type="button"
                            data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="bi bi-person-circle me-1" aria-hidden="true"></span>{{ auth()->user()->name }}
                        </button>
                        <div class="dropdown-menu dropdown-menu-end py-0 guest-account-menu" aria-labelledby="guest-account-menu">
                            <div class="rounded-2 py-2">
                                <div class="px-3 py-2">
                                    <div class="fw-semibold text-body">{{ auth()->user()->name }}</div>
                                    <div class="small text-body-secondary text-break">{{ auth()->user()->email }}</div>
                                </div>
                                @include('notifications._navbar')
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
                        </div>
                    </li>
                @else
                    <li class="nav-item my-2 mx-lg-0 ms-lg-2"><a class="btn btn-outline-light btn-sm rounded-pill px-3 py-1" href="{{ route('login') }}">{{ __('Sign in') }}</a></li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

@auth
    @include('notifications._modal')
@endauth

<div class="modal fade guest-settings-modal" id="guestSettingsModal" tabindex="-1" aria-labelledby="guestSettingsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-3">
                    <span class="guest-settings-modal-icon"><span class="bi bi-gear-fill" aria-hidden="true"></span></span>
                    <div>
                        <h2 class="modal-title fs-5 mb-0" id="guestSettingsModalLabel">{{ __('Settings') }}</h2>
                        <p class="small text-body-secondary mb-0">{{ __('Language') }} · {{ __('Appearance') }}</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                @include('layouts.guest.settings-content')
            </div>
        </div>
    </div>
</div>
