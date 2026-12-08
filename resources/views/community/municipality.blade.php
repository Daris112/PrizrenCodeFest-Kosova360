<x-layouts.app :title="$municipality->nameFor(app()->getLocale()).' · '.__('community.title')" current="community.index">
    <section class="pc-section">
        <div class="pc-container">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('community.title'), 'href' => route('community.index')],
                ['label' => $municipality->nameFor(app()->getLocale())],
            ]" />
            <p class="pc-eyebrow">{{ __('community.municipality_page.statistics') }}</p>
            <h1 class="pc-page-title">{{ $municipality->nameFor(app()->getLocale()) }}</h1>
            <div class="pc-community-stat-grid">
                <div class="pc-card pc-community-stat"><strong>{{ number_format($statistics['approved']) }}</strong><span>{{ __('community.statistics.approved') }}</span></div>
                <div class="pc-card pc-community-stat"><strong>{{ number_format($statistics['resolved']) }}</strong><span>{{ __('community.statistics.resolved') }}</span></div>
            </div>
            <h2 class="pc-section-title">{{ __('community.municipality_page.announcements') }}</h2>
            @forelse ($announcements as $announcement)
                <article class="pc-card pc-community-announcement">
                    <span class="pc-caption">{{ $announcement->published_at->format('M j, Y') }}</span>
                    <h3>{{ $announcement->title }}</h3>
                    <p>{{ $announcement->description }}</p>
                </article>
            @empty
                <p class="pc-description">{{ __('community.municipality_page.empty_announcements') }}</p>
            @endforelse
            <h2 class="pc-section-title mt-10">{{ __('community.municipality_page.issues') }}</h2>
            @forelse ($reports as $report)
                <article class="pc-card pc-community-issue-card">
                    <h3><a href="{{ route('community.public-report', $report) }}">{{ $report->display_translations['public_title'] ?? $report->public_title }}</a></h3>
                    <p>{{ \Illuminate\Support\Str::limit($report->display_translations['public_description'] ?? $report->public_description, 180) }}</p>
                    @include('community.partials.public-report-translation', ['report' => $report])
                    <span class="pc-caption">{{ __('community.status.'.$report->status) }}</span>
                </article>
            @empty
                <p class="pc-description">{{ __('community.municipality_page.empty_issues') }}</p>
            @endforelse
        </div>
    </section>
</x-layouts.app>
