@php
    $unreadNotificationCount = auth()->user()->unreadNotifications()->count();
@endphp

<button class="dropdown-item d-flex align-items-center gap-2" type="button" id="navbarDropdownNotification"
    data-bs-toggle="modal" data-bs-target="#navbarNotificationsModal"
    aria-label="Notifications, {{ $unreadNotificationCount }} unread">
    <span class="bi bi-bell" aria-hidden="true"></span>
    <span>Notifications</span>
    <span id="unread-notifications-count"
        class="badge rounded-pill text-bg-primary ms-auto {{ $unreadNotificationCount ? '' : 'd-none' }}"
        aria-live="polite" aria-label="{{ $unreadNotificationCount }} unread notifications">
        {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
    </span>
</button>
