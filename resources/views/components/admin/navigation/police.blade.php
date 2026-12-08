<span class="pc-dash-sidebar__group-label">{{ __('navigation.dashboard_police_operations') }}</span>
<a class="pc-dash-nav-item" href="{{ route('reporting-intelligence.municipality') }}" @if(request()->routeIs('reporting-intelligence.municipality')) aria-current="page" @endif>
    <x-icon name="chart" />
    <span>{{ __('analytics.nav') }}</span>
</a>
<a class="pc-dash-nav-item" href="{{ route('police.admin.dashboard') }}" @if(request()->routeIs('police.admin.dashboard')) aria-current="page" @endif>
    <x-icon name="chart" />
    <span>{{ __('navigation.dashboard_police_overview') }}</span>
</a>
<a class="pc-dash-nav-item" href="{{ route('police.staff.reports.index') }}" @if(request()->routeIs('police.staff.reports.*')) aria-current="page" @endif>
    <x-icon name="shield" />
    <span>{{ __('navigation.dashboard_incident_queue') }}</span>
</a>
<a class="pc-dash-nav-item" href="{{ route('police.admin.tickets.index') }}" @if(request()->routeIs('police.admin.tickets.*')) aria-current="page" @endif>
    <x-icon name="file-text" />
    <span>{{ __('police.tickets.nav') }}</span>
</a>
