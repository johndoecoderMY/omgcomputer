@php
    $notificationUser = auth()->user();
    $unreadNotificationCount = $notificationUser->unreadNotifications()->count();
    $recentNotifications = $notificationUser->notifications()->latest()->limit(6)->get();
    $unreadRecentNotifications = $recentNotifications->filter(fn ($notification) => ! $notification->read_at);
    $readRecentNotifications = $recentNotifications->filter(fn ($notification) => $notification->read_at);
@endphp

<li class="nav-item dropdown d-flex align-items-center px-2">
    <button class="nav-link position-relative px-0 d-none d-md-flex" type="button"
        id="navbarDropdownNotificationDesktop" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
        aria-label="Notifications, {{ $unreadNotificationCount }} unread" data-notification-trigger>
        <span class="bi bi-bell" style="font-size: 22px;" aria-hidden="true"></span>
        <span class="notification-indicator-number bg-primary rounded-pill {{ $unreadNotificationCount ? '' : 'd-none' }}"
            style="width: auto; min-width: 1rem; padding: 0 .15rem;" aria-live="polite"
            aria-label="{{ $unreadNotificationCount }} unread notifications" data-unread-notifications-count>
            {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
        </span>
    </button>
    <button class="nav-link position-relative px-0 d-flex d-md-none" type="button" id="navbarDropdownNotification"
        data-bs-toggle="modal" data-bs-target="#navbarNotificationsModal"
        aria-label="Notifications, {{ $unreadNotificationCount }} unread" data-notification-trigger>
        <span class="bi bi-bell" style="font-size: 22px;" aria-hidden="true"></span>
        <span id="unread-notifications-count"
            class="notification-indicator-number bg-primary rounded-pill {{ $unreadNotificationCount ? '' : 'd-none' }}"
            style="width: auto; min-width: 1rem; padding: 0 .15rem;" aria-live="polite"
            aria-label="{{ $unreadNotificationCount }} unread notifications" data-unread-notifications-count>
            {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
        </span>
    </button>
    <div class="dropdown-menu dropdown-menu-end dropdown-menu-card dropdown-menu-notification"
        aria-labelledby="navbarDropdownNotificationDesktop">
        <div class="card card-notification shadow-none">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h2 class="card-header-title h6 mb-0">Notifications</h2>
                <span class="small text-body-secondary" data-notification-unread-summary>
                    {{ $unreadNotificationCount }} unread
                </span>
            </div>
            <div class="d-flex justify-content-end border-bottom px-3 py-2">
                <form method="POST" action="{{ route('notifications.read-all') }}" data-notification-read-all>
                    @csrf
                    <button class="btn btn-link btn-sm p-0" type="submit"
                        @disabled($unreadNotificationCount === 0)>Mark all as read</button>
                </form>
            </div>
            <div class="scrollbar-overlay notification-list" style="max-height: 19rem;">
                <div id="navbar-notifications-dropdown-list">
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
                            <p class="small text-body-secondary text-center py-4 mb-0" data-notifications-empty>
                                You’re all caught up.
                            </p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="card-footer text-center">
                <a class="card-link d-block" href="{{ route('notifications.index') }}">View all notifications</a>
            </div>
        </div>
    </div>
</li>
