<nav class="nav nav-tabs flex-nowrap overflow-x-auto overflow-y-hidden mb-4" aria-label="Project workspace">
    <a class="nav-link d-inline-flex align-items-center gap-2 flex-shrink-0 {{ $active === 'overview' ? 'active' : '' }}"
        @if ($active === 'overview') aria-current="page" @endif
        href="{{ route('projects.show', $project) }}"><i class="bi bi-grid-1x2" aria-hidden="true"></i>Overview</a>
    <a class="nav-link d-inline-flex align-items-center gap-2 flex-shrink-0 {{ $active === 'planning' ? 'active' : '' }}"
        @if ($active === 'planning') aria-current="page" @endif
        href="{{ route('projects.planning', $project) }}"><i class="bi bi-kanban" aria-hidden="true"></i>Plan &amp; build</a>
    <a class="nav-link d-inline-flex align-items-center gap-2 flex-shrink-0 {{ $active === 'delivery' ? 'active' : '' }}"
        @if ($active === 'delivery') aria-current="page" @endif
        href="{{ route('projects.enhancements', $project) }}"><i class="bi bi-box-seam" aria-hidden="true"></i>Delivery &amp; handover</a>
</nav>
