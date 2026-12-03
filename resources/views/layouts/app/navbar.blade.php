<style>
    .navbar-top {
        z-index: 1030;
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
        <li class="nav-item ps-2 pe-0 px-2">
            <div class="dropdown theme-control-dropdown"><a
                    class="nav-link d-flex align-items-center dropdown-toggle fs-9 pe-1 py-0"
                    href="navbar-vertical.html#" role="button" id="themeSwitchDropdown" data-bs-toggle="dropdown"
                    aria-haspopup="true" aria-expanded="false"><span class="bi bi-sun fs-7"
                        data-theme-dropdown-toggle-icon="light"></span><span
                        class="bi bi-moon fs-7 d-none"
                        data-theme-dropdown-toggle-icon="dark"></span><span class="bi bi-circle-half fs-7 d-none"
                        data-theme-dropdown-toggle-icon="auto"></span></a>
                <div class="dropdown-menu dropdown-menu-end dropdown-caret border py-0 mt-3"
                    aria-labelledby="themeSwitchDropdown">
                    <div class="bg-white dark__bg-1000 rounded-2 py-2"><button
                            class="dropdown-item d-flex align-items-center gap-2" type="button" value="light"
                            data-theme-control="theme"><span class="bi bi-sun"></span>Light<span
                                class="bi bi-check dropdown-check-icon ms-auto text-600"></span></button>
                        <button class="dropdown-item d-flex align-items-center gap-2" type="button" value="dark"
                            data-theme-control="theme"><span class="bi bi-moon"></span>Dark<span
                                class="bi bi-check dropdown-check-icon ms-auto text-600"></span></button>
                        <button class="dropdown-item d-flex align-items-center gap-2" type="button" value="auto"
                            data-theme-control="theme"><span class="bi bi-circle-half"></span>Auto<span
                                class="bi bi-check dropdown-check-icon ms-auto text-600"></span></button>
                    </div>
                </div>
            </div>
        </li>

        @if (auth()->user()->hasRole('customer'))
            @php
                $cartItemCount = collect(session('shop_cart', []))->sum();
            @endphp
            @if (!config('services.shop.maintenance', false) && request()->routeIs('shop.panel', 'shop.panel.*'))
                <li class="nav-item dropdown d-flex align-items-center px-2">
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
                                </div>
                            </div>
                            <div class="card-footer text-center">
                                <a class="card-link d-block" href="{{ route('shop.cart') }}">View full cart</a>
                            </div>
                        </div>
                    </div>
                </li>
            @endif
        @endif

        <li class="nav-item dropdown">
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
                <div class="bg-white dark__bg-1000 rounded-2 py-2">
                    <div class="px-3 py-2">
                        <div class="fw-semibold text-body">{{ auth()->user()->name }}</div>
                        <div class="small text-body-secondary text-break">{{ auth()->user()->email }}</div>
                    </div>
                    @include('notifications._navbar')
                    <div class="dropdown-divider"></div>
                    @if (auth()->user()->hasRole('customer'))
                        <a class="dropdown-item" href="{{ route('shop.tracking') }}">
                            <span class="bi bi-geo-alt me-2 text-body-secondary" aria-hidden="true"></span>Track parcel
                        </a>
                        <a class="dropdown-item" href="{{ route('shop.my-orders.index') }}">
                            <span class="bi bi-receipt me-2 text-body-secondary" aria-hidden="true"></span>My orders
                        </a>
                        @if (!config('services.shop.maintenance', false))
                            <a class="dropdown-item" href="{{ route('shop.cart') }}" aria-label="Shopping cart, {{ $cartItemCount }} {{ \Illuminate\Support\Str::plural('item', $cartItemCount) }}">
                                <span class="bi bi-cart3 me-2 text-body-secondary" aria-hidden="true"></span>Cart
                                <span class="notification-indicator-number {{ $cartItemCount > 0 ? '' : 'd-none' }}" style="position: static; width: auto; height: auto; min-width: 1.5rem; padding: 0.15rem 0.45rem; color: var(--falcon-white); background: var(--falcon-primary); border-radius: 1rem; top: auto; right: auto;" data-cart-count>{{ $cartItemCount > 99 ? '99+' : $cartItemCount }}</span>
                            </a>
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
                        @if (auth()->user()->hasAnyRole(['admin', 'member']))
                            <button class="dropdown-item" type="button" data-staff-pwa-install>
                                <span class="bi bi-download me-2 text-body-secondary" aria-hidden="true"></span>Install staff app
                            </button>
                        @endif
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
    </ul>
</nav>

@include('notifications._modal')