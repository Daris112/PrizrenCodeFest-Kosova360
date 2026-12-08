<section class="analytics-shell" data-analytics-dashboard>
    @php
        $clearRoute = $national
            ? route('reporting-intelligence.national')
            : ($scope === 'all'
                ? route('reporting-intelligence.national.municipality', ['municipality' => $municipality->id])
                : route('reporting-intelligence.municipality'));
        $exportParameters = $national
            ? $period
            : ($scope === 'all' ? ['municipality_id' => $municipality->id, ...$period] : $period);
        $scopeLabel = $national
            ? __('analytics.scope_all')
            : ($scope === 'police' ? __('analytics.scope_police') : ($scope === 'community' ? __('analytics.scope_community') : __('analytics.scope_all')));
        $analyticsChartPayload = [
            'scope' => $scope,
            'total' => $metrics['total'],
            'hasPeriodData' => $metrics['period_total'] > 0,
            'daily' => $metrics['daily'],
            'statuses' => $metrics['status_counts'],
            'categories' => $metrics['categories'],
            'municipalities' => $metrics['municipalities'],
            'labels' => [
                'community' => $scope === 'police' ? '' : __('analytics.community_reports'),
                'police' => $scope === 'community' ? '' : __('analytics.police_reports'),
                'reports' => __('analytics.reports_axis'),
                'date' => __('analytics.date_axis'),
                'municipality' => __('analytics.municipality_axis'),
                'periodReports' => __('analytics.sort_volume'),
                'resolution_rate' => __('analytics.resolution_rate'),
                'pending' => __('analytics.pending'),
                'resolved' => __('analytics.resolved'),
            ],
        ];
    @endphp

    <header class="analytics-header" aria-labelledby="analytics-page-title">
        <div class="analytics-header__main">
            <div class="analytics-header__intro">
                <span class="analytics-header__mark" aria-hidden="true"><x-icon name="chart" class="h-5 w-5" /></span>
                <div>
                    <p class="analytics-header__eyebrow">KOSOVA360 <span aria-hidden="true">·</span> {{ $scopeLabel }}</p>
                    <h1 id="analytics-page-title">{{ $national ? __('analytics.national_title') : __('analytics.title') }}</h1>
                    <p class="analytics-header__subtitle">{{ __('analytics.dashboard_subtitle') }}</p>
                </div>
            </div>

            <form method="GET" class="analytics-filter-form" data-analytics-filter-form aria-label="{{ __('analytics.from') }} / {{ __('analytics.to') }}">
                <label><span>{{ __('analytics.from') }}</span><input type="date" name="from" value="{{ $period['from'] }}"></label>
                <label><span>{{ __('analytics.to') }}</span><input type="date" name="to" value="{{ $period['to'] }}"></label>
                <button type="submit" class="analytics-filter-form__apply"><span data-filter-submit-label>{{ __('analytics.apply') }}</span><span data-filter-loading-label hidden>{{ __('analytics.applying') }}</span></button>
                <a class="analytics-filter-form__export" href="{{ route('reporting-intelligence.export', $exportParameters) }}">{{ __('analytics.export') }}</a>
                <a class="analytics-filter-form__clear" href="{{ $clearRoute }}">{{ __('analytics.clear_period') }}</a>
            </form>
        </div>
        <div class="analytics-header__subrow">
            <div class="analytics-period-shortcuts" aria-label="{{ __('analytics.period', ['from' => $period['from'], 'to' => $period['to']]) }}">
                @foreach ([7, 30, 90, 180, 365] as $days)<button type="button" data-period-days="{{ $days }}">{{ __('analytics.last_days', ['days' => $days]) }}</button>@endforeach
            </div>
            <div class="analytics-header__facts">
                <span><strong>{{ number_format($metrics['total']) }}</strong> {{ __('analytics.total_reports') }}</span>
                @if ($metrics['average_resolution_hours'] !== null)<span>{{ __('analytics.average_metric') }}: <strong>{{ number_format($metrics['average_resolution_hours'], 1) }} h</strong></span>@endif
                @if ($national)<span>{{ __('analytics.active_municipalities') }}: <strong>{{ number_format($metrics['municipality_count']) }}</strong></span>@endif
            </div>
        </div>
        <p class="analytics-header__footnote"><span>{{ __('analytics.refreshed') }} {{ \Illuminate\Support\Carbon::parse($metrics['refreshed_at'])->format('M j, H:i') }}</span><span>{{ __('analytics.scope_note') }}</span></p>
    </header>

    <section class="analytics-observed" aria-labelledby="analytics-observed-title">
        <div class="analytics-section-heading">
            <div><p class="analytics-section-heading__eyebrow">{{ $scopeLabel }}</p><h2 id="analytics-observed-title">{{ __('analytics.observed_title') }}</h2></div>
            <span class="analytics-period-chip">{{ __('analytics.period', ['from' => $period['from'], 'to' => $period['to']]) }}</span>
        </div>
        <div class="analytics-kpi-grid">
            @foreach ([['period_total', 'new_period', 'calendar', 'period_note'], ['resolved', 'resolved', 'check', 'resolved_kpi_note'], ['pending', 'pending', 'clock', 'pending_kpi_note'], ['resolution_rate', 'resolution_rate', 'chart', 'resolution_definition']] as [$key, $label, $icon, $description])
                <article class="analytics-kpi" data-kpi="{{ $key }}">
                    <div class="analytics-kpi__topline"><span class="analytics-kpi__label">{{ __('analytics.'.$label) }}</span><span class="analytics-kpi__icon" aria-hidden="true"><x-icon :name="$icon" class="h-4 w-4" /></span></div>
                    <p class="analytics-kpi__value">@if ($key === 'resolution_rate'){{ $metrics[$key] === null ? __('analytics.not_available') : $metrics[$key].'%' }}@else{{ number_format($metrics[$key]) }}@endif</p>
                    <p class="analytics-kpi__description">{{ __('analytics.'.$description) }}</p>
                    @if ($key === 'period_total' && $metrics['trend'] !== null)
                        <span class="analytics-kpi__comparison" data-trend="{{ $metrics['trend'] > 0 ? 'up' : ($metrics['trend'] < 0 ? 'down' : 'flat') }}">{{ __('analytics.period_change') }} · @if ($metrics['trend'] > 0){{ __('analytics.trend_higher', ['value' => number_format(abs($metrics['trend']), 1)]) }}@elseif ($metrics['trend'] < 0){{ __('analytics.trend_lower', ['value' => number_format(abs($metrics['trend']), 1)]) }}@else 0%@endif</span>
                    @endif
                </article>
            @endforeach
        </div>
    </section>

    <div class="analytics-chart-grid analytics-chart-grid--primary">
        <article class="analytics-panel analytics-panel--trend" aria-labelledby="analytics-activity-title">
            <div class="analytics-panel__heading"><div><h2 id="analytics-activity-title">{{ __('analytics.activity_title') }}</h2><p>{{ __('analytics.activity_description') }}</p></div><span class="analytics-panel__period">{{ __('analytics.period_change') }}</span></div>
            @if ($metrics['period_total'] > 0)<div class="analytics-chart analytics-chart--line"><canvas data-chart-trend role="img" aria-label="{{ __('analytics.activity_title') }}"></canvas></div>@else<p class="analytics-empty-state">{{ __('analytics.no_data') }}</p>@endif
        </article>
        <article class="analytics-panel analytics-panel--status" aria-labelledby="analytics-status-title">
            <div class="analytics-panel__heading"><div><h2 id="analytics-status-title">{{ __('analytics.status_title') }}</h2><p>{{ __('analytics.status_note') }}</p></div></div>
            @if (count($metrics['status_counts']))
                <div class="analytics-status-layout">
                    <div class="analytics-chart analytics-chart--doughnut"><canvas data-chart-status role="img" aria-label="{{ __('analytics.status_title') }}"></canvas></div>
                    <ul class="analytics-status-legend">@foreach ($metrics['status_counts'] as $status)<li><span>{{ $status['label'] }}</span><strong>{{ number_format($status['total']) }} <small>({{ $metrics['total'] ? round($status['total'] / $metrics['total'] * 100, 1) : 0 }}%)</small></strong></li>@endforeach</ul>
                </div>
            @else<p class="analytics-empty-state">{{ __('analytics.no_data') }}</p>@endif
        </article>
    </div>

    <div class="analytics-chart-grid analytics-chart-grid--secondary">
        @if ($scope !== 'police')
            <article class="analytics-panel" aria-labelledby="analytics-categories-title">
                <div class="analytics-panel__heading"><div><h2 id="analytics-categories-title">{{ __('analytics.categories_title') }}</h2><p>{{ __('analytics.categories_note') }}</p></div></div>
                @if (count($metrics['categories']))<div class="analytics-chart analytics-chart--categories" style="height: {{ max(260, count($metrics['categories']) * 42) }}px"><canvas data-chart-categories role="img" aria-label="{{ __('analytics.categories_title') }}"></canvas></div>@else<p class="analytics-empty-state">{{ __('analytics.no_data') }}</p>@endif
            </article>
        @endif
        <article class="analytics-panel" aria-labelledby="analytics-pending-age-title">
            <div class="analytics-panel__heading"><div><h2 id="analytics-pending-age-title">{{ __('analytics.pending_age_title') }}</h2><p>{{ __('analytics.pending_age_note') }}</p></div></div>
            <div class="analytics-age-grid">@foreach ([['under_7', 'age_under_7'], ['7_to_30', 'age_7_to_30'], ['over_30', 'age_over_30']] as [$ageKey, $ageLabel])<div class="analytics-age-stat"><span>{{ __('analytics.'.$ageLabel) }}</span><strong>{{ number_format($metrics['pending_age'][$ageKey]) }}</strong></div>@endforeach</div>
        </article>
    </div>

    <section class="analytics-ai-panel" aria-labelledby="analytics-ai-title">
        <div class="analytics-ai-panel__copy"><p class="analytics-ai-panel__eyebrow">{{ __('analytics.ai_interpretation_title') }}</p><h2 id="analytics-ai-title">{{ __('analytics.ai_title') }}</h2><p>{{ __('analytics.ai_description') }}</p><p class="analytics-ai-panel__disclaimer">{{ __('analytics.ai_disclaimer') }}</p></div>
        <div class="analytics-ai-panel__result">
            <div data-analytics-insight data-state="idle" role="status" aria-live="polite" data-loading-text="{{ __('analytics.ai_loading') }}" data-error-text="{{ __('analytics.ai_error') }}" data-unavailable-text="{{ __('analytics.insight_unavailable') }}">{{ __('analytics.ai_placeholder') }}</div>
            <p data-analytics-insight-time data-label="{{ __('analytics.insight_generated') }}" hidden></p>
            <button type="button" data-analytics-insight-button data-endpoint="{{ route('reporting-intelligence.insights') }}" data-csrf="{{ csrf_token() }}" data-from="{{ $period['from'] }}" data-to="{{ $period['to'] }}" @if (! $national && $scope === 'all') data-municipality-id="{{ $municipality->id }}" @endif><span data-ai-submit-label>{{ __('analytics.ai_action') }}</span><span data-ai-loading-label hidden>{{ __('analytics.ai_loading') }}</span></button>
        </div>
    </section>

    @if ($national)
        <section class="analytics-panel analytics-municipality-panel" aria-labelledby="analytics-municipality-title">
            <div class="analytics-section-heading analytics-section-heading--wrap"><div><p class="analytics-section-heading__eyebrow">{{ __('analytics.scope_all') }}</p><h2 id="analytics-municipality-title">{{ __('analytics.municipalities_title') }}</h2><p>{{ __('analytics.municipality_comparison_note') }}</p></div><div class="analytics-municipality-controls"><label>{{ __('analytics.search_municipality') }}<input type="search" data-municipality-search></label><label>{{ __('analytics.sort') }}<select data-municipality-sort><option value="period">{{ __('analytics.sort_volume') }}</option><option value="resolution_rate">{{ __('analytics.sort_resolution') }}</option><option value="pending">{{ __('analytics.sort_pending') }}</option></select></label></div></div>
            @if (count($metrics['municipalities']))
                <div class="analytics-municipality-chart-wrap" data-municipality-chart-wrap><div class="analytics-chart analytics-chart--municipalities" style="height: {{ max(360, count($metrics['municipalities']) * 26) }}px"><canvas data-chart-municipalities role="img" aria-label="{{ __('analytics.municipalities_title') }}"></canvas></div></div>
                <div class="analytics-table-scroll"><table class="analytics-municipality-table"><thead><tr><th scope="col">{{ __('analytics.municipality') }}</th><th scope="col">{{ __('analytics.community_reports') }}</th><th scope="col">{{ __('analytics.police_reports') }}</th><th scope="col">{{ __('analytics.resolved') }}</th><th scope="col">{{ __('analytics.pending') }}</th><th scope="col">{{ __('analytics.resolution_rate') }}</th></tr></thead><tbody data-municipality-rows>
                    @foreach ($metrics['municipalities'] as $municipalityRow)
                        <tr data-municipality-id="{{ $municipalityRow['id'] }}" data-period="{{ $municipalityRow['period'] }}" data-resolution_rate="{{ $municipalityRow['resolution_rate'] ?? -1 }}" data-pending="{{ $municipalityRow['pending'] }}"><th scope="row"><a href="{{ route('reporting-intelligence.national.municipality', ['municipality' => $municipalityRow['id'], ...$period]) }}">{{ $municipalityRow['name'] }}</a></th><td>{{ number_format($municipalityRow['community']) }}</td><td>{{ number_format($municipalityRow['police']) }}</td><td>{{ number_format($municipalityRow['resolved']) }}</td><td>{{ number_format($municipalityRow['pending']) }}</td><td>{{ $municipalityRow['resolution_rate'] === null ? __('analytics.not_available') : $municipalityRow['resolution_rate'].'%' }}</td></tr>
                    @endforeach
                </tbody></table></div>
                <p class="analytics-empty-state" data-municipality-empty hidden>{{ __('analytics.no_municipalities') }}</p>
                <div class="analytics-pagination"><span data-municipality-page-status data-template="{{ __('analytics.page_range', ['from' => '__FROM__', 'to' => '__TO__', 'total' => '__TOTAL__']) }}" aria-live="polite"></span><div><button type="button" data-municipality-prev>{{ __('analytics.previous') }}</button><button type="button" data-municipality-next>{{ __('analytics.next') }}</button></div></div>
            @else<p class="analytics-empty-state">{{ __('analytics.no_data') }}</p>@endif
        </section>
    @else
        <section class="analytics-panel analytics-geo-panel" aria-labelledby="analytics-geo-title"><div><p class="analytics-section-heading__eyebrow">{{ $scopeLabel }}</p><h2 id="analytics-geo-title">{{ __('analytics.geo_title') }}</h2></div><p>{{ __('analytics.geo_unavailable') }}</p></section>
    @endif

    <details class="analytics-panel analytics-limitations"><summary>{{ __('analytics.limitations_title') }}</summary><ul>@foreach ($metrics['limitations'] as $limitation)<li>{{ $limitation }}</li>@endforeach</ul></details>
</section>
<script type="application/json" data-analytics-payload>@json($analyticsChartPayload)</script>
