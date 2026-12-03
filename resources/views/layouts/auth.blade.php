<!DOCTYPE html>
<html data-bs-theme="light" lang="{{ app()->getLocale() === 'zh_CN' ? 'zh-CN' : app()->getLocale() }}" dir="ltr">


@include('layouts.guest.head')

<body>
    <main class="main" id="top">
        <div class="container-fluid pt-3">
            <div class="d-flex justify-content-end">
                <button class="btn btn-outline-secondary btn-sm" type="button" aria-label="{{ __('Settings') }}"
                    data-bs-toggle="modal" data-bs-target="#guestSettingsModal" data-auth-settings-button>
                    <span class="bi bi-gear" aria-hidden="true"></span>
                </button>
            </div>
        </div>

        <div class="container-fluid">
            @yield('content')

        </div>
        @include('layouts.guest.settings-modal')
        @stack('modal')




    </main>
    <!-- ===============================================--><!--    End of Main Content--><!-- ===============================================-->



    @include('layouts.guest.scripts')
    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            const input = document.getElementById(button.getAttribute('aria-controls'));
            const icon = button.querySelector('[data-password-toggle-icon]');

            if (!input || !icon) {
                return;
            }

            button.addEventListener('click', () => {
                const isVisible = input.type === 'password';

                input.type = isVisible ? 'text' : 'password';
                button.setAttribute('aria-label', isVisible ? button.dataset.hideLabel : button.dataset.showLabel);
                button.setAttribute('aria-pressed', String(isVisible));
                icon.classList.toggle('bi-eye', !isVisible);
                icon.classList.toggle('bi-eye-slash', isVisible);
            });
        });
    </script>

</body>

</html>