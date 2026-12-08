<x-layouts.app :title="$campaign->title" current="volunteering.index">
    <section class="pc-section"><div class="pc-container">
        <a class="pc-text-link" href="{{ route('volunteering.campaigns') }}">← {{ __('together.campaigns.title') }}</a>
        <p class="pc-eyebrow">{{ $campaign->municipality?->nameFor(app()->getLocale()) }}</p>
        <h1 class="pc-page-title">{{ $campaign->title }}</h1>
        <p class="pc-description">{{ $campaign->starts_on->translatedFormat('M j, Y') }} – {{ $campaign->ends_on->translatedFormat('M j, Y') }}</p>
        @if ($campaign->cover_path)<img class="pc-community-photo-preview" src="{{ route('volunteering.campaigns.cover', $campaign) }}" alt="" loading="lazy">@endif
        <article class="pc-card pc-community-report-content"><p>{{ $campaign->description }}</p></article>
        <div class="pc-community-section-heading"><h2 class="pc-section-title">{{ __('together.campaigns.activities') }}</h2></div>
        @forelse ($campaign->activities as $activity)
            <article class="pc-card pc-community-report-row">
                <div><p class="pc-caption">{{ $activity->starts_at->translatedFormat('M j, Y · H:i') }} · {{ $activity->location }}</p><h3><a href="{{ route('volunteering.activities.show', $activity) }}">{{ $activity->title }}</a></h3></div>
                <x-button :href="route('volunteering.activities.show', $activity)" variant="outline">{{ __('together.activities.view') }}</x-button>
            </article>
        @empty
            <x-empty-state :title="__('together.activities.empty')" :description="__('together.activities.intro')" />
        @endforelse
    </div></section>
</x-layouts.app>
