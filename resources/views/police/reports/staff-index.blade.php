<x-layouts.dashboard :title="__('police.staff_inbox.title')" current="police.staff.reports.index">
    <!-- Header Banner -->
    <section class="pc-dash-banner">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold tracking-wider uppercase bg-[var(--pc-brand-accent)]/20 text-[var(--pc-brand-accent)] border border-[var(--pc-brand-accent)]/30">
                    <x-icon name="shield" class="h-3 w-3" />
                    Kosovo Police Operations
                </span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    Restricted Access
                </span>
            </div>
            <h1>{{ __('police.staff_inbox.title') }}</h1>
            <p>{{ __('police.staff_inbox.description') }} Official police case management console for verifying, triaging, and documenting civilian and anonymous incident reports.</p>
        </div>
        <div class="pc-dash-banner-actions">
            <a class="pc-btn pc-btn--primary" href="{{ route('police.reports.create') }}">
                <x-icon name="plus" class="h-4 w-4" />
                <span>File Internal Report</span>
            </a>
            <a class="pc-btn pc-btn--outline" href="{{ route('police.reports.track') }}">
                <x-icon name="search" class="h-4 w-4" />
                <span>Track Reference</span>
            </a>
            @if (auth()->user()->role === 'police_admin')
                <a class="pc-btn pc-btn--outline" href="{{ route('police.staff.reports.invalidated.index') }}">{{ __('report_moderation.archive_title') }}</a>
            @endif
        </div>
    </section>

    <!-- Filter Card -->
    <section class="pc-card pc-card--padding-md">
        <form method="GET" action="{{ route('police.staff.reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end" aria-label="{{ __('police.staff_inbox.title') }}">
            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('search.query_label') }}</label>
                <input class="pc-input !min-h-[2.6rem]" type="search" name="q" value="{{ request('q') }}" placeholder="Search narrative..." maxlength="100">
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
                <a class="pc-btn pc-btn--outline !min-h-[2.6rem] text-xs px-3 text-slate-500" href="{{ route('police.staff.reports.index') }}">{{ __('search.clear') }}</a>
            </div>
        </form>
    </section>

    <!-- Reports Queue -->
    <section class="pc-card pc-card--padding-lg space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">Operational Incident Queue</h2>
                <p class="text-xs text-slate-500 m-0">Confidential cases assigned to Kosovo Police operations units.</p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700">
                {{ $reports->total() }} cases
            </span>
        </div>

        @if ($reports->isEmpty())
            <div class="text-center py-12 text-slate-400">
                <x-icon name="shield" class="h-10 w-10 mx-auto mb-2 opacity-40" />
                <p class="font-bold text-slate-700 text-sm">{{ __('police.staff_inbox.empty_title') }}</p>
                <p class="text-xs text-slate-400 mt-1">{{ __('police.staff_inbox.empty_description') }}</p>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($reports as $report)
                    <article class="p-4 rounded-xl border border-slate-200/90 hover:border-[var(--pc-brand-blue-500)] bg-white transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1.5 min-w-0">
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
                                @if ($report->is_anonymous)
                                    <span class="inline-flex items-center px-2 py-0.2 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        {{ __('police.staff_inbox.anonymous') }}
                                    </span>
                                @endif
                            </div>
                            <h3 class="text-base font-bold text-slate-900 m-0">
                                <a href="{{ route('police.reports.show', ['report' => $report->reference]) }}" class="hover:text-[var(--pc-brand-primary)] text-slate-900 no-underline">
                                    {{ $report->title }}
                                </a>
                            </h3>
                            <p class="text-xs text-slate-500 line-clamp-1 m-0">
                                {{ Str::limit($report->description, 160) }}
                            </p>
                        </div>

                        <div class="flex items-center gap-3 shrink-0 self-end sm:self-center">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[var(--pc-brand-primary)] border border-blue-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-[var(--pc-brand-primary)]"></span>
                                {{ $report->status === \App\Models\PoliceReport::STATUS_INVALID ? __('report_moderation.invalid_status') : __('police.status.'.$report->status) }}
                            </span>
                            <a href="{{ route('police.reports.show', ['report' => $report->reference]) }}" class="pc-btn pc-btn--primary !min-h-[2.2rem] !py-1 !px-3 text-xs">
                                <span>{{ __('police.staff_inbox.open') }}</span>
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
