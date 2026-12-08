<x-layouts.dashboard :title="__('police.my_reports.title')" current="police.reports.index">
    @php
        $user = auth()->user();
        $municipality = $user?->municipality;
    @endphp

    <!-- Personalized Welcome Banner -->
    <section class="pc-dash-banner">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold tracking-wider uppercase bg-[var(--pc-brand-accent)]/20 text-[var(--pc-brand-accent)] border border-[var(--pc-brand-accent)]/30">
                    <x-icon name="user" class="h-3 w-3" />
                    {{ __('police.my_reports.verified_profile') }}
                </span>
                @if ($municipality)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-500/20 text-blue-200 border border-blue-500/30">
                        <x-icon name="map-pin" class="h-3 w-3" />
                        {{ $municipality->nameFor(app()->getLocale()) }}
                    </span>
                @endif
            </div>
            <h1>{{ __('police.my_reports.welcome_back', ['name' => $user?->name]) }}</h1>
            <p>{{ __('police.my_reports.description') }} {{ __('police.my_reports.confidential_activity') }}</p>
        </div>
        <div class="pc-dash-banner-actions">
            <a class="pc-btn pc-btn--primary" href="{{ route('police.reports.create') }}">
                <x-icon name="plus" class="h-4 w-4" />
                <span>{{ __('police.landing.submit_cta') }}</span>
            </a>
            <a class="pc-btn pc-btn--outline" href="{{ route('community.reports.create') }}">
                <x-icon name="map-pin" class="h-4 w-4" />
                <span>{{ __('police.my_reports.report_community_issue') }}</span>
            </a>
        </div>
    </section>

    <!-- Citizen KPI Summary Grid -->
    <section class="pc-dash-grid-4" aria-label="{{ __('police.my_reports.activity_overview') }}">
        <article class="pc-dash-kpi">
            <div class="pc-dash-kpi__header">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('police.title') }}</span>
                <div class="pc-dash-kpi__icon bg-blue-50 text-[var(--pc-brand-primary)]">
                    <x-icon name="shield" class="h-5 w-5" />
                </div>
            </div>
            <strong>{{ $reports->total() }}</strong>
            <span>{{ __('police.my_reports.submitted_incidents') }}</span>
            <small class="text-slate-400">{{ __('police.my_reports.linked_to_account') }}</small>
        </article>

        <article class="pc-dash-kpi">
            <div class="pc-dash-kpi__header">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('navigation.dashboard_my_community_issues') }}</span>
                <div class="pc-dash-kpi__icon bg-blue-50 text-blue-700">
                    <x-icon name="clipboard-list" class="h-5 w-5" />
                </div>
            </div>
            <strong class="text-slate-900">{{ \App\Models\PoliceReport::where('user_id', $user?->id)->where('report_type', \App\Models\PoliceReport::REPORT_TYPE_COMMUNITY)->count() }}</strong>
            <span>{{ __('police.my_reports.municipal_reports') }}</span>
            <small class="text-slate-400">{{ __('police.my_reports.civic_concerns') }}</small>
        </article>

        <article class="pc-dash-kpi">
            <div class="pc-dash-kpi__header">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('navigation.dashboard_volunteering_badges') }}</span>
                <div class="pc-dash-kpi__icon bg-emerald-50 text-emerald-600">
                    <x-icon name="heart-handshake" class="h-5 w-5" />
                </div>
            </div>
            <strong class="text-emerald-950">{{ $user?->volunteerRegistrations()->count() ?? 0 }}</strong>
            <span>{{ __('police.my_reports.activities_registered') }}</span>
            <small class="text-slate-400">{{ __('police.my_reports.volunteer_participation') }}</small>
        </article>

        <article class="pc-dash-kpi">
            <div class="pc-dash-kpi__header">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('navigation.notifications') }}</span>
                <div class="pc-dash-kpi__icon bg-amber-50 text-amber-600">
                    <x-icon name="bell" class="h-5 w-5" />
                </div>
            </div>
            <strong class="text-amber-950">{{ $user?->unreadNotifications()->count() ?? 0 }}</strong>
            <span>{{ __('police.my_reports.unread_alerts') }}</span>
            <small class="text-slate-400">{{ __('police.my_reports.status_updates_announcements') }}</small>
        </article>
    </section>

    <!-- Citizen Navigation Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
        <a href="{{ route('police.reports.index') }}" class="px-4 py-2 rounded-lg text-xs font-bold bg-[var(--pc-brand-primary)] text-white shadow-sm flex items-center gap-2">
            <x-icon name="shield" class="h-3.5 w-3.5" />
            <span>{{ __('police.title') }}</span>
        </a>
        <a href="{{ route('community.reports.index') }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 flex items-center gap-2">
            <x-icon name="clipboard-list" class="h-3.5 w-3.5" />
            <span>{{ __('navigation.dashboard_my_community_issues') }}</span>
        </a>
        <a href="{{ route('volunteering.dashboard') }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 flex items-center gap-2">
            <x-icon name="heart-handshake" class="h-3.5 w-3.5" />
            <span>{{ __('navigation.dashboard_volunteering_badges') }}</span>
        </a>
        <a href="{{ route('notifications.index') }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 flex items-center gap-2">
            <x-icon name="bell" class="h-3.5 w-3.5" />
            <span>{{ __('navigation.notifications') }}</span>
        </a>
    </div>

    <!-- Filter Card -->
    <section class="pc-card pc-card--padding-md">
        <form method="GET" action="{{ route('police.reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end" aria-label="{{ __('police.my_reports.title') }}">
            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('search.query_label') }}</label>
                <input class="pc-input !min-h-[2.6rem]" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('search.placeholder') }}" maxlength="100">
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('search.reference') }}</label>
                <input class="pc-input !min-h-[2.6rem]" type="search" name="reference" value="{{ request('reference') }}" placeholder="e.g. PC-2026-..." maxlength="32">
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('search.category') }}</label>
                <select class="pc-input pc-select !min-h-[2.6rem]" name="category">
                    <option value="">{{ __('search.all') }}</option>
                    @foreach (\App\Models\PoliceReport::CATEGORIES as $category)
                        <option value="{{ $category }}" @selected(request('category') === $category)>{{ __('police.categories.'.$category) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('search.status') }}</label>
                <select class="pc-input pc-select !min-h-[2.6rem]" name="status">
                    <option value="">{{ __('search.all') }}</option>
                    @foreach (array_diff(\App\Models\PoliceReport::STATUSES, [\App\Models\PoliceReport::STATUS_INVALID]) as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status === \App\Models\PoliceReport::STATUS_INVALID ? __('report_moderation.invalid_status') : __('police.status.'.$status) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button class="pc-btn pc-btn--primary !min-h-[2.6rem] w-full text-xs" type="submit">{{ __('search.apply') }}</button>
                <a class="pc-btn pc-btn--outline !min-h-[2.6rem] text-xs px-3 text-slate-500" href="{{ route('police.reports.index') }}">{{ __('search.clear') }}</a>
            </div>
        </form>
    </section>

    <!-- Reports List Section -->
    <section class="pc-card pc-card--padding-lg space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">{{ __('police.my_reports.my_submitted_incidents') }}</h2>
                <p class="text-xs text-slate-500 m-0">{{ __('police.my_reports.account_only_visibility') }}</p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700">
                {{ __('police.my_reports.report_count', ['count' => $reports->total()]) }}
            </span>
        </div>

        @if ($reports->isEmpty())
            <div class="text-center py-12 px-4 space-y-3">
                <div class="w-12 h-12 rounded-full bg-blue-50 text-[var(--pc-brand-primary)] flex items-center justify-center mx-auto">
                    <x-icon name="shield" class="h-6 w-6" />
                </div>
                <h3 class="text-base font-bold text-slate-900 m-0">{{ __('police.my_reports.empty_title') }}</h3>
                <p class="text-xs text-slate-500 max-w-sm mx-auto">{{ __('police.my_reports.empty_description') }}</p>
                <div class="pt-2">
                    <a href="{{ route('police.reports.create') }}" class="pc-btn pc-btn--primary">
                        <x-icon name="plus" class="h-4 w-4" />
                        <span>{{ __('police.landing.submit_cta') }}</span>
                    </a>
                </div>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($reports as $report)
                    <article class="pc-report-history-card p-4 rounded-xl border border-slate-200/90 hover:border-[var(--pc-brand-blue-500)] bg-white transition-all gap-4">
                        <div class="pc-report-history-card__main space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-mono font-bold text-[var(--pc-brand-primary)] bg-blue-50 px-2.5 py-0.5 rounded border border-blue-200">
                                    {{ $report->reference }}
                                </span>
                                <span class="text-slate-400">·</span>
                                <span class="text-slate-500">
                                    {{ $report->created_at->format('M j, Y H:i') }}
                                </span>
                                <span class="text-slate-400">·</span>
                                <span class="font-semibold text-slate-700">
                                    {{ __('police.categories.'.$report->category) }}
                                </span>
                            </div>
                            <h3 class="pc-report-history-card__title text-base font-bold text-slate-900 m-0">
                                <a href="{{ route('police.reports.show', ['report' => $report->reference]) }}" class="hover:text-[var(--pc-brand-primary)] text-slate-900 no-underline">
                                    {{ $report->title }}
                                </a>
                            </h3>
                            <p class="pc-report-history-card__description text-xs text-slate-500 m-0">
                                {{ $report->description }}
                            </p>
                        </div>

                        <div class="pc-report-history-card__actions flex items-center gap-3">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[var(--pc-brand-primary)] border border-blue-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-[var(--pc-brand-primary)]"></span>
                                {{ $report->status === \App\Models\PoliceReport::STATUS_INVALID ? __('report_moderation.invalid_status') : __('police.status.'.$report->status) }}
                            </span>
                            <a href="{{ route('police.reports.show', ['report' => $report->reference]) }}" class="pc-btn pc-btn--primary !min-h-[2.2rem] !py-1 !px-3 text-xs">
                                <span>{{ __('police.my_reports.track_details') }}</span>
                                <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $reports->links() }}
            </div>
        @endif
    </section>
</x-layouts.dashboard>
