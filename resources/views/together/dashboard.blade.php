<x-layouts.dashboard :title="__('together.dashboard.title')" current="volunteering.dashboard">
    @php
        $user = auth()->user();
    @endphp

    <!-- Welcome Banner -->
    <section class="pc-dash-banner">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold tracking-wider uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                    <x-icon name="heart-handshake" class="h-3 w-3" />
                    Civic Impact · Together Kosovo
                </span>
                @if ($citizenMunicipality)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-500/20 text-blue-200 border border-blue-500/30">
                        <x-icon name="map-pin" class="h-3 w-3" />
                        {{ $citizenMunicipality->nameFor(app()->getLocale()) }}
                    </span>
                @endif
            </div>
            <h1>{{ __('together.dashboard.title') }}</h1>
            <p>Your civic service record, verified hours, participation badges, and official certificates across Kosovo municipalities.</p>
        </div>
        <div class="pc-dash-banner-actions">
            <a class="pc-btn pc-btn--primary" href="{{ route('volunteering.activities') }}">
                <x-icon name="plus" class="h-4 w-4" />
                <span>{{ __('together.activities.browse') }}</span>
            </a>
            <a class="pc-btn pc-btn--outline" href="{{ route('volunteering.index') }}">
                <x-icon name="arrow-up-right" class="h-4 w-4" />
                <span>Together Kosovo Hub</span>
            </a>
        </div>
    </section>

    <!-- Citizen Navigation Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
        <a href="{{ route('police.reports.index') }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 flex items-center gap-2">
            <x-icon name="shield" class="h-3.5 w-3.5" />
            <span>Police Reports</span>
        </a>
        <a href="{{ route('community.reports.index') }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 flex items-center gap-2">
            <x-icon name="clipboard-list" class="h-3.5 w-3.5" />
            <span>My Community Issues</span>
        </a>
        <a href="{{ route('volunteering.dashboard') }}" class="px-4 py-2 rounded-lg text-xs font-bold bg-[var(--pc-brand-primary)] text-white shadow-sm flex items-center gap-2">
            <x-icon name="heart-handshake" class="h-3.5 w-3.5" />
            <span>Volunteering & Badges</span>
        </a>
        <a href="{{ route('notifications.index') }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100 flex items-center gap-2">
            <x-icon name="bell" class="h-3.5 w-3.5" />
            <span>Notifications</span>
        </a>
    </div>

    <!-- 3-Column Volunteer Stats -->
    <section class="pc-dash-grid-3" aria-label="Volunteer Impact Numbers">
        <article class="pc-dash-kpi">
            <div class="pc-dash-kpi__header">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('together.dashboard.hours') }}</span>
                <div class="pc-dash-kpi__icon bg-emerald-50 text-emerald-600">
                    <x-icon name="clock" class="h-5 w-5" />
                </div>
            </div>
            <strong class="text-emerald-950">{{ number_format($verifiedMinutes / 60, 1) }}</strong>
            <span>Verified service hours</span>
            <small class="text-slate-400">Validated by municipal organizers</small>
        </article>

        <article class="pc-dash-kpi">
            <div class="pc-dash-kpi__header">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('together.dashboard.registrations') }}</span>
                <div class="pc-dash-kpi__icon bg-blue-50 text-[var(--pc-brand-primary)]">
                    <x-icon name="calendar" class="h-5 w-5" />
                </div>
            </div>
            <strong>{{ $registrations->total() }}</strong>
            <span>Registered activities</span>
            <small class="text-slate-400">Drives, cleanups & campaigns</small>
        </article>

        <article class="pc-dash-kpi">
            <div class="pc-dash-kpi__header">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('together.dashboard.achievements') }}</span>
                <div class="pc-dash-kpi__icon bg-amber-50 text-amber-600">
                    <x-icon name="shield" class="h-5 w-5" />
                </div>
            </div>
            <strong class="text-amber-950">{{ $achievements->count() }}</strong>
            <span>Badges earned</span>
            <small class="text-slate-400">Milestones & community honors</small>
        </article>
    </section>

    <!-- Registered Activities Section -->
    <section class="pc-card pc-card--padding-lg space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">{{ __('together.dashboard.registrations') }}</h2>
                <p class="text-xs text-slate-500 m-0">Activities and volunteering drives you have committed to join.</p>
            </div>
            <a href="{{ route('volunteering.activities') }}" class="text-xs font-semibold text-[var(--pc-brand-primary)] hover:underline">
                {{ __('together.activities.browse') }} ↗
            </a>
        </div>

        @if ($registrations->isEmpty())
            <div class="text-center py-12 text-slate-400">
                <x-icon name="heart-handshake" class="h-10 w-10 mx-auto mb-2 opacity-40" />
                <p class="font-bold text-slate-700 text-sm">{{ __('together.dashboard.empty_registrations') }}</p>
                <div class="pt-2">
                    <a href="{{ route('volunteering.activities') }}" class="pc-btn pc-btn--primary !min-h-[2.2rem] text-xs">
                        {{ __('together.activities.browse') }}
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($registrations as $registration)
                    <article class="p-4 rounded-xl border border-slate-200/90 hover:border-[var(--pc-brand-blue-500)] bg-white transition-all space-y-3 flex flex-col justify-between">
                        <div class="space-y-1.5">
                            <span class="text-xs text-slate-400 block">
                                {{ $registration->activity->municipality?->nameFor(app()->getLocale()) }} · {{ $registration->registered_at->translatedFormat('M j, Y') }}
                            </span>
                            <h3 class="text-base font-bold text-slate-900 m-0">
                                <a href="{{ route('volunteering.activities.show', $registration->activity) }}" class="hover:text-[var(--pc-brand-primary)] text-slate-900 no-underline">
                                    {{ $registration->activity->title }}
                                </a>
                            </h3>
                            <p class="text-xs text-slate-600 flex items-center gap-1.5 m-0">
                                <x-icon name="clock" class="h-3.5 w-3.5 text-slate-400" />
                                {{ $registration->activity->starts_at->translatedFormat('M j, Y · H:i') }}
                            </p>
                            @if ($registration->activity->volunteer_reward_enabled && $registration->activity->volunteer_reward_points > 0)
                                <p class="m-0 text-xs font-semibold text-amber-800">+{{ $registration->activity->volunteer_reward_points }} Civic Rewards points</p>
                                @if ($registration->attendance?->is_verified && $registration->attendance?->attended)
                                    <p class="m-0 text-xs text-emerald-800">Attendance verified · reward recorded in Civic Impact.</p>
                                @elseif ($registration->attendance?->is_verified)
                                    <p class="m-0 text-xs text-slate-600">Attendance verified · not eligible for this reward.</p>
                                @else
                                    <p class="m-0 text-xs text-slate-600">Attendance not verified.</p>
                                @endif
                            @endif
                        </div>

                        <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                            @if ($registration->attendance?->is_verified && $registration->attendance?->attended)
                                <span class="pc-status pc-status--approved">
                                    <span class="pc-status-dot"></span>
                                    {{ __('together.time', ['minutes' => $registration->attendance->verified_minutes]) }}
                                </span>
                            @elseif ($registration->status === 'registered')
                                <span class="pc-status pc-status--pending">
                                    <span class="pc-status-dot"></span>
                                    {{ __('together.activities.registered') }}
                                </span>
                            @else
                                <span class="pc-status pc-status--in-progress">
                                    <span class="pc-status-dot"></span>
                                    {{ \Illuminate\Support\Str::headline($registration->status) }}
                                </span>
                            @endif

                            @if ($registration->status === 'registered' && $registration->activity->starts_at->isFuture())
                                <form method="POST" action="{{ route('volunteering.registrations.cancel', $registration) }}" onsubmit="return confirm('Cancel this activity registration?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-600 hover:text-rose-800 font-semibold">
                                        {{ __('together.activities.cancel') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-4">{{ $registrations->links() }}</div>
        @endif
    </section>

    <!-- Achievements & Certificates Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <!-- Badges & Achievements -->
        <section class="pc-card pc-card--padding-lg space-y-4">
            <div class="pb-3 border-b border-slate-100">
                <p class="pc-eyebrow">Milestones</p>
                <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">{{ __('together.dashboard.achievements') }}</h2>
            </div>

            @if ($achievements->isEmpty())
                <div class="text-center py-8 text-slate-400 text-xs">
                    <x-icon name="shield" class="h-8 w-8 mx-auto mb-2 opacity-40" />
                    <p>{{ __('together.dashboard.empty_achievements') }}</p>
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($achievements as $achievement)
                        <div class="p-3 rounded-xl bg-amber-50/60 border border-amber-200/80 flex items-start gap-3">
                            <div class="w-9 h-9 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center font-bold shrink-0">
                                🎖
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 class="text-sm font-bold text-slate-900 m-0">{{ $achievement->name }}</h3>
                                <p class="text-xs text-slate-600 m-0 mt-0.5">{{ $achievement->description }}</p>
                                <span class="text-[11px] text-slate-400 block mt-1">Awarded {{ $achievement->pivot->awarded_at }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- Certificates -->
        <section class="pc-card pc-card--padding-lg space-y-4">
            <div class="pb-3 border-b border-slate-100">
                <p class="pc-eyebrow">Official Verification</p>
                <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">{{ __('together.dashboard.certificates') }}</h2>
            </div>

            @forelse ($certificates as $certificate)
                <div class="p-3.5 rounded-xl border border-slate-200 bg-white flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 m-0">{{ $certificate->title }}</h3>
                        <p class="text-xs font-mono text-slate-500 m-0 mt-0.5">{{ $certificate->reference }}</p>
                    </div>
                    <a href="{{ route('volunteering.certificates.show', $certificate->reference) }}" class="pc-btn pc-btn--outline !min-h-[2.15rem] !py-1 !px-3 text-xs">
                        <span>{{ __('together.dashboard.view_certificate') }}</span>
                        <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
                    </a>
                </div>
            @empty
                <div class="text-center py-8 text-slate-400 text-xs">
                    <x-icon name="file-text" class="h-8 w-8 mx-auto mb-2 opacity-40" />
                    <p>{{ __('together.dashboard.no_certificates') }}</p>
                </div>
            @endforelse
        </section>
    </div>

    <!-- Volunteer Profile Form -->
    <section class="pc-card pc-card--padding-lg space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <p class="pc-eyebrow">Public Directory</p>
                <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">{{ __('together.profile.title') }}</h2>
            </div>
            <a href="{{ route('volunteering.volunteers') }}" class="text-xs font-semibold text-[var(--pc-brand-primary)] hover:underline">
                {{ __('together.dashboard.public_directory') }} ↗
            </a>
        </div>

        <form method="POST" action="{{ route('volunteering.profile.update') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="pc-field md:col-span-2">
                    <label class="pc-label text-xs">{{ __('together.profile.bio') }}</label>
                    <textarea class="pc-input pc-textarea" name="biography" maxlength="1200" rows="3" placeholder="Share your community background and interests...">{{ old('biography', $profile?->biography) }}</textarea>
                </div>

                <div class="pc-field">
                    <label class="pc-label text-xs">{{ __('together.activities.municipality') }}</label>
                    <select class="pc-input pc-select" name="municipality_id">
                        <option value="">— Choose Primary Municipality —</option>
                        @foreach (\App\Models\Municipality::where('is_active', true)->orderBy('name_en')->get() as $m)
                            <option value="{{ $m->id }}" @selected(old('municipality_id', $profile?->municipality_id) == $m->id)>
                                {{ $m->nameFor(app()->getLocale()) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="pc-field">
                    <label class="pc-label text-xs">{{ __('together.profile.photo') }}</label>
                    <input class="pc-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
                </div>
            </div>

            <div class="pt-2 flex items-center justify-between">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_public" value="1" class="rounded text-[var(--pc-brand-primary)]" @checked(old('is_public', $profile?->is_public))>
                    <span>{{ __('together.profile.public') }}</span>
                </label>
                <button type="submit" class="pc-btn pc-btn--primary text-xs">
                    <x-icon name="check" class="h-4 w-4" />
                    <span>{{ __('together.profile.save') }}</span>
                </button>
            </div>
        </form>
    </section>
</x-layouts.dashboard>
