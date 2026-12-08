<x-layouts.app :title="($report->display_translations['public_title'] ?? $report->public_title).' · '.__('community.title')" current="community.index">
    <section class="pc-section">
        <div class="pc-container pc-community-public-detail">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('community.title'), 'href' => route('community.index')],
                ['label' => __('community.public.title'), 'href' => route('community.directory')],
                ['label' => $report->display_translations['public_title'] ?? $report->public_title],
            ]" />
            <x-status-badge status="approved">{{ __('community.public.approved') }}</x-status-badge>
            <h1 class="pc-page-title mt-4">{{ $report->display_translations['public_title'] ?? $report->public_title }}</h1>
            @include('community.partials.public-report-translation', ['report' => $report])
            @if ($report->communityCategory || $report->community_subcategory)
                <p class="pc-description">{{ $report->communityCategory?->nameFor(app()->getLocale()) }} @if ($report->community_subcategory) · {{ __('community_report.subcategories.'.$report->community_subcategory) }} @endif</p>
            @endif
            <div class="pc-card pc-card--padding-md pc-community-public-summary">
                <p>{{ $report->display_translations['public_description'] ?? $report->public_description }}</p>
                <dl>
                    @if ($report->communityCategory)
                        <div><dt>{{ __('community.filters.category') }}</dt><dd>{{ $report->communityCategory->nameFor(app()->getLocale()) }}</dd></div>
                    @endif
                    <div><dt>{{ __('community.reports.submitted') }}</dt><dd><time datetime="{{ $report->created_at?->toDateString() }}">{{ $report->created_at?->locale(app()->getLocale())->translatedFormat('d M Y') }}</time></dd></div>
                    <div><dt>{{ __('community.filters.municipality') }}</dt><dd>{{ $report->municipalityDisplayNameFor(app()->getLocale()) }}</dd></div>
                    <div><dt>{{ __('community.public.location') }}</dt><dd>{{ $report->public_location_description ?: $report->locality?->name ?: $report->municipalityDisplayNameFor(app()->getLocale()) }}</dd></div>
                    <div><dt>{{ __('community.reports.status') }}</dt><dd>{{ __('community.status.'.$report->status) }}</dd></div>
                </dl>
            </div>
            <p class="pc-helper">{{ __('community.public.privacy') }}</p>
        </div>
    </section>
</x-layouts.app>
