<x-layouts.dashboard :title="__('community.reports.mine')" current="community.reports.index">
    @php
        $user = auth()->user();
        $municipality = $user?->municipality;
    @endphp

    <!-- Welcome Banner -->
    <section class="pc-dash-banner">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold tracking-wider uppercase bg-[var(--pc-brand-accent)]/20 text-[var(--pc-brand-accent)] border border-[var(--pc-brand-accent)]/30">
                    <x-icon name="clipboard-list" class="h-3 w-3" />
                    {{ __('community_ui.hub') }}
                </span>
                @if ($municipality)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-500/20 text-blue-200 border border-blue-500/30">
                        <x-icon name="map-pin" class="h-3 w-3" />
                        {{ $municipality->nameFor(app()->getLocale()) }}
                    </span>
                @endif
            </div>
            <h1>{{ __('community.reports.mine') }}</h1>
            <p>{{ __('community_ui.reports_intro') }}</p>
        </div>
        <div class="pc-dash-banner-actions">
            <a class="pc-btn pc-btn--primary" href="{{ route('community.reports.create') }}">
                <x-icon name="plus" class="h-4 w-4" />
                <span>{{ __('community.report_issue') }}</span>
            </a>
            <a class="pc-btn pc-btn--outline" href="{{ route('community.index') }}">
                <x-icon name="arrow-up-right" class="h-4 w-4" />
                <span>{{ __('community_ui.portal') }}</span>
            </a>
        </div>
    </section>

    <!-- Citizen Navigation Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
        <a href="{{ route('police.reports.index') }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 flex items-center gap-2">
            <x-icon name="shield" class="h-3.5 w-3.5" />
            <span>{{ __('community_ui.police_reports') }}</span>
        </a>
        <a href="{{ route('community.reports.index') }}" class="px-4 py-2 rounded-lg text-xs font-bold bg-[var(--pc-brand-primary)] text-white shadow-sm flex items-center gap-2">
            <x-icon name="clipboard-list" class="h-3.5 w-3.5" />
            <span>{{ __('community_ui.my_issues') }}</span>
        </a>
        <a href="{{ route('volunteering.dashboard') }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 flex items-center gap-2">
            <x-icon name="heart-handshake" class="h-3.5 w-3.5" />
            <span>{{ __('community_ui.volunteering') }}</span>
        </a>
        <a href="{{ route('notifications.index') }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 flex items-center gap-2">
            <x-icon name="bell" class="h-3.5 w-3.5" />
            <span>{{ __('community_ui.notifications') }}</span>
        </a>
    </div>

    <!-- Filter Card -->
    <section class="pc-card pc-card--padding-md">
        <form method="GET" action="{{ route('community.reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end" aria-label="{{ __('community_ui.filter_my_reports') }}">
            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('search.query_label') }}</label>
                <input class="pc-input !min-h-[2.6rem]" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('community_ui.keywords') }}" maxlength="100">
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('search.reference') }}</label>
                <input class="pc-input !min-h-[2.6rem]" type="search" name="reference" value="{{ $filters['reference'] ?? '' }}" placeholder="{{ __('community_ui.reference_code') }}" maxlength="32">
            </div>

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
                <label class="pc-label text-xs">{{ __('community_report.staff.subcategory') }}</label>
                <select class="pc-input pc-select !min-h-[2.6rem]" name="subcategory">
                    <option value="">{{ __('search.all') }}</option>
                    @foreach ($subcategoryOptions as $subcategory)
                        <option value="{{ $subcategory }}" @selected(($filters['subcategory'] ?? '') === $subcategory)>{{ __('community_report.subcategories.'.$subcategory) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="pc-field">
                <label class="pc-label text-xs">{{ __('search.status') }}</label>
                <select class="pc-input pc-select !min-h-[2.6rem]" name="status">
                    <option value="">{{ __('search.all') }}</option>
                    @foreach (array_diff(\App\Models\PoliceReport::COMMUNITY_STATUSES, [\App\Models\PoliceReport::COMMUNITY_STATUS_INVALID]) as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>
                            {{ $status === \App\Models\PoliceReport::COMMUNITY_STATUS_INVALID ? __('report_moderation.invalid_status') : __('community.status.'.$status) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-4 flex justify-end gap-2 pt-1">
                <button class="pc-btn pc-btn--primary !min-h-[2.4rem] text-xs px-4" type="submit">{{ __('search.apply') }}</button>
                <a class="pc-btn pc-btn--outline !min-h-[2.4rem] text-xs px-3 text-slate-500" href="{{ route('community.reports.index') }}">{{ __('search.clear') }}</a>
            </div>
        </form>
    </section>

    <!-- Reports List Section -->
    <section class="pc-card pc-card--padding-lg space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">{{ __('community_ui.my_issues') }}</h2>
                <p class="text-xs text-slate-500 m-0">{{ __('community_ui.review_updates') }}</p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700">
                {{ __('community_ui.report_count', ['count' => $reports->total()]) }}
            </span>
        </div>

        @if ($reports->isEmpty())
            <div class="text-center py-12 px-4 space-y-3">
                <div class="w-12 h-12 rounded-full bg-blue-50 text-blue-700 flex items-center justify-center mx-auto">
                    <x-icon name="map-pin" class="h-6 w-6" />
                </div>
                <h3 class="text-base font-bold text-slate-900 m-0">{{ __('community.reports.empty') }}</h3>
                <p class="text-xs text-slate-500 max-w-sm mx-auto">{{ __('community.form.privacy') }}</p>
                <div class="pt-2">
                    <a href="{{ route('community.reports.create') }}" class="pc-btn pc-btn--primary">
                        <x-icon name="plus" class="h-4 w-4" />
                        <span>{{ __('community.report_issue') }}</span>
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
                                    {{ $report->municipalityDisplayNameFor(app()->getLocale()) }}
                                </span>
                            </div>
                            <h3 class="pc-report-history-card__title text-base font-bold text-slate-900 m-0">
                                <a href="{{ route('community.reports.show', $report) }}" class="hover:text-[var(--pc-brand-primary)] text-slate-900 no-underline">
                                    {{ $report->display_translations['title'] ?? $report->title }}
                                </a>
                            </h3>
                            @if (isset($report->display_translations['title']))
                                <span class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-800">{{ __('language_intelligence.translated') }} · {{ strtoupper(app()->getLocale()) }}</span>
                                <details class="text-xs"><summary class="w-fit cursor-pointer font-semibold text-[var(--pc-brand-primary)] underline">{{ __('language_intelligence.view_original') }}</summary><p class="mt-1">{{ $report->title }}</p></details>
                                @if (in_array('title', $report->translation_review_fields ?? [], true))<span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs text-amber-800">{{ __('language_intelligence.awaiting_review') }}</span>@endif
                            @elseif (in_array('title', $report->translation_pending_fields ?? [], true))
                                <span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-600" role="status">{{ __('language_intelligence.pending') }}</span>
                            @elseif (in_array('title', $report->translation_processing_fields ?? [], true))
                                <span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-600" role="status">{{ __('language_intelligence.processing') }}</span>
                            @elseif (in_array('title', $report->translation_review_fields ?? [], true))
                                <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs text-amber-800" role="status">{{ __('language_intelligence.awaiting_review') }}</span>
                            @endif
                            @if (in_array('title', $report->translation_failed_fields ?? [], true))
                                <span class="inline-flex rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-xs text-rose-800" role="status">{{ __('language_intelligence.status.failed') }}</span>
                            @endif
                            @if (! isset($report->display_translations['title']) && ($report->community_original_locale === null || $report->community_original_locale !== app()->getLocale()))
                                <span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-600" role="note">
                                    {{ $report->community_original_locale === null ? __('community_ui.original_content_unknown') : __('community_ui.original_content', ['locale' => strtoupper($report->community_original_locale)]) }}
                                </span>
                            @endif
                            <p class="text-xs text-slate-500 m-0">
                                {{ $report->communityCategory?->nameFor(app()->getLocale()) }} @if ($report->community_subcategory) · {{ __('community_report.subcategories.'.$report->community_subcategory) }} @endif
                                @if ($report->locality_text || $report->locality) · {{ $report->locality_text ?: $report->locality->name }} @endif
                            </p>
                            @if ($report->duplicateWarnings->isNotEmpty())
                                @php
                                    $duplicateLabel = $report->duplicateWarnings->contains('review_status', 'confirmed')
                                        ? 'confirmed_duplicate'
                                        : ($report->duplicateWarnings->contains('review_status', 'already_addressed') ? 'review_states.already_addressed' : 'possible_duplicate');
                                @endphp
                                <span class="mt-2 inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-900">{{ __('duplicate_intelligence.'.$duplicateLabel) }}</span>
                            @endif
                        </div>

                        <div class="pc-report-history-card__actions flex items-center gap-3">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[var(--pc-brand-primary)] border border-blue-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-[var(--pc-brand-primary)]"></span>
                                {{ $report->status === \App\Models\PoliceReport::COMMUNITY_STATUS_INVALID ? __('report_moderation.invalid_status') : __('community.status.'.$report->status) }}
                            </span>
                            <a href="{{ route('community.reports.show', $report) }}" class="pc-btn pc-btn--primary !min-h-[2.2rem] !py-1 !px-3 text-xs">
                                <span>{{ __('community_ui.details') }}</span>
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
