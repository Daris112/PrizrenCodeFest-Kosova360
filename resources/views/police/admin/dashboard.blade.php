<x-layouts.dashboard :title="__('police.admin_dashboard.title')" current="police.admin.dashboard">
    <section class="pc-dash-banner">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/police-connect-official-logo-transparent.png') }}" alt="{{ __('police.admin_dashboard.crest_alt') }}" class="pc-police-report-logo h-16 w-16 shrink-0 object-contain" />
            <div>
                <p class="pc-eyebrow text-[var(--pc-brand-accent)]">{{ __('police.admin_dashboard.operations') }}</p>
                <h1>{{ $municipality->nameFor(app()->getLocale()) }} {{ __('police.admin_dashboard.title') }}</h1>
                <p>{{ __('police.admin_dashboard.description') }}</p>
            </div>
        </div>
        <div class="pc-dash-banner-actions">
            <a class="pc-btn pc-btn--primary" href="{{ route('police.staff.reports.index') }}">
                <x-icon name="clipboard-list" class="h-4 w-4" />
                <span>{{ __('police.admin_dashboard.open_queue') }}</span>
            </a>
            <a class="pc-btn pc-btn--outline" href="{{ route('police.staff.reports.invalidated.index') }}">{{ __('report_moderation.archive_title') }}</a>
        </div>
    </section>

    <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4" aria-label="{{ __('police.admin_dashboard.overview') }}">
        @php
            $kpiIcons = [
                'total' => 'clipboard-list',
                'pending' => 'clock',
                'under_review' => 'search',
                'information_requested' => 'info',
                'resolved' => 'check',
            ];
            $kpiTones = [
                'total' => 'text-[var(--pc-brand-primary)] bg-blue-50',
                'pending' => 'text-amber-600 bg-amber-50',
                'under_review' => 'text-blue-600 bg-blue-50',
                'information_requested' => 'text-purple-600 bg-purple-50',
                'resolved' => 'text-emerald-600 bg-emerald-50',
            ];
        @endphp
        @foreach ([
            'total' => 'all_reports',
            'pending' => 'pending',
            'under_review' => 'under_review',
            'information_requested' => 'information_requested',
            'resolved' => 'closed',
        ] as $key => $label)
            <article class="pc-dash-kpi">
                <div class="pc-dash-kpi__header">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('police.admin_dashboard.'.$label) }}</span>
                    <div class="pc-dash-kpi__icon {{ $kpiTones[$key] ?? '' }}">
                        <x-icon :name="$kpiIcons[$key] ?? 'shield'" class="h-5 w-5" />
                    </div>
                </div>
                <strong data-counter>{{ number_format($stats[$key]) }}</strong>
                <span>{{ __('police.admin_dashboard.'.$label) }} {{ __('police.admin_dashboard.records') }}</span>
                <small class="text-slate-400">{{ $municipality->nameFor(app()->getLocale()) }} {{ __('police.admin_dashboard.jurisdiction') }}</small>
            </article>
        @endforeach
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
        <section class="pc-card pc-card--padding-lg">
            <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">{{ __('police.admin_dashboard.by_category') }}</h2>
            <div class="pc-table-wrap mt-4">
                <table class="pc-table">
                    <thead><tr><th scope="col">{{ __('police.admin_dashboard.category') }}</th><th scope="col" class="text-right">{{ __('police.admin_dashboard.reports') }}</th></tr></thead>
                    <tbody>
                        @forelse ($categoryCounts as $row)
                            <tr><th scope="row">{{ __('police.categories.'.$row->category) }}</th><td class="text-right">{{ number_format($row->total) }}</td></tr>
                        @empty
                            <tr><td colspan="2" class="text-center text-slate-500">{{ __('police.admin_dashboard.none_received') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="pc-card pc-card--padding-lg">
            <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">{{ __('police.admin_dashboard.by_status') }}</h2>
            <div class="pc-table-wrap mt-4">
                <table class="pc-table">
                    <thead><tr><th scope="col">{{ __('police.admin_dashboard.status') }}</th><th scope="col" class="text-right">{{ __('police.admin_dashboard.reports') }}</th></tr></thead>
                    <tbody>
                        @forelse ($statusCounts as $row)
                            <tr><th scope="row">{{ __('police.status.'.$row->status) }}</th><td class="text-right">{{ number_format($row->total) }}</td></tr>
                        @empty
                            <tr><td colspan="2" class="text-center text-slate-500">{{ __('police.admin_dashboard.none_to_summarize') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="pc-card pc-card--padding-lg">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div><p class="pc-eyebrow">{{ __('police.admin_dashboard.recently_updated') }}</p><h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">{{ __('police.admin_dashboard.latest_municipal') }}</h2></div>
            <a class="pc-text-link" href="{{ route('police.staff.reports.index') }}">{{ __('police.admin_dashboard.view_queue') }}</a>
        </div>
        <div class="pc-table-wrap">
            <table class="pc-table">
                <thead><tr><th scope="col">{{ __('police.admin_dashboard.reference') }}</th><th scope="col">{{ __('police.admin_dashboard.category') }}</th><th scope="col">{{ __('police.admin_dashboard.location') }}</th><th scope="col">{{ __('police.admin_dashboard.status') }}</th><th scope="col">{{ __('police.admin_dashboard.last_updated') }}</th></tr></thead>
                <tbody>
                    @forelse ($recentReports as $report)
                        <tr>
                            <th scope="row"><a class="font-semibold text-[var(--pc-brand-primary)]" href="{{ route('police.reports.show', $report) }}">{{ $report->reference }}</a></th>
                            <td>{{ __('police.categories.'.$report->category) }}</td>
                            <td>{{ $report->location_description ?: $report->municipalityNameFor(app()->getLocale()) }}</td>
                            <td>{{ __('police.status.'.$report->status) }}</td>
                            <td>{{ $report->updated_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-slate-500 p-6">{{ __('police.admin_dashboard.none_assigned') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</x-layouts.dashboard>
