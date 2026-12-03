<style>
    .guest-settings-content {
        min-width: 17rem;
        padding: 1rem;
        color: var(--falcon-body-color, var(--bs-body-color));
    }

    .guest-settings-section + .guest-settings-section {
        margin-top: 1.25rem;
        padding-top: 1.25rem;
        border-top: 1px solid var(--falcon-border-color, var(--bs-border-color));
    }

    .guest-settings-section-title {
        margin: 0 0 .65rem;
        color: var(--falcon-secondary-color, var(--bs-secondary-color));
        font-size: .75rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
    }

    .guest-settings-options {
        display: grid;
        gap: .45rem;
    }

    .guest-settings-options form {
        margin: 0;
    }

    .guest-settings-choice {
        display: flex;
        align-items: center;
        width: 100%;
        min-height: 2.75rem;
        gap: .65rem;
        padding: .65rem .8rem;
        border: 1px solid var(--falcon-border-color, var(--bs-border-color));
        border-radius: .75rem;
        color: var(--falcon-body-color, var(--bs-body-color));
        background: var(--falcon-body-bg, var(--bs-body-bg));
        font: inherit;
        text-align: left;
        transition: border-color .15s ease, background-color .15s ease, color .15s ease;
    }

    .guest-settings-choice:hover {
        border-color: var(--falcon-primary, var(--bs-primary));
    }

    .guest-settings-language-choice {
        justify-content: space-between;
    }

    .guest-settings-language-choice[aria-current="true"],
    .guest-settings-appearance-choice.active {
        border-color: var(--falcon-primary, var(--bs-primary));
        background: rgba(var(--falcon-primary-rgb, 13, 110, 253), .08);
    }

    .guest-settings-selected-icon {
        color: var(--falcon-primary, var(--bs-primary));
    }

    .guest-settings-appearance-options {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .65rem;
    }

    .guest-settings-appearance-choice {
        min-height: 5rem;
        flex-direction: column;
        justify-content: center;
        gap: .35rem;
        text-align: center;
    }

    .guest-settings-appearance-choice > .bi:first-child {
        font-size: 1.2rem;
    }

    .guest-settings-modal .modal-content {
        overflow: hidden;
        border: 0;
        border-radius: 1rem;
        box-shadow: 0 1rem 3rem rgba(0, 0, 0, .2);
    }

    .guest-settings-modal .modal-header {
        padding: 1.25rem 1.25rem .5rem;
        border-bottom: 0;
    }

    .guest-settings-modal .modal-body {
        padding: .75rem 1.25rem 1.25rem;
    }

    .guest-settings-modal .guest-settings-content {
        min-width: 0;
        padding: 0;
    }

    .guest-settings-modal-icon {
        display: grid;
        width: 2.75rem;
        height: 2.75rem;
        flex: 0 0 auto;
        place-items: center;
        border-radius: .85rem;
        color: var(--falcon-primary, var(--bs-primary));
        background: rgba(var(--falcon-primary-rgb, 13, 110, 253), .1);
        font-size: 1.15rem;
    }
</style>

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
