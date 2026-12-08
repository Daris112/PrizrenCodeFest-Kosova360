<x-layouts.dashboard :title="__('community.staff.title')" current="community.staff.reports.index">
    <!-- Header Banner -->
    <section class="pc-dash-banner">
        <div>
            <p class="pc-eyebrow text-[var(--pc-brand-accent)]">{{ __('community_ui.operations') }}</p>
            <h1>{{ __('community.staff.title') }}</h1>
            <p>{{ __('community_ui.staff_intro') }}</p>
        </div>
        <div class="pc-dash-banner-actions">
            <a class="pc-btn pc-btn--outline" href="{{ route('municipal.dashboard') }}">
                <x-icon name="chart" class="h-4 w-4" />
                <span>{{ __('community_ui.municipal_dashboard') }}</span>
            </a>
            @if (auth()->user()->role === 'municipal_admin')
                <a class="pc-btn pc-btn--outline" href="{{ route('community.staff.reports.invalidated.index') }}">{{ __('report_moderation.archive_title') }}</a>
            @endif
        </div>
    </section>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    <!-- Filter Card -->
    <section class="pc-card pc-card--padding-md">
        <form method="GET" action="{{ route('community.staff.reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end" aria-label="{{ __('community_ui.filter_reports') }}">
            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('search.query_label') }}</label>
                <input class="pc-input !min-h-[2.6rem]" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('community_ui.keywords') }}" maxlength="100">
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('search.reference') }}</label>
                <input class="pc-input !min-h-[2.6rem]" type="search" name="reference" value="{{ $filters['reference'] ?? '' }}" placeholder="{{ __('community_ui.reference_example') }}" maxlength="32">
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('community_report.staff.locality') }}</label>
                <input class="pc-input !min-h-[2.6rem]" type="search" name="locality" value="{{ $filters['locality'] ?? '' }}" placeholder="{{ __('community_ui.locality_name') }}" maxlength="100">
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('community_report.staff.subcategory') }}</label>
                <select class="pc-input pc-select !min-h-[2.6rem]" name="subcategory">
                    <option value="">{{ __('search.all') }}</option>
                    @foreach ($subcategoryOptions as $subcategory)
                        <option value="{{ $subcategory }}" @selected(($filters['subcategory'] ?? '') === $subcategory)>{{ __('community_report.subcategories.'.$subcategory) }}</option>
                    @endforeach
                </select>
            </div>

            @if (auth()->user()->role === 'super_admin')
                <div class="pc-field">
                    <label class="pc-label text-xs">{{ __('community.filters.municipality') }}</label>
                    <select class="pc-input pc-select !min-h-[2.6rem]" name="municipality">
                        <option value="">{{ __('search.all') }}</option>
                        @foreach ($municipalities as $municipality)
                            <option value="{{ $municipality->id }}" @selected((int) ($filters['municipality'] ?? 0) === $municipality->id)>
                                {{ $municipality->nameFor(app()->getLocale()) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('search.category') }}</label>
                <select class="pc-input pc-select !min-h-[2.6rem]" name="category">
                    <option value="">{{ __('search.all') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) ($filters['category'] ?? 0) === $category->id)>
                            {{ $category->nameFor(app()->getLocale()) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('search.status') }}</label>
                <select class="pc-input pc-select !min-h-[2.6rem]" name="status">
                    <option value="">{{ __('search.all') }}</option>
                    @foreach (\App\Models\PoliceReport::COMMUNITY_STATUSES as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>
                            {{ __('community.status.'.$status) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('duplicate_intelligence.filter_duplicate_status') }}</label>
                <select class="pc-input pc-select !min-h-[2.6rem]" name="duplicate_status">
                    <option value="">{{ __('search.all') }}</option>
                    <option value="possible" @selected(($filters['duplicate_status'] ?? '') === 'possible')>{{ __('duplicate_intelligence.filter_possible') }}</option>
                    <option value="confirmed" @selected(($filters['duplicate_status'] ?? '') === 'confirmed')>{{ __('duplicate_intelligence.filter_confirmed') }}</option>
                    <option value="not_duplicate" @selected(($filters['duplicate_status'] ?? '') === 'not_duplicate')>{{ __('duplicate_intelligence.filter_not_duplicate') }}</option>
                    <option value="already_addressed" @selected(($filters['duplicate_status'] ?? '') === 'already_addressed')>{{ __('duplicate_intelligence.filter_addressed') }}</option>
                </select>
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('community.staff.department') }}</label>
                <input class="pc-input !min-h-[2.6rem]" type="search" name="department" value="{{ $filters['department'] ?? '' }}" placeholder="{{ __('community.staff.department_placeholder') }}" maxlength="160">
            </div>

            <div class="flex items-center gap-2">
                <button class="pc-btn pc-btn--primary !min-h-[2.6rem] w-full text-xs" type="submit">{{ __('search.apply') }}</button>
                <a class="pc-btn pc-btn--outline !min-h-[2.6rem] text-xs px-3 text-slate-500" href="{{ route('community.staff.reports.index') }}">{{ __('search.clear') }}</a>
            </div>
        </form>
    </section>

    <section class="pc-card pc-card--padding-md" aria-labelledby="community-category-statistics">
        <h2 id="community-category-statistics" class="text-base font-bold text-[var(--pc-brand-dark)]">{{ __('community_report.staff.category_statistics') }}</h2>
        <div class="mt-3 flex flex-wrap gap-2">
            @forelse ($categoryStatistics as $statistic)
                <span class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs text-slate-700">{{ $statistic->communityCategory?->nameFor(app()->getLocale()) }}: <strong>{{ $statistic->report_count }}</strong></span>
            @empty
                <p class="text-sm text-slate-500">{{ __('community_report.staff.no_statistics') }}</p>
            @endforelse
        </div>
    </section>

    <!-- Reports Queue List -->
    <section class="pc-card pc-card--padding-lg space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">{{ __('community_ui.work_orders') }}</h2>
                <p class="text-xs text-slate-500 m-0">{{ __('community_ui.work_orders_intro') }}</p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700">
                {{ __('community_ui.report_count', ['count' => $reports->total()]) }}
            </span>
        </div>

        <div class="space-y-3">
            @forelse ($reports as $report)
                <article class="p-4 rounded-xl border border-slate-200/90 hover:border-[var(--pc-brand-blue-500)] bg-white transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="font-mono font-bold text-[var(--pc-brand-primary)] bg-blue-50 px-2 py-0.5 rounded border border-blue-200">
                                {{ $report->reference }}
                            </span>
                            <span class="text-slate-400">·</span>
                            <span class="font-semibold text-slate-700">
                                {{ $report->municipalityDisplayNameFor(app()->getLocale()) }}
                            </span>
                            <span class="text-slate-400">·</span>
                            <span class="text-slate-500">
                                {{ $report->created_at->format('M j, Y H:i') }}
                            </span>
                        </div>
                        <h3 class="text-base font-bold text-slate-900 m-0">
                            <a href="{{ route('community.reports.show', $report) }}" class="hover:text-[var(--pc-brand-primary)] text-slate-900 no-underline">
                                {{ $report->display_translations['title'] ?? $report->title }}
                            </a>
                        </h3>
                        @if (isset($report->display_translations['title']))
                            <span class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-800">{{ __('language_intelligence.translated') }} · {{ strtoupper(app()->getLocale()) }}</span>
                            <details class="text-xs"><summary class="w-fit cursor-pointer font-semibold text-[var(--pc-brand-primary)] underline">{{ __('language_intelligence.view_original') }}</summary><p class="mt-1">{{ $report->title }}</p></details>
                        @elseif ($report->community_original_locale === null || $report->community_original_locale !== app()->getLocale())
                            <span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-600" role="note">{{ $report->community_original_locale === null ? __('community_ui.original_content_unknown') : __('community_ui.original_content', ['locale' => strtoupper($report->community_original_locale)]) }}</span>
                        @endif
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                            <span class="inline-flex items-center gap-1 font-medium text-slate-700">
                                <x-icon name="map-pin" class="h-3.5 w-3.5 text-slate-400" />
                                {{ $report->communityCategory?->nameFor(app()->getLocale()) }} @if ($report->community_subcategory) · {{ __('community_report.subcategories.'.$report->community_subcategory) }} @endif
                            </span>
                            @if ($report->assigned_to_name || $report->assignedTo || $report->municipal_department_name || $report->municipalDepartment)
                                <span class="text-slate-400">|</span>
                                <span class="text-slate-600">
                                    @if ($report->municipal_department_name || $report->municipalDepartment){{ __('community.staff.department') }}: <strong class="text-slate-800">{{ $report->municipal_department_name ?? $report->municipalDepartment?->name }}</strong>@endif
                                    @if ($report->assigned_to_name || $report->assignedTo){{ __('community.staff.assigned_to') }}: <strong class="text-slate-800">{{ $report->assigned_to_name ?? $report->assignedTo?->name }}</strong>@endif
                                </span>
                            @endif
                            @if ($report->locality_text || $report->locality)
                                <span class="text-slate-400">|</span>
                                <span class="text-slate-600">{{ $report->locality_text ?: $report->locality->name }}</span>
                            @endif
                            @if ($report->street_name)
                                <span class="text-slate-400">|</span>
                                <span class="text-slate-600">{{ $report->street_name }}</span>
                            @endif
                        </div>
                        @php
                            $duplicateStates = $report->duplicateMatches->merge($report->duplicateMatchesAsCandidate)->pluck('review_status')->unique();
                        @endphp
                        @if ($duplicateStates->isNotEmpty())
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($duplicateStates as $duplicateState)
                                    <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-900">{{ __('duplicate_intelligence.review_states.'.$duplicateState) }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center gap-3 shrink-0 self-end sm:self-center">
                        @php
                            $statusMap = [
                                'submitted' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-800', 'border' => 'border-amber-200'],
                                'in_review' => ['bg' => 'bg-blue-50', 'text' => 'text-blue-800', 'border' => 'border-blue-200'],
                                'in_progress' => ['bg' => 'bg-sky-50', 'text' => 'text-sky-800', 'border' => 'border-sky-200'],
                                'resolved' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-800', 'border' => 'border-emerald-200'],
                                'closed' => ['bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'border' => 'border-slate-200'],
                            ];
                            $statusStyle = $statusMap[$report->status] ?? ['bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'border' => 'border-slate-200'];
                        @endphp
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $statusStyle['bg'] }} {{ $statusStyle['text'] }} {{ $statusStyle['border'] }}">
                            {{ __('community.status.'.$report->status) }}
                        </span>
                        <a href="{{ route('community.reports.show', $report) }}" class="pc-btn pc-btn--primary !min-h-[2.2rem] !py-1 !px-3 text-xs">
                            <span>{{ __('community.reports.details') }}</span>
                            <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
                        </a>
                    </div>
                </article>
            @empty
                <div class="text-center py-12 text-slate-400">
                    <x-icon name="clipboard-list" class="h-10 w-10 mx-auto mb-3 opacity-40" />
                    <p class="font-bold text-slate-700 text-sm">{{ __('community.staff.empty') }}</p>
                    <p class="text-xs text-slate-400 mt-1">{{ __('community_ui.empty_staff') }}</p>
                </div>
            @endforelse
        </div>

        @if ($reports->isNotEmpty())
            <div class="mt-6">
                {{ $reports->links() }}
            </div>
        @endif
    </section>
</x-layouts.dashboard>
