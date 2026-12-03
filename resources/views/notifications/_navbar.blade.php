@php
    $unreadNotificationCount = auth()->user()->unreadNotifications()->count();
    $notificationButtonId = $notificationButtonId ?? 'navbarDropdownNotification';
    $notificationCountId = $notificationCountId ?? 'unread-notifications-count';
@endphp

<button class="dropdown-item d-flex align-items-center gap-2" type="button" id="{{ $notificationButtonId }}"
    data-bs-toggle="modal" data-bs-target="#navbarNotificationsModal"
    aria-label="Notifications, {{ $unreadNotificationCount }} unread" data-notification-trigger>
    <span class="bi bi-bell" aria-hidden="true"></span>
    <span>Notifications</span>
    <span id="{{ $notificationCountId }}"
        class="badge rounded-pill text-bg-primary ms-auto {{ $unreadNotificationCount ? '' : 'd-none' }}"
        aria-live="polite" aria-label="{{ $unreadNotificationCount }} unread notifications" data-unread-notifications-count>
        {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
    </span>
</button>
