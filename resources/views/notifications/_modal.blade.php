@php
    $notificationUser = auth()->user();
    $unreadNotificationCount = $notificationUser->unreadNotifications()->count();
    $recentNotifications = $notificationUser->notifications()->latest()->limit(6)->get();
    $unreadRecentNotifications = $recentNotifications->filter(fn ($notification) => ! $notification->read_at);
    $readRecentNotifications = $recentNotifications->filter(fn ($notification) => $notification->read_at);
@endphp

<style>
    .notification-preview-modal .modal-dialog {
        width: calc(100% - 1.5rem);
        max-width: 42rem;
        margin: .75rem auto;
    }

    .notification-preview-modal .modal-content {
        overflow: hidden;
        border: 0;
        border-radius: 1rem;
        box-shadow: 0 1rem 3rem rgba(23, 32, 51, .2);
    }

    .notification-preview-modal .modal-header {
        padding: 1.25rem 1.5rem;
        border-bottom: 1px solid var(--falcon-border-color, var(--bs-border-color));
    }

    .notification-preview-modal .notification-preview-toolbar {
        padding: .75rem 1.5rem;
        background: var(--falcon-emphasis-bg, var(--bs-tertiary-bg));
    }

    .notification-preview-modal .modal-body {
        max-height: min(65vh, 36rem);
        overflow-y: auto;
    }

    .notification-preview-modal .list-group-title {
        padding: .75rem 1.5rem !important;
        color: var(--falcon-secondary-color, var(--bs-secondary-color));
        background: var(--falcon-emphasis-bg, var(--bs-tertiary-bg));
        font-size: .7rem;
        font-weight: 700;
        letter-spacing: .08em;
    }

    .notification-preview-modal .notification.notification-flush {
        gap: .75rem;
        padding: 1rem 1.5rem;
        border-bottom: 1px solid var(--falcon-border-color, var(--bs-border-color));
        white-space: normal;
    }

    .notification-preview-modal .notification.notification-flush:hover {
        background: var(--falcon-emphasis-bg, var(--bs-tertiary-bg));
    }

    .notification-preview-modal .notification-avatar,
    .notification-preview-modal .notification-body {
        min-width: 0;
    }

    .notification-preview-modal .notification-avatar .avatar {
        margin-right: 0 !important;
    }

    .notification-preview-modal .notification-body p {
        margin-bottom: .4rem !important;
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .notification-preview-modal .modal-footer {
        padding: 1rem 1.5rem;
        border-top: 1px solid var(--falcon-border-color, var(--bs-border-color));
    }

    @media (max-width: 767.98px) {
        .notification-preview-modal .modal-body {
            max-height: 65dvh;
        }

        .notification-preview-modal .modal-header,
        .notification-preview-modal .notification-preview-toolbar,
        .notification-preview-modal .list-group-title,
        .notification-preview-modal .notification.notification-flush,
        .notification-preview-modal .modal-footer {
            padding-right: 1rem !important;
            padding-left: 1rem !important;
        }

        .notification-preview-modal .modal-title {
            font-size: 1.125rem;
        }
    }
</style>

<div class="modal fade notification-preview-modal" id="navbarNotificationsModal" tabindex="-1" aria-labelledby="navbarNotificationsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="d-grid flex-shrink-0 rounded-circle bg-primary-subtle text-primary" style="width: 2.75rem; height: 2.75rem; place-items: center;">
                        <span class="bi bi-bell fs-5" aria-hidden="true"></span>
                    </span>
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h2 class="modal-title fs-5 mb-0" id="navbarNotificationsModalLabel">Notifications</h2>
                            <span class="badge rounded-pill text-bg-primary" id="navbar-notifications-unread-summary" data-notification-unread-summary>
                                {{ $unreadNotificationCount }} unread
                            </span>
                        </div>
                        <p class="small text-body-secondary mb-0 mt-1">
                            Your latest workspace updates
                        </p>
                    </div>
                </div>
                <button class="btn-close flex-shrink-0" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="notification-preview-toolbar d-flex justify-content-end border-bottom">
                <form method="POST" action="{{ route('notifications.read-all') }}" data-notification-read-all>
                    @csrf
                    <button class="btn btn-link btn-sm p-0" type="submit"
                        @disabled($unreadNotificationCount === 0)>Mark all as read</button>
                </form>
            </div>
            <div class="modal-body p-0">
                <div id="navbar-notifications-list" class="notification-list">
                    <div class="list-group list-group-flush fw-normal fs-10">
                        @if ($unreadRecentNotifications->isNotEmpty())
                            <div class="list-group-title border-bottom px-3 py-2" data-notification-new-title>NEW</div>
                            @foreach ($unreadRecentNotifications as $notification)
                                @include('notifications._navbar-item', ['notification' => $notification])
                            @endforeach
                        @endif
                        @if ($readRecentNotifications->isNotEmpty())
                            <div class="list-group-title border-bottom px-3 py-2">EARLIER</div>
                            @foreach ($readRecentNotifications as $notification)
                                @include('notifications._navbar-item', ['notification' => $notification])
                            @endforeach
                        @elseif ($recentNotifications->isEmpty())
                            <p id="navbar-notifications-empty" class="small text-body-secondary text-center py-5 mb-0" data-notifications-empty>
                                You’re all caught up.
                            </p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <a class="btn btn-primary btn-sm" href="{{ route('notifications.index') }}">View all notifications</a>
            </div>
        </div>
    </div>
</div>
