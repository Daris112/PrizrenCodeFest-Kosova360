@props(['current' => null])

@php
    $languageReturnPath = request()->getRequestUri();
    $user = auth()->user();
    $role = $user?->role;
    $unreadNotificationCount = $user?->unreadNotifications()->count() ?? 0;
    $primaryLinks = [
        ['label' => __('navigation.home'), 'route' => 'home'],
        ['label' => __('navigation.police'), 'route' => 'police.index'],
        ['label' => __('navigation.community'), 'route' => 'community.index'],
        ['label' => __('navigation.community_reports'), 'route' => 'community.directory'],
        ['label' => __('navigation.together'), 'route' => 'volunteering.index'],
        ['label' => __('navigation.smart'), 'route' => 'smart.index'],
    ];
@endphp

<header class="pc-site-header">
    <div class="pc-container pc-header-row">
        <x-brand />

        <nav class="pc-desktop-nav" aria-label="{{ __('navigation.main_navigation') }}">
            @foreach ($primaryLinks as $link)
                <a class="pc-nav-link" href="{{ route($link['route']) }}"
                   @if ($current === $link['route'] || request()->routeIs($link['route'])) aria-current="page" @endif>
                    {{ $link['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="pc-nav-utility">
            <a class="pc-nav-link pc-nav-icon-link pc-utility-icon" href="{{ route('search.index') }}" aria-label="{{ __('navigation.search') }}" title="{{ __('navigation.search') }}">
                <x-icon name="search" class="h-5 w-5" />
            </a>
            @if ($role !== 'super_admin')
                <a class="pc-nav-link" href="{{ route('police.reports.track') }}"
                   @if ($current === 'police.reports.track' || request()->routeIs('police.reports.track')) aria-current="page" @endif>
                    {{ __('navigation.track') }}
                </a>
            @endif
            @auth
                <a class="pc-nav-link pc-nav-icon-link pc-utility-icon" href="{{ route('notifications.index') }}"
                   aria-label="{{ __('navigation.notifications') }}" title="{{ __('navigation.notifications') }}"
                   data-notification-indicator data-count-url="{{ route('notifications.unread-count') }}"
                   data-notification-label="{{ __('navigation.notifications') }}"
                   data-notification-unread-label="{{ __('notifications.unread_accessible', ['count' => '__COUNT__']) }}">
                    <x-icon name="bell" class="h-5 w-5" />
                    <span class="pc-notification-count" data-notification-count aria-live="polite" aria-atomic="true" @if ($unreadNotificationCount === 0) hidden @endif>{{ $unreadNotificationCount }}</span>
                </a>

                <details class="pc-account-menu">
                    <summary aria-label="{{ __('navigation.account') }}" aria-expanded="false">
                        <span class="pc-account-menu__avatar"><x-icon name="user" class="h-4 w-4" /></span>
                        <span class="pc-account-menu__summary-name">{{ $user->name }}</span>
                        <x-icon name="chevron-down" class="h-4 w-4 pc-account-menu__chevron" />
                    </summary>
                    <div class="pc-account-dropdown">
                        <div class="pc-account-dropdown__identity">
                            <strong>{{ $user->name }}</strong>
                            <span>{{ $user->email }}</span>
                        </div>
                        @if ($role === 'citizen')
                            <a href="{{ route('activity.index') }}"><x-icon name="chart" class="h-4 w-4" />{{ __('navigation.my_activity') }}</a>
                            <a href="{{ route('activity.index') }}#my-account"><x-icon name="user" class="h-4 w-4" />{{ __('navigation.my_account') }}</a>
                            <a href="{{ route('civic-rewards.impact') }}"><x-icon name="sparkles" class="h-4 w-4" />{{ __('navigation.rewards') }}</a>
                            @if ($user->municipality_id === null)
                                <a href="{{ route('account.complete.edit') }}">{{ __('navigation.complete_profile') }}</a>
                            @endif
                        @elseif ($role === 'police_admin')
                            <a href="{{ route('police.admin.dashboard') }}">{{ __('navigation.police_administration') }}</a>
                            <a href="{{ route('police.staff.reports.index') }}">{{ __('navigation.staff_reports') }}</a>
                        @elseif ($role === 'police_staff')
                            <a href="{{ route('police.staff.reports.index') }}">{{ __('navigation.staff_reports') }}</a>
                        @elseif (in_array($role, ['municipal_admin', 'municipal_staff'], true))
                            <a href="{{ route('municipal.dashboard') }}">{{ __('navigation.municipal_dashboard') }}</a>
                        @elseif ($role === 'super_admin')
                            <a href="{{ route('super-admin.dashboard') }}">{{ __('navigation.super_admin') }}</a>
                            <a href="{{ route('super-admin.account') }}">{{ __('navigation.my_account') }}</a>
                        @elseif ($role === 'volunteer_organizer')
                            <a href="{{ route('volunteering.organizer') }}">{{ __('navigation.volunteer_dashboard') }}</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="pc-account-dropdown__logout">
                            @csrf
                            <button type="submit"><x-icon name="lock" class="h-4 w-4" />{{ __('navigation.logout') }}</button>
                        </form>
                    </div>
                </details>
            @else
                <a class="pc-nav-link" href="{{ route('login') }}"
                   @if ($current === 'login' || request()->routeIs('login')) aria-current="page" @endif>
                    {{ __('navigation.login') }}
                </a>
                <x-button :href="route('register')" variant="secondary" size="sm">
                    {{ __('navigation.register') }}
                </x-button>
            @endauth
            <x-language-selector :return-path="$languageReturnPath" />
        </div>

        <details class="pc-mobile-menu">
            <summary aria-label="{{ __('navigation.menu') }}" aria-expanded="false"
                     data-open-label="{{ __('navigation.close_menu') }}" data-closed-label="{{ __('navigation.menu') }}">
                <span>{{ __('navigation.menu') }}</span>
                <x-icon name="menu" class="h-5 w-5" />
            </summary>
            <div class="pc-mobile-panel">
                @auth
                    <section class="pc-mobile-account" aria-label="{{ __('navigation.account') }}">
                        <div class="pc-mobile-account__identity">
                            <span class="pc-account-menu__avatar"><x-icon name="user" class="h-4 w-4" /></span>
                            <span><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></span>
                        </div>
                        <div class="pc-mobile-account__links">
                            @if ($role === 'citizen')
                                <a class="pc-nav-link" href="{{ route('activity.index') }}"><x-icon name="chart" class="h-4 w-4" />{{ __('navigation.my_activity') }}</a>
                                <a class="pc-nav-link" href="{{ route('activity.index') }}#my-account"><x-icon name="user" class="h-4 w-4" />{{ __('navigation.my_account') }}</a>
                                <a class="pc-nav-link" href="{{ route('civic-rewards.impact') }}"><x-icon name="sparkles" class="h-4 w-4" />{{ __('navigation.rewards') }}</a>
                                @if ($user->municipality_id === null)
                                    <a class="pc-nav-link" href="{{ route('account.complete.edit') }}">{{ __('navigation.complete_profile') }}</a>
                                @endif
                            @elseif ($role === 'police_admin')
                                <a class="pc-nav-link" href="{{ route('police.admin.dashboard') }}">{{ __('navigation.police_administration') }}</a>
                                <a class="pc-nav-link" href="{{ route('police.staff.reports.index') }}">{{ __('navigation.staff_reports') }}</a>
                            @elseif ($role === 'police_staff')
                                <a class="pc-nav-link" href="{{ route('police.staff.reports.index') }}">{{ __('navigation.staff_reports') }}</a>
                            @elseif (in_array($role, ['municipal_admin', 'municipal_staff'], true))
                                <a class="pc-nav-link" href="{{ route('municipal.dashboard') }}">{{ __('navigation.municipal_dashboard') }}</a>
                            @elseif ($role === 'super_admin')
                                <a class="pc-nav-link" href="{{ route('super-admin.dashboard') }}">{{ __('navigation.super_admin') }}</a>
                                <a class="pc-nav-link" href="{{ route('super-admin.account') }}">{{ __('navigation.my_account') }}</a>
                            @elseif ($role === 'volunteer_organizer')
                                <a class="pc-nav-link" href="{{ route('volunteering.organizer') }}">{{ __('navigation.volunteer_dashboard') }}</a>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="pc-mobile-logout">
                            @csrf
                            <button type="submit" class="pc-nav-link"><x-icon name="lock" class="h-4 w-4" />{{ __('navigation.logout') }}</button>
                        </form>
                    </section>
                @endauth

                <nav aria-label="{{ __('navigation.main_navigation') }}">
                    <a class="pc-nav-link" href="{{ route('search.index') }}">{{ __('navigation.search') }}</a>
                    @foreach ($primaryLinks as $link)
                        <a class="pc-nav-link" href="{{ route($link['route']) }}"
                           @if ($current === $link['route'] || request()->routeIs($link['route'])) aria-current="page" @endif>
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                    @if ($role !== 'super_admin')
                        <a class="pc-nav-link" href="{{ route('police.reports.track') }}">{{ __('navigation.track') }}</a>
                    @endif
                    @auth
                        <a class="pc-nav-link" href="{{ route('notifications.index') }}" data-notification-indicator data-count-url="{{ route('notifications.unread-count') }}" data-notification-label="{{ __('navigation.notifications') }}" data-notification-unread-label="{{ __('notifications.unread_accessible', ['count' => '__COUNT__']) }}">
                            {{ __('navigation.notifications') }}
                            <span class="pc-notification-count" data-notification-count aria-live="polite" aria-atomic="true" @if ($unreadNotificationCount === 0) hidden @endif>{{ $unreadNotificationCount }}</span>
                        </a>
                    @else
                        <a class="pc-nav-link" href="{{ route('login') }}">{{ __('navigation.login') }}</a>
                        <a class="pc-nav-link" href="{{ route('register') }}">{{ __('navigation.register') }}</a>
                    @endauth
                </nav>
                <div class="pc-mobile-utilities">
                    <x-language-selector :return-path="$languageReturnPath" />
                </div>
            </div>
        </details>
    </div>
</header>
