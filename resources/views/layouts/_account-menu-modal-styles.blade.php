<style>
    .account-menu-modal .modal-dialog {
        width: min(calc(100% - 2rem), 26rem);
        max-width: 26rem;
        margin: 1rem auto;
    }

    .account-menu-modal .modal-content {
        overflow: hidden;
        border: 0;
        border-radius: 1.25rem;
        box-shadow: 0 1.25rem 3rem rgba(23, 32, 51, .24);
    }

    .account-menu-modal .modal-header {
        padding: 1.25rem 1.25rem 1rem;
        border-bottom: 1px solid var(--falcon-border-color, var(--bs-border-color));
    }

    .account-menu-modal .modal-body {
        max-height: min(70vh, 34rem);
        overflow-y: auto;
        padding: 1rem 1.25rem 1.25rem;
    }

    .account-menu-modal .account-menu-content {
        padding: 0 !important;
        border-radius: 0;
        background: transparent !important;
    }

    .account-menu-modal .account-menu-content > .px-3.py-2:first-child {
        margin-bottom: .75rem;
        padding: .9rem 1rem !important;
        border: 1px solid var(--falcon-border-color, var(--bs-border-color));
        border-radius: .9rem;
        background: var(--falcon-emphasis-bg, var(--bs-tertiary-bg));
    }

    .account-menu-modal .account-menu-content > .px-3.py-2:first-child .fw-bold {
        margin-bottom: .15rem;
        font-size: 1rem;
    }

    .account-menu-modal .account-menu-content > .px-3.py-2:first-child .fw-bold,
    .account-menu-modal .account-menu-content > .px-3.py-2:first-child .text-break {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .guest-mobile-account-name {
        display: inline-block;
        max-width: min(60vw, 14rem);
        overflow: hidden;
        text-overflow: ellipsis;
        vertical-align: middle;
        white-space: nowrap;
    }

    .account-menu-modal .dropdown-divider {
        margin: .65rem .25rem;
        opacity: .7;
    }

    .account-menu-modal .dropdown-item {
        display: flex;
        align-items: center;
        min-height: 2.85rem;
        gap: .25rem;
        margin: .2rem 0;
        padding: .7rem .8rem;
        border-radius: .7rem;
        white-space: normal;
    }

    .account-menu-modal .dropdown-item > .bi:first-child {
        flex: 0 0 1.2rem;
        font-size: 1rem;
        text-align: center;
    }

    .account-menu-modal .account-menu-content > form:last-child .dropdown-item {
        color: var(--falcon-danger, var(--bs-danger));
    }

    .account-menu-modal [data-cart-preview] {
        margin: .6rem 0;
        padding: .9rem !important;
        border: 1px solid var(--falcon-border-color, var(--bs-border-color));
        border-radius: .9rem;
        background: var(--falcon-emphasis-bg, var(--bs-tertiary-bg));
    }

    .account-menu-modal [data-cart-preview] .btn {
        margin-top: .35rem;
        padding: .65rem .8rem;
        border-radius: .65rem;
    }

    @media (max-width: 575.98px) {
        .account-menu-modal .modal-body {
            padding: .85rem 1rem 1rem;
        }

        .account-menu-modal .modal-header {
            padding: 1rem 1rem .85rem;
        }
    }
</style>
