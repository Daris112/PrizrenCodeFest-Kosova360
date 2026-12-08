<span class="pc-dash-sidebar__group-label">{{ __('navigation.dashboard_municipal_operations') }}</span>
<a class="pc-dash-nav-item" href="{{ route('municipal.dashboard') }}" @if(request()->routeIs('municipal.dashboard')) aria-current="page" @endif>
    <x-icon name="chart" />
    <span>{{ __('navigation.dashboard_overview_stats') }}</span>
</a>
<a class="pc-dash-nav-item" href="{{ route('reporting-intelligence.municipality') }}" @if(request()->routeIs('reporting-intelligence.municipality')) aria-current="page" @endif>
    <x-icon name="chart" />
    <span>{{ __('analytics.nav') }}</span>
</a>
<a class="pc-dash-nav-item" href="{{ route('community.staff.reports.index') }}" @if(request()->routeIs('community.staff.reports.*')) aria-current="page" @endif>
    <x-icon name="clipboard-list" />
    <span>{{ __('navigation.dashboard_community_reports') }}</span>
</a>
<a class="pc-dash-nav-item" href="{{ route('community.announcements.manage') }}" @if(request()->routeIs('community.announcements.*')) aria-current="page" @endif>
    <x-icon name="bell" />
    <span>{{ __('navigation.dashboard_announcements') }}</span>
</a>
<a class="pc-dash-nav-item" href="{{ route('projects.review.queue') }}" @if(request()->routeIs('projects.review.*')) aria-current="page" @endif>
    <x-icon name="lightbulb" />
    <span>{{ __('navigation.dashboard_project_proposals') }}</span>
</a>
<a class="pc-dash-nav-item" href="{{ route('volunteering.organizer') }}" @if(request()->routeIs('volunteering.organizer*')) aria-current="page" @endif>
    <x-icon name="heart-handshake" />
    <span>{{ __('navigation.dashboard_volunteering_drives') }}</span>
</a>
<a class="pc-dash-nav-item" href="{{ route('civic-rewards.admin.index') }}" @if(request()->routeIs('civic-rewards.admin.*')) aria-current="page" @endif>
    <x-icon name="chart" />
    <span>Civic Rewards</span>
</a>
