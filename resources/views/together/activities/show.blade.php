<x-layouts.app :title="$activity->title" current="volunteering.index">
    <section class="pc-section pc-volunteer-activity-detail-page"><div class="pc-container">
        <a class="pc-text-link" href="{{ route('volunteering.activities') }}">← {{ __('together.activities.browse') }}</a>
        <div class="pc-community-report-heading">
            <div><p class="pc-eyebrow">{{ \Illuminate\Support\Str::headline($activity->category) }} · {{ $activity->municipality?->nameFor(app()->getLocale()) }}</p>
                <h1 class="pc-page-title">{{ $activity->title }}</h1></div>
            <x-status-badge status="approved">{{ __('community.public.approved') }}</x-status-badge>
        </div>
        <div class="pc-community-detail-grid">
            <article class="pc-card pc-community-report-content">
                <h2 class="pc-section-title">{{ __('together.activities.title') }}</h2>
                @if ($activity->cover_path)
                    <img class="pc-volunteer-activity-detail__cover" src="{{ route('volunteering.activities.cover', $activity) }}" alt="" fetchpriority="high">
                @endif
                <p>{{ $activity->description }}</p>
                @if ($activity->volunteer_reward_enabled && $activity->volunteer_reward_points > 0)
                    <section class="my-5 rounded-xl border border-amber-200 bg-amber-50 p-4" aria-label="Volunteer reward">
                        <h3 class="font-bold text-[#102E55]">Volunteer Reward · +{{ $activity->volunteer_reward_points }} Civic Rewards points</h3>
                        <p class="mt-1 text-sm text-slate-700">{{ $activity->volunteer_reward_description ?: 'Earn these additional points after an authorized organizer verifies your attendance.' }}</p>
                        @if ($activity->volunteer_reward_conditions)<p class="mt-2 text-sm text-slate-600">Eligibility: {{ $activity->volunteer_reward_conditions }}</p>@endif
                        @if ($registration?->attendance?->is_verified)
                            <p class="mt-2 text-sm font-semibold {{ $registration->attendance->attended ? 'text-emerald-800' : 'text-rose-800' }}">{{ $registration->attendance->attended ? 'Attendance verified · Reward recorded in Civic Impact' : 'Attendance verified: not attended' }}</p>
                        @elseif ($registration?->status === 'registered')
                            <p class="mt-2 text-sm text-slate-600">Attendance is not verified yet. Joining alone does not earn the reward.</p>
                        @endif
                    </section>
                @endif
                <dl>
                    <dt>{{ __('together.activities.date') }}</dt><dd>{{ $activity->starts_at->translatedFormat('M j, Y · H:i') }} – {{ $activity->ends_at->translatedFormat('M j, Y · H:i') }}</dd>
                    <dt>{{ __('together.activities.location') }}</dt><dd>{{ $activity->location }}</dd>
                    <dt>{{ __('together.activities.duration') }}</dt><dd>{{ __('together.time', ['minutes' => $activity->duration_minutes]) }}</dd>
                    @if ($activity->max_participants)
                        <dt>{{ __('together.activities.capacity') }}</dt><dd>{{ $activity->registrations_count }} / {{ $activity->max_participants }}</dd>
                    @endif
                    @if ($activity->registration_deadline)
                        <dt>{{ __('together.activities.deadline') }}</dt><dd>{{ $activity->registration_deadline->translatedFormat('M j, Y · H:i') }}</dd>
                    @endif
                    @if ($activity->minimum_age)
                        <dt>{{ __('together.activities.minimum_age') }}</dt><dd>{{ $activity->minimum_age }}+</dd>
                    @endif
                </dl>
                @if ($activity->required_skills)<h3>{{ __('together.activities.skills') }}</h3><p>{{ $activity->required_skills }}</p>@endif
                @if ($activity->participation_requirements)<h3>{{ __('together.activities.requirements') }}</h3><p>{{ $activity->participation_requirements }}</p>@endif
                <h3>{{ __('together.activities.safety') }}</h3><p>{{ $activity->safety_information }}</p>
                @if ($activity->adult_supervision_required)<p class="pc-status pc-status--pending">{{ __('together.activities.adult_supervision') }}</p>@endif
                <p class="pc-helper">{{ __('together.safety.text') }}</p>

                @auth
                    @if ($registration?->status === 'registered')
                        <p class="pc-status pc-status--approved">{{ __('together.activities.registered') }}</p>
                        <form method="POST" action="{{ route('volunteering.registrations.cancel', $registration) }}">
                            @csrf @method('DELETE')
                            <x-button type="submit" variant="outline">{{ __('together.activities.cancel') }}</x-button>
                        </form>
                    @elseif ($activity->starts_at->isFuture() && (!$activity->registration_deadline || $activity->registration_deadline->isFuture()))
                        <form method="POST" action="{{ route('volunteering.activities.register', $activity) }}" class="pc-community-tool-form">
                            @csrf
                            @if ($activity->minimum_age)
                                <label><input type="checkbox" name="minimum_age_acknowledged" value="1" required> {{ __('together.activities.age_acknowledgement') }}</label>
                            @endif
                            <label><input type="checkbox" name="safety_acknowledged" value="1" required> {{ __('together.activities.safety_acknowledgement') }}</label>
                            @error('activity')<p class="pc-field-error">{{ $message }}</p>@enderror
                            <x-button type="submit" variant="community">{{ __('together.activities.register') }}</x-button>
                        </form>
                    @endif
                @else
                    <x-button :href="route('login')" variant="community">{{ __('together.activities.register') }}</x-button>
                @endauth
            </article>
            <aside class="pc-card pc-community-timeline">
                <h2>{{ __('together.activities.updates') }}</h2>
                @forelse ($activity->updates as $update)
                    <div class="pc-community-timeline-item"><p>{{ $update->message }}</p><span class="pc-caption">{{ $update->created_at->translatedFormat('M j, Y') }}</span></div>
                @empty
                    <p>{{ __('together.activities.no_updates') }}</p>
                @endforelse
            </aside>
        </div>
    </div></section>
</x-layouts.app>
