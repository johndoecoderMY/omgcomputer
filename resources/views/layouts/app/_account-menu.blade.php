<div class="account-menu-content bg-white dark__bg-1000 rounded-2 py-2">
    <div class="px-3 py-2">
        <div class="fw-bold text-body">{{ auth()->user()->name }}</div>
        <div class="small text-body-secondary text-break">{{ auth()->user()->email }}</div>
    </div>
    <div class="dropdown-divider"></div>
    @if (auth()->user()->hasRole('customer'))
        <a class="dropdown-item" href="{{ route('shop.tracking') }}">
            <span class="bi bi-geo-alt me-2 text-body-secondary" aria-hidden="true"></span>Track parcel
        </a>
        <a class="dropdown-item" href="{{ route('shop.my-orders.index') }}">
            <span class="bi bi-receipt me-2 text-body-secondary" aria-hidden="true"></span>My orders
        </a>
        <div class="dropdown-divider"></div>
    @else
        <a class="dropdown-item" href="{{ route('email.inbox') }}">
            <span class="bi bi-envelope me-2 text-body-secondary" aria-hidden="true"></span>Email inbox
        </a>
        @if (auth()->user()->hasRole('admin') || auth()->user()->can('projects.calendar.manage'))
            <a class="dropdown-item" href="{{ route('calendar') }}">
                <span class="bi bi-calendar3 me-2 text-body-secondary" aria-hidden="true"></span>Calendar
            </a>
        @endif
        <a class="dropdown-item" href="{{ route('tasks.index') }}">
            <span class="bi bi-list-task me-2 text-body-secondary" aria-hidden="true"></span>Tasks
        </a>
        @if (auth()->user()->hasAnyRole(['admin', 'member']))
            <button class="dropdown-item" type="button" data-staff-pwa-install>
                <span class="bi bi-download me-2 text-body-secondary" aria-hidden="true"></span>Install staff app
            </button>
        @endif
        <div class="dropdown-divider"></div>
    @endif
    <a class="dropdown-item" href="{{ route('profile.edit') }}">
        <span class="bi bi-person me-2 text-body-secondary" aria-hidden="true"></span>Profile and account
    </a>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="dropdown-item" type="submit">
            <span class="bi bi-box-arrow-right me-2" aria-hidden="true"></span>Log out
        </button>
    </form>
</div>
