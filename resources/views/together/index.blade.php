<x-layouts.app :title="__('together.title')" current="volunteering.index">
    <section class="pc-section">
        <div class="pc-container">
            <div class="pc-community-hero">
                <p class="pc-eyebrow">{{ __('together.title') }}</p>
                <h1 class="pc-page-title">{{ __('together.title') }}</h1>
                <p class="pc-description">{{ __('together.intro') }}</p>
                @if (auth()->user()?->role === 'citizen')
                    <p class="pc-card pc-community-context" role="status">@if ($citizenMunicipality)<strong>{{ __('community.my_municipality') }}:</strong> {{ $citizenMunicipality->nameFor(app()->getLocale()) }}@else{{ __('community.municipality_required') }} <a href="{{ route('account.complete.edit') }}">{{ __('community.complete_profile') }}</a>@endif</p>
                @endif
                <div class="pc-community-actions">
                    <x-button :href="route('volunteering.activities')" variant="community">{{ __('together.activities.browse') }}</x-button>
                    <x-button :href="route('projects.index')" variant="outline">{{ __('together.projects.title') }}</x-button>
                    <x-button :href="route('volunteering.campaigns')" variant="outline">{{ __('together.campaigns.title') }}</x-button>
                    <x-button :href="route('volunteering.volunteers')" variant="outline">{{ __('together.dashboard.public_directory') }}</x-button>
                    @auth
                        <x-button :href="route('volunteering.dashboard')" variant="outline">{{ __('together.dashboard.title') }}</x-button>
                        @if (auth()->user()->can('create', \App\Models\VolunteerActivity::class))
                            <x-button :href="route('volunteering.organizer')" variant="outline">{{ __('together.organizer.title') }}</x-button>
                        @endif
                    @else
                        <x-button :href="route('login')" variant="outline">{{ __('navigation.login') }}</x-button>
                    @endauth
                </div>
            </div>

            <div class="pc-community-stat-grid">
                <div class="pc-card pc-community-stat"><strong>{{ number_format($totals['activities']) }}</strong><span>{{ __('together.activities.title') }}</span></div>
                <div class="pc-card pc-community-stat"><strong>{{ number_format($totals['verified_hours']) }}</strong><span>{{ __('together.dashboard.hours') }}</span></div>
                <div class="pc-card pc-community-stat"><strong>{{ number_format($totals['municipalities']) }}</strong><span>{{ __('together.activities.municipality') }}</span></div>
            </div>

            <aside class="pc-card pc-card--padding-md pc-together-safety-card" aria-labelledby="together-safety-title">
                <x-icon name="shield" class="pc-together-safety-card__icon" />
                <div>
                    <h2 id="together-safety-title">{{ __('together.safety.title') }}</h2>
                    <p>{{ __('together.safety.text') }}</p>
                </div>
            </aside>

            <div class="pc-community-section-heading">
                <h2 class="pc-section-title">{{ __('together.activities.title') }}</h2>
                <a class="pc-text-link" href="{{ route('volunteering.activities') }}">{{ __('together.activities.browse') }}</a>
            </div>
            @if ($activities->isEmpty())
                <x-empty-state :title="__('together.activities.empty')" :description="__('together.activities.intro')" />
            @else
                <div class="pc-community-card-grid">
                    @foreach ($activities as $activity)
                        <article class="pc-card pc-community-issue-card">
                            <p class="pc-caption">{{ $activity->municipality?->nameFor(app()->getLocale()) }} · {{ \Illuminate\Support\Str::headline($activity->category) }}</p>
                            <h3><a href="{{ route('volunteering.activities.show', $activity) }}">{{ $activity->title }}</a></h3>
                            @if ($activity->volunteer_reward_enabled && $activity->volunteer_reward_points > 0)<p class="pc-status pc-status--pending">+{{ $activity->volunteer_reward_points }} Civic Rewards points</p>@endif
                            <p>{{ \Illuminate\Support\Str::limit($activity->description, 160) }}</p>
                            <div class="pc-community-card-footer">
                                <span>{{ $activity->starts_at->translatedFormat('M j, Y · H:i') }}</span>
                                @if ($activity->max_participants)
                                    <span>{{ $activity->registrations_count }}/{{ $activity->max_participants }}</span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="pc-community-section-heading">
                <h2 class="pc-section-title">{{ __('together.campaigns.title') }}</h2>
                <a class="pc-text-link" href="{{ route('volunteering.campaigns') }}">{{ __('together.campaigns.title') }}</a>
            </div>
            @if ($campaigns->isEmpty())
                <x-empty-state :title="__('together.campaigns.empty')" :description="__('together.campaigns.intro')" />
            @else
                <div class="pc-community-card-grid">
                    @foreach ($campaigns as $campaign)
                        <article class="pc-card pc-community-issue-card">
                            <p class="pc-caption">{{ $campaign->municipality?->nameFor(app()->getLocale()) }}</p>
                            <h3><a href="{{ route('volunteering.campaigns.show', $campaign) }}">{{ $campaign->title }}</a></h3>
                            <p>{{ \Illuminate\Support\Str::limit($campaign->description, 160) }}</p>
                            <div class="pc-community-card-footer"><span>{{ $campaign->starts_on->translatedFormat('M j, Y') }} – {{ $campaign->ends_on->translatedFormat('M j, Y') }}</span></div>
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="pc-community-section-heading">
                <h2 class="pc-section-title">{{ __('together.projects.title') }}</h2>
                <a class="pc-text-link" href="{{ route('projects.index') }}">{{ __('together.projects.title') }}</a>
            </div>
            <p class="pc-helper">{{ __('together.projects.not_endorsed') }}</p>
        </div>
    </section>
</x-layouts.app>
