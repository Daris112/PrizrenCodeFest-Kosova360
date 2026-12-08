<x-layouts.app :title="$volunteer->name" current="volunteering.index">
    <section class="pc-section"><div class="pc-container" style="max-width: 860px">
        <a class="pc-text-link" href="{{ route('volunteering.volunteers') }}">← {{ __('together.volunteers.back') }}</a>
        @if ($profile->photo_path)
            <img class="pc-community-photo-preview" src="{{ route('volunteering.volunteers.photo', $volunteer) }}" alt="" loading="lazy">
        @endif
        <p class="pc-eyebrow">{{ $profile->municipality?->nameFor(app()->getLocale()) }}</p>
        <h1 class="pc-page-title">{{ $volunteer->name }}</h1>
        @if ($profile->biography)<p class="pc-description">{{ $profile->biography }}</p>@endif
        <div class="pc-community-stat-grid">
            <div class="pc-card pc-community-stat"><strong>{{ number_format($verifiedMinutes / 60, 1) }}</strong><span>{{ __('together.volunteers.verified_hours') }}</span></div>
            <div class="pc-card pc-community-stat"><strong>{{ $achievements->count() }}</strong><span>{{ __('together.dashboard.achievements') }}</span></div>
        </div>
        @if ($profile->interests)
            <h2 class="pc-section-title">{{ __('together.profile.interests') }}</h2>
            <p>{{ collect($profile->interests)->map(fn ($interest) => \Illuminate\Support\Str::headline($interest))->join(', ') }}</p>
        @endif
        <h2 class="pc-section-title">{{ __('together.dashboard.achievements') }}</h2>
        @forelse ($achievements as $achievement)
            <article class="pc-card pc-community-report-row"><div><h3>{{ $achievement->name }}</h3><p>{{ $achievement->description }}</p></div></article>
        @empty
            <p class="pc-helper">{{ __('together.dashboard.empty_achievements') }}</p>
        @endforelse
    </div></section>
</x-layouts.app>
