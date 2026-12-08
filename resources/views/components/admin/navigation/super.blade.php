<span class="pc-dash-sidebar__group-label">{{ __('navigation.dashboard_platform_command') }}</span>
<a class="pc-dash-nav-item" href="{{ route('super-admin.dashboard') }}" @if(request()->routeIs('super-admin.dashboard')) aria-current="page" @endif>
    <x-icon name="chart" />
    <span>{{ __('navigation.dashboard_command_center') }}</span>
</a>
<a class="pc-dash-nav-item" href="{{ route('reporting-intelligence.national') }}" @if(request()->routeIs('reporting-intelligence.national')) aria-current="page" @endif>
    <x-icon name="chart" />
    <span>{{ __('analytics.national_nav') }}</span>
</a>
<a class="pc-dash-nav-item" href="{{ route('civic-rewards.admin.index') }}" @if(request()->routeIs('civic-rewards.admin.*')) aria-current="page" @endif>
    <x-icon name="chart" />
    <span>Civic Rewards</span>
</a>
<a class="pc-dash-nav-item" href="{{ route('super-admin.users') }}" @if(request()->routeIs('super-admin.users')) aria-current="page" @endif>
    <x-icon name="users" />
    <span>{{ __('navigation.dashboard_user_accounts') }}</span>
</a>
<a class="pc-dash-nav-item" href="{{ route('super-admin.administrators') }}" @if(request()->routeIs('super-admin.administrators')) aria-current="page" @endif>
    <x-icon name="building" />
    <span>{{ __('navigation.dashboard_admin_accounts') }}</span>
</a>
<a class="pc-dash-nav-item" href="{{ route('super-admin.account') }}" @if(request()->routeIs('super-admin.account')) aria-current="page" @endif>
    <x-icon name="settings" />
    <span>{{ __('navigation.dashboard_account_governance') }}</span>
</a>
