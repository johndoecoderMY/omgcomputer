<style>
    .cart-preview-modal .modal-dialog {
        width: min(calc(100% - 2rem), 30rem);
        max-width: 30rem;
        margin: 1rem auto;
    }

    .cart-preview-modal .modal-content {
        overflow: hidden;
        border: 0;
        border-radius: 1.25rem;
        box-shadow: 0 1.25rem 3rem rgba(23, 32, 51, .24);
    }

    .cart-preview-modal .modal-header,
    .cart-preview-modal .modal-footer {
        padding: 1rem 1.25rem;
        border-color: var(--falcon-border-color, var(--bs-border-color));
    }

    .cart-preview-modal .modal-body {
        max-height: min(65vh, 30rem);
        overflow-y: auto;
        padding: .75rem 1.25rem;
    }

    .cart-preview-modal .list-group {
        gap: .6rem;
    }

    .cart-preview-modal .list-group-item {
        min-width: 0;
        padding: .85rem !important;
        border: 1px solid var(--falcon-border-color, var(--bs-border-color)) !important;
        border-radius: .85rem !important;
        white-space: normal;
    }

    .cart-preview-modal .list-group-item:hover {
        background: var(--falcon-emphasis-bg, var(--bs-tertiary-bg));
    }

    .cart-preview-modal .modal-footer .btn {
        width: 100%;
        padding: .7rem 1rem;
        border-radius: .7rem;
    }

    @media (max-width: 575.98px) {
        .cart-preview-modal .modal-header,
        .cart-preview-modal .modal-body,
        .cart-preview-modal .modal-footer {
            padding-right: 1rem;
            padding-left: 1rem;
        }
    }
</style>
