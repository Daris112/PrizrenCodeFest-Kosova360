<x-layouts.app :title="__('together.activities.title')" current="volunteering.index">
    <section class="pc-section pc-volunteering-activities-page"><div class="pc-container">
        <p class="pc-eyebrow">{{ __('together.title') }}</p>
        <h1 class="pc-page-title">{{ __('together.activities.title') }}</h1>
        <p class="pc-description">{{ __('together.activities.intro') }}</p>
        @if (auth()->user()?->role === 'citizen')
            <p class="pc-card pc-community-context" role="status">@if ($citizenMunicipality)<strong>{{ __('community.my_municipality') }}:</strong> {{ $citizenMunicipality->nameFor(app()->getLocale()) }}@else{{ __('community.municipality_required') }} <a href="{{ route('account.complete.edit') }}">{{ __('community.complete_profile') }}</a>@endif</p>
        @endif
        <form method="GET" action="{{ route('volunteering.activities') }}" class="pc-community-filters pc-card">
            <label><span>{{ __('search.query_label') }}</span><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"></label>
            @unless (auth()->user()?->role === 'citizen')
            <label><span>{{ __('together.activities.municipality') }}</span><select name="municipality">
                <option value="">{{ __('together.activities.all_municipalities') }}</option>
                @foreach ($municipalities as $municipality)
                    <option value="{{ $municipality->id }}" @selected(($filters['municipality'] ?? null) == $municipality->id)>{{ $municipality->nameFor(app()->getLocale()) }}</option>
                @endforeach
            </select></label>
            @endunless
            <label><span>{{ __('together.activities.category') }}</span><select name="category">
                <option value="">{{ __('together.activities.all_categories') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(($filters['category'] ?? null) === $category)>{{ \Illuminate\Support\Str::headline($category) }}</option>
                @endforeach
            </select></label>
            <label><span>{{ __('together.activities.organizer') }}</span><input type="search" name="organizer" value="{{ $filters['organizer'] ?? '' }}" maxlength="100"></label>
            <label><span>{{ __('search.from') }}</span><input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
            <label><span>{{ __('search.to') }}</span><input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
            <label><span>{{ __('together.activities.availability_filter') }}</span>
                <select name="availability">
                    <option value="">{{ __('search.all') }}</option>
                    <option value="available" @selected(($filters['availability'] ?? '') === 'available')>{{ __('together.activities.available_filter') }}</option>
                    <option value="full" @selected(($filters['availability'] ?? '') === 'full')>{{ __('together.activities.full_filter') }}</option>
                </select>
            </label>
            <label><span>{{ __('search.sort') }}</span>
                <select name="sort">
                    <option value="soonest" @selected(($filters['sort'] ?? 'soonest') === 'soonest')>{{ __('search.soonest') }}</option>
                    <option value="latest" @selected(($filters['sort'] ?? '') === 'latest')>{{ __('search.latest') }}</option>
                </select>
            </label>
            <div class="pc-community-filter-actions">
                <x-button type="submit">{{ __('together.activities.apply') }}</x-button>
                <x-button :href="route('volunteering.activities')" variant="outline">{{ __('search.clear') }}</x-button>
            </div>
        </form>

        @if ($activities->isEmpty())
            <x-empty-state :title="__('together.activities.empty')" :description="__('together.activities.intro')" />
        @else
            <div class="pc-community-card-grid">
                @foreach ($activities as $activity)
                    <article class="pc-card pc-community-issue-card pc-volunteer-activity-card">
                        @if ($activity->cover_path)
                            <img class="pc-volunteer-activity-card__cover" src="{{ route('volunteering.activities.cover', $activity) }}" alt="" loading="lazy">
                        @else
                            <div class="pc-volunteer-activity-card__placeholder" aria-hidden="true"><x-icon name="heart-handshake" class="h-9 w-9" /></div>
                        @endif
                        <div class="pc-volunteer-activity-card__body">
                        <p class="pc-caption">{{ \Illuminate\Support\Str::headline($activity->category) }} · {{ $activity->municipality?->nameFor(app()->getLocale()) }}</p>
                        <h2><a href="{{ route('volunteering.activities.show', $activity) }}">{{ $activity->title }}</a></h2>
                        @if ($activity->volunteer_reward_enabled && $activity->volunteer_reward_points > 0)<p class="mt-2 inline-flex rounded-full bg-amber-50 px-3 py-1 text-sm font-semibold text-amber-900">+{{ $activity->volunteer_reward_points }} Civic Rewards points</p>@endif
                        <p>{{ \Illuminate\Support\Str::limit($activity->description, 180) }}</p>
                        <div class="pc-community-card-footer">
                            <span>{{ $activity->starts_at->translatedFormat('M j, Y · H:i') }}</span>
                            @if ($activity->max_participants)
                                <span>{{ $activity->registrations_count }} / {{ $activity->max_participants }} {{ __('together.activities.capacity') }}</span>
                            @else
                                <span>{{ $activity->registrations_count }} {{ __('together.organizer.participants') }}</span>
                            @endif
                        </div>
                        <x-button :href="route('volunteering.activities.show', $activity)" variant="community">{{ __('together.activities.view') }}</x-button>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="pc-pagination">{{ $activities->links() }}</div>
        @endif
    </div></section>
</x-layouts.app>
