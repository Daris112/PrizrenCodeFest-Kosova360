<x-layouts.dashboard :title="__('municipal.dashboard.title')" current="municipal.dashboard">
    @if ($municipality)
        <!-- Municipal Command Banner -->
        <section class="pc-dash-banner">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold tracking-wider uppercase bg-[var(--pc-brand-accent)]/20 text-[var(--pc-brand-accent)] border border-[var(--pc-brand-accent)]/30">
                        <x-icon name="building" class="h-3 w-3" />
                        {{ $municipality->code }} · {{ __('municipal.dashboard.identification') }}
                    </span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        {{ __('municipal_copy.authorized_operations') }}
                    </span>
                </div>
                <h1>{{ $municipality->nameFor(app()->getLocale()) }}</h1>
                <p>{{ __('municipal.dashboard.welcome') }} — {{ __('municipal_copy.welcome_description') }}</p>
            </div>
            <div class="pc-dash-banner-actions">
                <a class="pc-btn pc-btn--primary" href="{{ route('community.staff.reports.index') }}">
                    <x-icon name="clipboard-list" class="h-4 w-4" />
                    <span>{{ __('municipal.dashboard.manage_reports') }}</span>
                </a>
                <a class="pc-btn pc-btn--outline" href="{{ route('community.announcements.create') }}">
                    <x-icon name="plus" class="h-4 w-4" />
                    <span>{{ __('municipal.dashboard.create_announcement') }}</span>
                </a>
            </div>
        </section>

        <!-- 4-Column Balanced KPI Grid -->
        <section class="pc-dash-grid-4" aria-label="{{ __('municipal_copy.key_indicators') }}">
            <article class="pc-dash-kpi">
                <div class="pc-dash-kpi__header">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('municipal.dashboard.reports_total') }}</span>
                    <div class="pc-dash-kpi__icon bg-blue-50 text-[var(--pc-brand-primary)]">
                        <x-icon name="clipboard-list" class="h-5 w-5" />
                    </div>
                </div>
                <strong>{{ number_format($stats['reports_total']) }}</strong>
                <span>{{ __('municipal_copy.registered_issues') }}</span>
                <small class="text-slate-400">{{ __('municipal_copy.total_community_reports') }}</small>
            </article>

            <article class="pc-dash-kpi">
                <div class="pc-dash-kpi__header">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('municipal.dashboard.reports_new') }}</span>
                    <div class="pc-dash-kpi__icon bg-amber-50 text-amber-600">
                        <x-icon name="clock" class="h-5 w-5" />
                    </div>
                </div>
                <strong class="text-amber-950">{{ number_format($stats['reports_new']) }}</strong>
                <span>{{ __('municipal_copy.pending_triage') }}</span>
                <small class="text-slate-400">{{ __('municipal_copy.needs_review_assignment') }}</small>
            </article>

            <article class="pc-dash-kpi">
                <div class="pc-dash-kpi__header">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('municipal.dashboard.reports_processing') }}</span>
                    <div class="pc-dash-kpi__icon bg-sky-50 text-sky-600">
                        <x-icon name="road" class="h-5 w-5" />
                    </div>
                </div>
                <strong class="text-sky-950">{{ number_format($stats['reports_processing']) }}</strong>
                <span>{{ __('municipal_copy.resolution_workflow') }}</span>
            </article>

            <article class="pc-dash-kpi">
                <div class="pc-dash-kpi__header">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('municipal.dashboard.reports_resolved') }}</span>
                    <div class="pc-dash-kpi__icon bg-emerald-50 text-emerald-600">
                        <x-icon name="check" class="h-5 w-5" />
                    </div>
                </div>
                <strong class="text-emerald-950">{{ number_format($stats['reports_resolved']) }}</strong>
                <span>{{ __('municipal_copy.completed') }}</span>
                <small class="text-slate-400">{{ __('municipal_copy.fixed_verified') }}</small>
            </article>
        </section>

        <!-- Main Workspace Grid: Pipeline + Management Hub -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Left Column: Resolution Pipeline & Management Cards -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Report Resolution Pipeline Card -->
                <article class="pc-card pc-card--padding-lg">
                    <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
                        <div>
                            <p class="pc-eyebrow">{{ __('municipal_copy.work_order_pipeline') }}</p>
                            <h2 class="text-xl font-bold text-[var(--pc-brand-dark)]">{{ __('municipal.dashboard.report_status') }}</h2>
                        </div>
                        @php
                            $resolutionRate = $stats['reports_total'] > 0 ? round(($stats['reports_resolved'] / $stats['reports_total']) * 100) : 100;
                        @endphp
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            {{ $resolutionRate }}% {{ __('municipal_copy.resolution_rate') }}
                        </span>
                    </div>

                    @php($reportScale = max(1, $stats['reports_total']))
                    <div class="space-y-4">
                        <div>
                            <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1.5">
                                <span>{{ __('municipal.dashboard.reports_new') }}</span>
                                <span class="tabular-nums font-bold">{{ number_format($stats['reports_new']) }}</span>
                            </div>
                            <div class="h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="bg-amber-500 h-full rounded-full transition-all duration-500" style="width: {{ ($stats['reports_new'] / $reportScale) * 100 }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1.5">
                                <span>{{ __('municipal.dashboard.reports_processing') }}</span>
                                <span class="tabular-nums font-bold">{{ number_format($stats['reports_processing']) }}</span>
                            </div>
                            <div class="h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="bg-[var(--pc-brand-blue-500)] h-full rounded-full transition-all duration-500" style="width: {{ ($stats['reports_processing'] / $reportScale) * 100 }}%"></div>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1.5">
                                <span>{{ __('municipal.dashboard.reports_resolved') }}</span>
                                <span class="tabular-nums font-bold">{{ number_format($stats['reports_resolved']) }}</span>
                            </div>
                            <div class="h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="bg-emerald-500 h-full rounded-full transition-all duration-500" style="width: {{ ($stats['reports_resolved'] / $reportScale) * 100 }}%"></div>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- Management Operations Hub Grid -->
                <article class="pc-card pc-card--padding-lg">
                    <div class="pb-4 mb-4 border-b border-slate-100">
                        <p class="pc-eyebrow">{{ __('municipal_copy.operational_tools') }}</p>
                        <h2 class="text-xl font-bold text-[var(--pc-brand-dark)]">{{ __('municipal.dashboard.overview') }}</h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <a href="{{ route('community.staff.reports.index') }}" class="p-4 rounded-xl border border-slate-200 hover:border-[var(--pc-brand-blue-500)] hover:bg-blue-50/40 transition-all flex items-start gap-3.5 group">
                            <div class="w-10 h-10 rounded-lg bg-blue-100 text-[var(--pc-brand-primary)] flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                <x-icon name="clipboard-list" class="h-5 w-5" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 group-hover:text-[var(--pc-brand-primary)] m-0">{{ __('municipal.dashboard.manage_reports') }}</h3>
                                <p class="text-xs text-slate-500 m-0 mt-0.5">{{ __('municipal_copy.reports_count', ['count' => number_format($stats['reports_total'])]) }}</p>
                            </div>
                        </a>

                        <a href="{{ route('community.announcements.manage') }}" class="p-4 rounded-xl border border-slate-200 hover:border-[var(--pc-brand-blue-500)] hover:bg-blue-50/40 transition-all flex items-start gap-3.5 group">
                            <div class="w-10 h-10 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                <x-icon name="bell" class="h-5 w-5" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 group-hover:text-[var(--pc-brand-primary)] m-0">{{ __('municipal.dashboard.manage_announcements') }}</h3>
                                <p class="text-xs text-slate-500 m-0 mt-0.5">{{ __('municipal_copy.published_count', ['count' => number_format($stats['announcements_published'])]) }}</p>
                            </div>
                        </a>

                        @if ($isMunicipalAdmin || auth()->user()->role === 'super_admin')
                            <a href="{{ route('projects.review.queue') }}" class="p-4 rounded-xl border border-slate-200 hover:border-[var(--pc-brand-blue-500)] hover:bg-blue-50/40 transition-all flex items-start gap-3.5 group">
                                <div class="w-10 h-10 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                    <x-icon name="lightbulb" class="h-5 w-5" />
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900 group-hover:text-[var(--pc-brand-primary)] m-0">{{ __('municipal.dashboard.manage_projects') }}</h3>
                                    <p class="text-xs text-slate-500 m-0 mt-0.5">{{ __('municipal_copy.ongoing_count', ['count' => number_format($stats['projects_ongoing'])]) }}</p>
                                </div>
                            </a>
                        @endif

                        <a href="{{ route('volunteering.organizer') }}" class="p-4 rounded-xl border border-slate-200 hover:border-[var(--pc-brand-blue-500)] hover:bg-blue-50/40 transition-all flex items-start gap-3.5 group">
                            <div class="w-10 h-10 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform">
                                <x-icon name="heart-handshake" class="h-5 w-5" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 group-hover:text-[var(--pc-brand-primary)] m-0">{{ __('municipal.dashboard.manage_activities') }}</h3>
                                <p class="text-xs text-slate-500 m-0 mt-0.5">{{ __('municipal_copy.active_drives_count', ['count' => number_format($stats['activities_active'])]) }}</p>
                            </div>
                        </a>

                    </div>
                </article>
            </div>

            <!-- Right Column: Recent Activity & Staff -->
            <div class="lg:col-span-5 space-y-6">
                <!-- Recent Municipal Activity Card -->
                <article class="pc-card pc-card--padding-lg">
                    <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
                        <div>
                            <p class="pc-eyebrow">{{ __('municipal_copy.real_time_audit') }}</p>
                            <h2 class="text-xl font-bold text-[var(--pc-brand-dark)]">{{ __('municipal.dashboard.recent_activity') }}</h2>
                        </div>
                    </div>

                    @if ($recentActivity->isEmpty())
                        <div class="text-center py-8 text-slate-400 text-xs">
                            <x-icon name="clock" class="h-8 w-8 mx-auto mb-2 opacity-40" />
                            <p>{{ __('municipal.dashboard.no_recent_activity') }}</p>
                        </div>
                    @else
                        <div class="space-y-3.5 max-h-[22rem] overflow-y-auto pr-1">
                            @foreach ($recentActivity->take(6) as $entry)
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-xs space-y-1">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-slate-900">{{ $entry['title'] }}</span>
                                        <span class="text-[11px] text-slate-400">{{ $entry['created_at']->diffForHumans() }}</span>
                                    </div>
                                    <p class="text-slate-600 m-0">{{ $entry['detail'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </article>

            </div>
        </div>

    @else
        <!-- Super Admin selecting municipality -->
        <section class="pc-card pc-card--padding-lg max-w-xl mx-auto my-12 text-center space-y-4">
            <x-icon name="building" class="h-12 w-12 mx-auto text-[var(--pc-brand-primary)]" />
            <h1 class="text-2xl font-bold text-slate-900">{{ __('municipal.dashboard.title') }}</h1>
            <p class="text-sm text-slate-600">{{ __('municipal.dashboard.choose_municipality') }}</p>
            <form method="GET" action="{{ route('municipal.dashboard') }}" class="space-y-4 pt-2">
                <select name="municipality_id" class="pc-input pc-select" required>
                    <option value="">{{ __('municipal.dashboard.choose_municipality') }}</option>
                    @foreach (\App\Models\Municipality::query()->where('is_active', true)->orderBy('name_en')->get() as $option)
                        <option value="{{ $option->id }}">{{ $option->nameFor(app()->getLocale()) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="pc-btn pc-btn--primary w-full">{{ __('municipal.dashboard.overview') }}</button>
            </form>
        </section>
    @endif
</x-layouts.dashboard>
