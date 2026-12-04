<nav class="nav nav-pills flex-wrap gap-2 mb-4" aria-label="Project workspace">
    <a class="nav-link {{ $active === 'overview' ? 'active' : '' }}"
        @if ($active === 'overview') aria-current="page" @endif
        href="{{ route('projects.show', $project) }}">Overview</a>
    <a class="nav-link {{ $active === 'planning' ? 'active' : '' }}"
        @if ($active === 'planning') aria-current="page" @endif
        href="{{ route('projects.planning', $project) }}">Plan &amp; build</a>
    <a class="nav-link {{ $active === 'delivery' ? 'active' : '' }}"
        @if ($active === 'delivery') aria-current="page" @endif
        href="{{ route('projects.enhancements', $project) }}">Delivery &amp; handover</a>
</nav>
