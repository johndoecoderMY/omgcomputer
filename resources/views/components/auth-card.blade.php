@props(['title', 'description' => null, 'compact' => false])

<style>
    .auth-card-bubbles .bg-auth-circle-shape {
        filter: hue-rotate(158deg) saturate(.85);
        opacity: .68;
    }

    .auth-card-bubbles .bg-auth-circle-shape-2 {
        filter: hue-rotate(175deg) saturate(.8);
        opacity: .55;
    }
</style>

<div class="row min-vh-100 flex-center g-0 auth-card-bubbles">
    <div class="col-lg-8 col-xxl-5 py-3 position-relative">
        <img class="bg-auth-circle-shape" src="{{ asset('assets/img/icons/spot-illustrations/bg-shape.png') }}"
            alt="" width="250">
        <img class="bg-auth-circle-shape-2" src="{{ asset('assets/img/icons/spot-illustrations/shape-1.png') }}"
            alt="" >

        <div class="card overflow-hidden z-1">
            <div class="card-body p-0">
                <div class="row g-0 h-100">
                    <div class="col-md-5 text-center bg-card-gradient {{ $compact ? 'order-2 order-md-1' : '' }}">
                        <div class="position-relative p-4 {{ $compact ? 'pt-md-4 pb-md-5' : 'pt-md-5 pb-md-7' }}" data-bs-theme="light">
                            <div class="bg-holder bg-auth-card-shape"
                                style="background-image: url('{{ asset('assets/img/icons/spot-illustrations/half-circle.png') }}');">
                            </div>
                            <div class="z-1 position-relative">
                                <a class="link-light mb-4 d-inline-block" href="{{ url('/') }}"
                                    aria-label="{{ __('OMG Computer home') }}">
                                    <img src="{{ asset('assets/img/omg/logoex2w.png') }}" alt="OMG Computer" width="145">
                                </a>
                                <p class="text-uppercase small fw-bold text-white opacity-75 mb-2">
                                    {{ __('Computer care made simple') }}
                                </p>
                                <h2 class="h4 text-white mb-3">{{ __('Here for your next fix.') }}</h2>
                                <p class="text-white opacity-75 mb-0">
                                    {{ __('Keep your repairs, bookings, and project updates in one place.') }}
                                </p>
                            </div>
                        </div>

                        <div class="{{ $compact ? 'd-none d-md-block mt-2 mb-3 mt-md-3 mb-md-3' : 'mt-3 mb-4 mt-md-4 mb-md-5' }} px-4" data-bs-theme="light">
                            @if (Route::is('login'))
                                <p class="text-white mb-0">
                                    {{ __('New to OMG Computer?') }}<br>
                                    <a class="btn btn-outline-light mt-2 px-4" href="{{ route('register') }}">
                                        {{ __('Create an account') }}
                                    </a>
                                </p>
                            @elseif (Route::is('register'))
                                <p class="text-white mb-0">
                                    {{ __('Already have an account?') }}<br>
                                    <a class="btn btn-outline-light mt-2 px-4" href="{{ route('login') }}">{{ __('Sign in') }}</a>
                                </p>
                            @else
                                <p class="text-white mb-0">
                                    <a class="text-decoration-underline link-light" href="{{ route('login') }}">
                                        {{ __('Back to sign in') }}
                                    </a>
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-7 d-flex flex-center {{ $compact ? 'order-1 order-md-2' : '' }}">
                        <div class="p-4 {{ $compact ? 'p-md-4' : 'p-md-5' }} flex-grow-1">
                            <h1 class="h3 mb-2">{{ $title }}</h1>
                            @if ($description)
                                <p class="text-body-secondary {{ $compact ? 'mb-3' : 'mb-4' }}">{{ $description }}</p>
                            @endif

                            @if ($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    <ul class="mb-0 ps-3">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            {{ $slot }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
