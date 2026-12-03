@php
    $notificationUser = auth()->user();
    $unreadNotificationCount = $notificationUser->unreadNotifications()->count();
    $recentNotifications = $notificationUser->notifications()->latest()->limit(6)->get();
    $unreadRecentNotifications = $recentNotifications->filter(fn ($notification) => ! $notification->read_at);
    $readRecentNotifications = $recentNotifications->filter(fn ($notification) => $notification->read_at);
@endphp

<div class="modal fade" id="navbarNotificationsModal" tabindex="-1" aria-labelledby="navbarNotificationsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center gap-2">
                    <span class="bi bi-bell text-primary fs-5" aria-hidden="true"></span>
                    <div>
                        <h2 class="modal-title fs-5 mb-0" id="navbarNotificationsModalLabel">Notifications</h2>
                        <p class="small text-body-secondary mb-0" id="navbar-notifications-unread-summary">
                            {{ $unreadNotificationCount }} unread
                        </p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <form method="POST" action="{{ route('notifications.read-all') }}" data-notification-read-all>
                        @csrf
                        <button class="btn btn-link btn-sm p-0" type="submit"
                            @disabled($unreadNotificationCount === 0)>Mark all as read</button>
                    </form>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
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
                            <p id="navbar-notifications-empty" class="small text-body-secondary text-center py-5 mb-0">
                                You’re all caught up.
                            </p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <a class="btn btn-outline-primary btn-sm" href="{{ route('notifications.index') }}">View all notifications</a>
            </div>
        </div>
    </div>
</div>
