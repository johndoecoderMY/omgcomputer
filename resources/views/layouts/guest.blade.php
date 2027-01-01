<!DOCTYPE html>
<html data-bs-theme="light" lang="{{ ['en' => 'en', 'ms' => 'ms', 'zh_CN' => 'zh-CN'][app()->getLocale()] ?? 'en' }}" dir="ltr">


@include('layouts.guest.head')

<body
    @auth
        data-notifications-user="{{ auth()->id() }}"
    @endauth
    data-pusher-key="{{ config('broadcasting.connections.pusher.key') }}"
    data-pusher-cluster="{{ config('broadcasting.connections.pusher.options.cluster') }}"
    data-broadcasting-auth-url="{{ url('/broadcasting/auth') }}"
    data-notification-read-prefix="{{ url('/notifications') }}">
    @include('layouts.guest.navbar')

    @unless (request()->getPathInfo() === '/' || request()->routeIs('website-previews.index'))
        <div class="container" style="padding-top: 5rem; padding-bottom: 1rem;">
            <a class="d-inline-flex align-items-center text-primary text-decoration-none mb-1" href="{{ url('/') }}">
                <span class="bi bi-arrow-left me-2" aria-hidden="true"></span>{{ __('Back to OMG Computer') }}
            </a>
        </div>
    @endunless

    <main class="main" id="top">
        @yield('content')

        @include('layouts.guest.footer')

        @stack('modal')


       

    </main>
    <!-- ===============================================--><!--    End of Main Content--><!-- ===============================================-->



    @include('layouts.guest.scripts')
    @stack('scripts')

</body>

</html>