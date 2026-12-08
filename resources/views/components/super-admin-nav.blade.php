<nav class="pc-super-nav" aria-label="Super Administrator navigation">
    <a href="{{ route('super-admin.dashboard') }}" @if(request()->routeIs('super-admin.dashboard')) aria-current="page" @endif>Overview</a>
    <a href="{{ route('super-admin.dashboard') }}#municipality-table-title">Municipality statistics</a>
    <a href="{{ route('super-admin.users') }}" @if(request()->routeIs('super-admin.users')) aria-current="page" @endif>User management</a>
    <a href="{{ route('super-admin.administrators') }}" @if(request()->routeIs('super-admin.administrators')) aria-current="page" @endif>Municipal administrators</a>
    <a href="{{ route('super-admin.dashboard') }}#system-overview">System overview</a>
    <a href="{{ route('super-admin.account') }}" @if(request()->routeIs('super-admin.account')) aria-current="page" @endif>Account settings</a>
</nav>
