<x-layouts.app :title="__('together.campaigns.title')" current="volunteering.index">
    <section class="pc-section"><div class="pc-container">
        <p class="pc-eyebrow">{{ __('together.title') }}</p><h1 class="pc-page-title">{{ __('together.campaigns.title') }}</h1>
        <p class="pc-description">{{ __('together.campaigns.intro') }}</p>
        @if (auth()->user()?->role === 'citizen')
            <p class="pc-card pc-community-context" role="status">@if ($citizenMunicipality)<strong>{{ __('community.my_municipality') }}:</strong> {{ $citizenMunicipality->nameFor(app()->getLocale()) }}@else{{ __('community.municipality_required') }} <a href="{{ route('account.complete.edit') }}">{{ __('community.complete_profile') }}</a>@endif</p>
        @endif
        @if ($campaigns->isEmpty())
            <x-empty-state :title="__('together.campaigns.empty')" :description="__('together.campaigns.intro')" />
        @else
            <div class="pc-community-card-grid">
                @foreach ($campaigns as $campaign)
                    <article class="pc-card pc-community-issue-card">
                        <p class="pc-caption">{{ $campaign->municipality?->nameFor(app()->getLocale()) }} · {{ $campaign->starts_on->translatedFormat('M j, Y') }} – {{ $campaign->ends_on->translatedFormat('M j, Y') }}</p>
                        <h2><a href="{{ route('volunteering.campaigns.show', $campaign) }}">{{ $campaign->title }}</a></h2>
                        <p>{{ \Illuminate\Support\Str::limit($campaign->description, 200) }}</p>
                        <p class="pc-caption">{{ $campaign->activities_count }} {{ __('together.campaigns.activities') }}</p>
                    </article>
                @endforeach
            </div>
            <div class="pc-pagination">{{ $campaigns->links() }}</div>
        @endif
    </div></section>
</x-layouts.app>
