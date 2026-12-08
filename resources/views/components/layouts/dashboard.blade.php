@props([
    'title' => __('navigation.dashboard'),
    'current' => null,
    'breadcrumbs' => [],
])

@php
    $user = auth()->user();
    $role = $user?->role ?? 'citizen';
    $municipality = $user?->municipality;
    $isAdministrator = in_array($role, ['super_admin', 'municipal_admin', 'police_admin'], true);
    $unreadCount = ! $isAdministrator && $user ? $user->unreadNotifications()->count() : 0;
    $administratorDashboardRoute = match ($role) {
        'super_admin' => 'super-admin.dashboard',
        'municipal_admin' => 'municipal.dashboard',
        default => 'police.admin.dashboard',
    };

    $roleLabels = [
        'super_admin' => __('navigation.dashboard_super_admin'),
        'municipal_admin' => __('navigation.dashboard_municipal_admin') . ($municipality ? ' · ' . $municipality->nameFor(app()->getLocale()) : ''),
        'municipal_staff' => __('navigation.dashboard_municipal_staff') . ($municipality ? ' · ' . $municipality->nameFor(app()->getLocale()) : ''),
        'police_admin' => __('navigation.police_administration') . ($municipality ? ' · ' . $municipality->nameFor(app()->getLocale()) : ''),
        'police_staff' => __('navigation.dashboard_police_officer'),
        'volunteer_organizer' => __('navigation.volunteer_dashboard'),
        'citizen' => __('navigation.dashboard_citizen_portal') . ($municipality ? ' · ' . $municipality->nameFor(app()->getLocale()) : ''),
    ];
    $roleLabel = $roleLabels[$role] ?? __('navigation.dashboard_citizen_portal');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="var(--pc-brand-dark)">
    <link rel="icon" type="image/webp" href="{{ asset('images/golden-kosovo-unity-emblem.webp') }}">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/css/overhaul.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-[#F5F7FA] min-h-screen">
    <div class="pc-scroll-progress" aria-hidden="true"><span id="pc-scroll-progress-bar"></span></div>
    <a class="pc-skip-link" href="#dashboard-content">{{ __('navigation.skip_to_content') }}</a>

    <!-- Dashboard Top Header -->
    <header class="pc-site-header">
            <div class="pc-container pc-dashboard-header-row">
            <x-brand :href="$isAdministrator ? route($administratorDashboardRoute) : route('home')" />

            <div class="pc-dashboard-header-utilities">
                <div class="pc-dashboard-header-status hidden md:flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/5 border border-white/10 text-xs font-medium text-slate-300">
                    <span class="w-2 h-2 rounded-full bg-[var(--pc-brand-accent)] animate-pulse"></span>
                    <span>{{ __('navigation.dashboard_platform_secure') }}</span>
                </div>

                @unless ($isAdministrator)
                    <a class="pc-dashboard-header-search pc-nav-link pc-nav-icon-link" href="{{ route('search.index') }}" aria-label="{{ __('navigation.search') }}">
                        <x-icon name="search" class="h-4 w-4" />
                        <span class="hidden sm:inline">{{ __('navigation.search') }}</span>
                    </a>

                    <a class="pc-dashboard-header-notifications pc-nav-link pc-nav-icon-link relative" href="{{ route('notifications.index') }}" aria-label="{{ __('navigation.notifications') }}">
                        <x-icon name="bell" class="h-4 w-4" />
                        @if ($unreadCount > 0)
                            <span class="pc-notification-count">{{ $unreadCount }}</span>
                        @endif
                    </a>
                @endunless

                @if ($isAdministrator)
                    <a class="pc-dashboard-header-public pc-dashboard-header-public--admin inline-flex pc-btn pc-btn--outline !min-h-[2.35rem] !py-1 !px-3 text-xs" href="{{ route('home') }}">
                        <span>{{ __('navigation.view_public_site') }}</span>
                        <x-icon name="arrow-up-right" class="h-3 w-3" />
                    </a>
                @else
                    <a class="pc-dashboard-header-public hidden sm:inline-flex pc-btn pc-btn--outline !min-h-[2.35rem] !py-1 !px-3 text-xs" href="{{ route('home') }}">
                        <span>{{ __('navigation.dashboard_public_portal') }}</span>
                        <x-icon name="arrow-up-right" class="h-3 w-3" />
                    </a>
                @endif

                <div class="pc-dashboard-header-language"><x-language-selector /></div>

                <!-- Mobile Menu Button -->
                <button type="button" class="pc-dashboard-menu-toggle p-2 rounded-lg bg-white/10 text-white hover:bg-white/15" onclick="toggleDashboardSidebar()" aria-label="{{ __('navigation.dashboard_toggle_navigation') }}" aria-controls="pc-dashboard-sidebar" aria-expanded="false">
                    <x-icon name="menu" class="h-5 w-5" />
                </button>
            </div>
        </div>
    </header>

    <!-- Dashboard Main Layout -->
    <div class="pc-dash-layout">
        <!-- Dashboard Sidebar -->
        <aside id="pc-dashboard-sidebar" class="pc-dash-sidebar">
            <div class="pc-dash-sidebar__header">
                <div class="pc-dash-sidebar__role-pill">
                    <span class="w-1.5 h-1.5 rounded-full bg-[var(--pc-brand-accent)]"></span>
                    <span>{{ $roleLabel }}</span>
                </div>
                <div class="mt-2 text-xs text-slate-400">
                    {{ __('navigation.dashboard_connected_as') }} <strong class="text-white">{{ $user?->name }}</strong>
                </div>
            </div>

            <nav class="pc-dash-sidebar__nav" aria-label="{{ __('navigation.dashboard_sidebar') }}">
                @if ($isAdministrator)
                    @if ($role === 'super_admin')
                        <x-admin.navigation.super />
                    @elseif ($role === 'municipal_admin')
                        <x-admin.navigation.community />
                    @elseif ($role === 'police_admin')
                        <x-admin.navigation.police />
                    @endif
                @else
                <span class="pc-dash-sidebar__group-label">{{ __('navigation.dashboard_general') }}</span>
                <a class="pc-dash-nav-item" href="{{ route('search.index') }}"><x-icon name="search" /><span>{{ __('navigation.search') }}</span></a>
                <a class="pc-dash-nav-item" href="{{ route('notifications.index') }}"><x-icon name="bell" /><span>{{ __('navigation.notifications') }}</span></a>
                <a class="pc-dash-nav-item" href="{{ route('home') }}"><x-icon name="map-pin" /><span>{{ __('navigation.dashboard_public_portal') }}</span></a>
                @if ($role === 'municipal_staff')
                    <span class="pc-dash-sidebar__group-label">{{ __('navigation.dashboard_municipal_operations') }}</span>
                    <a class="pc-dash-nav-item" href="{{ route('municipal.dashboard') }}" @if($current === 'municipal.dashboard' || request()->routeIs('municipal.dashboard')) aria-current="page" @endif>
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

                @elseif ($role === 'police_staff')
                    <span class="pc-dash-sidebar__group-label">{{ __('navigation.dashboard_police_operations') }}</span>
                    <a class="pc-dash-nav-item" href="{{ route('police.staff.reports.index') }}" @if(request()->routeIs('police.staff.reports.*')) aria-current="page" @endif>
                        <x-icon name="shield" />
                        <span>{{ __('navigation.dashboard_incident_queue') }}</span>
                    </a>
                    <a class="pc-dash-nav-item" href="{{ route('police.reports.create') }}">
                        <x-icon name="plus" />
                        <span>{{ __('navigation.dashboard_file_official_report') }}</span>
                    </a>
                    <a class="pc-dash-nav-item" href="{{ route('police.reports.track') }}">
                        <x-icon name="search" />
                        <span>{{ __('navigation.dashboard_track_reference') }}</span>
                    </a>
                    <span class="pc-dash-sidebar__group-label">{{ __('navigation.dashboard_civic_hub') }}</span>
                    <a class="pc-dash-nav-item" href="{{ route('police.index') }}">
                        <x-icon name="file-text" />
                        <span>{{ __('navigation.police') }}</span>
                    </a>
                    <a class="pc-dash-nav-item" href="{{ route('police.safety') }}">
                        <x-icon name="info" />
                        <span>{{ __('police.safety.title') }}</span>
                    </a>

                @elseif ($role === 'volunteer_organizer')
                    <span class="pc-dash-sidebar__group-label">{{ __('navigation.dashboard_volunteer_activities') }}</span>
                    <a class="pc-dash-nav-item" href="{{ route('volunteering.organizer') }}" @if(request()->routeIs('volunteering.organizer*')) aria-current="page" @endif>
                        <x-icon name="heart-handshake" />
                        <span>{{ __('navigation.volunteer_dashboard') }}</span>
                    </a>

                @else
                    <!-- Citizen Portal -->
                    <span class="pc-dash-sidebar__group-label">{{ __('navigation.dashboard_my_activities') }}</span>
                    <a class="pc-dash-nav-item" href="{{ route('police.reports.index') }}" @if($current === 'police.reports.index' || request()->routeIs('police.reports.index')) aria-current="page" @endif>
                        <x-icon name="shield" />
                        <span>{{ __('navigation.dashboard_my_police_reports') }}</span>
                    </a>
                    <a class="pc-dash-nav-item" href="{{ route('activity.index') }}#my-account">
                        <x-icon name="user" />
                        <span>{{ __('navigation.my_account') }}</span>
                    </a>
                    <a class="pc-dash-nav-item" href="{{ route('community.reports.index') }}" @if(request()->routeIs('community.reports.index')) aria-current="page" @endif>
                        <x-icon name="clipboard-list" />
                        <span>{{ __('navigation.dashboard_my_community_issues') }}</span>
                    </a>
                    <a class="pc-dash-nav-item" href="{{ route('volunteering.dashboard') }}" @if(request()->routeIs('volunteering.dashboard')) aria-current="page" @endif>
                        <x-icon name="heart-handshake" />
                        <span>{{ __('navigation.dashboard_volunteering_badges') }}</span>
                    </a>
                    <a class="pc-dash-nav-item" href="{{ route('civic-rewards.impact') }}" @if(request()->routeIs('civic-rewards.impact')) aria-current="page" @endif>
                        <x-icon name="chart" />
                        <span>{{ __('civic_rewards.impact_title') }}</span>
                    </a>
                    <span class="pc-dash-sidebar__group-label">{{ __('navigation.dashboard_quick_actions') }}</span>
                    <a class="pc-dash-nav-item" href="{{ route('police.reports.create') }}">
                        <x-icon name="plus" />
                        <span>{{ __('navigation.dashboard_report_police') }}</span>
                    </a>
                    <a class="pc-dash-nav-item" href="{{ route('community.reports.create') }}">
                        <x-icon name="map-pin" />
                        <span>{{ __('navigation.dashboard_report_community') }}</span>
                    </a>
                    <a class="pc-dash-nav-item" href="{{ route('police.reports.track') }}">
                        <x-icon name="search" />
                        <span>{{ __('navigation.dashboard_track_any_report') }}</span>
                    </a>
                @endif
                @endif
            </nav>

            <div class="pc-dash-sidebar__footer">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-[var(--pc-brand-primary)] to-[var(--pc-brand-blue-500)] text-white flex items-center justify-center font-bold text-xs shrink-0">
                            {{ strtoupper(substr($user?->name ?? 'U', 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-white truncate m-0 leading-tight">{{ $user?->name }}</p>
                            <p class="text-[11px] text-slate-400 truncate m-0 leading-tight">{{ $user?->email }}</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="pc-dashboard-logout">
                        @csrf
                        <button type="submit" aria-label="{{ __('navigation.logout') }}">
                            <x-icon name="lock" class="h-4 w-4" />
                            <span>{{ __('navigation.logout') }}</span>
                        </button>
                    </form>
                </div>
                <div class="pc-dashboard-sidebar__language"><x-language-selector /></div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main id="dashboard-content" class="pc-dash-main">
            <!-- Top Action Bar with Breadcrumbs -->
            <div class="pc-dash-topbar">
                <div class="flex items-center gap-3">
                    <nav aria-label="{{ __('navigation.breadcrumb') }}" class="hidden sm:flex items-center gap-2 text-xs font-medium text-slate-500">
                        @if ($isAdministrator)
                            <a href="{{ route($administratorDashboardRoute) }}" class="hover:text-[var(--pc-brand-primary)]">{{ __('navigation.dashboard') }}</a>
                        @else
                            <a href="{{ route('home') }}" class="hover:text-[var(--pc-brand-primary)]">{{ __('navigation.home') }}</a>
                        @endif
                        <x-icon name="chevron-right" class="h-3 w-3 text-slate-400" />
                        <span class="text-slate-800 font-semibold">{{ $title }}</span>
                    </nav>
                </div>

                <div class="flex items-center gap-3">
                    <span class="text-xs text-slate-500 hidden md:inline">{{ __('navigation.dashboard_current_session') }}: <strong>{{ now()->translatedFormat('D, d M Y') }}</strong></span>
                </div>
            </div>

            <!-- Dashboard Content Container -->
            <div class="pc-dash-body">
                {{ $slot }}
            </div>
        </main>
    </div>

    <!-- Mobile Sidebar Backdrop -->
    <div id="pc-sidebar-backdrop" class="fixed inset-0 bg-black/60 z-40 hidden lg:hidden" onclick="toggleDashboardSidebar()" aria-hidden="true"></div>

    <script>
        function toggleDashboardSidebar() {
            const sidebar = document.getElementById('pc-dashboard-sidebar');
            const backdrop = document.getElementById('pc-sidebar-backdrop');
            if (sidebar && backdrop) {
                const isOpen = sidebar.classList.toggle('pc-is-open');
                backdrop.classList.toggle('hidden', !isOpen);
                document.querySelectorAll('[aria-controls="pc-dashboard-sidebar"]').forEach((button) => {
                    button.setAttribute('aria-expanded', String(isOpen));
                });
                backdrop.setAttribute('aria-hidden', String(!isOpen));
            }
        }

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && document.getElementById('pc-dashboard-sidebar')?.classList.contains('pc-is-open')) {
                toggleDashboardSidebar();
                document.querySelector('[aria-controls="pc-dashboard-sidebar"]')?.focus();
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
