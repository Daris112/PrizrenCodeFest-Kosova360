<x-layouts.dashboard :title="__('together.organizer.title')" current="volunteering.organizer">
    <!-- Header Banner -->
    <section class="pc-dash-banner">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold tracking-wider uppercase bg-[var(--pc-brand-accent)]/20 text-[var(--pc-brand-accent)] border border-[var(--pc-brand-accent)]/30">
                    <x-icon name="heart-handshake" class="h-3 w-3" />
                    Civic Mobilization
                </span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    Together Kosovo Organizer
                </span>
            </div>
            <h1>{{ __('together.organizer.title') }}</h1>
            <p>{{ __('together.organizer.intro') }} Organize community cleanup drives, awareness campaigns, and verify citizen volunteer attendance.</p>
        </div>
        <div class="pc-dash-banner-actions">
            <a class="pc-btn pc-btn--primary" href="{{ route('volunteering.activities.create', auth()->user()->role === 'super_admin' && $municipalityContext ? ['municipality_id' => $municipalityContext] : []) }}">
                <x-icon name="plus" class="h-4 w-4" />
                <span>{{ __('together.organizer.create') }}</span>
            </a>
            <a class="pc-btn pc-btn--outline" href="{{ route('volunteering.campaigns.create', auth()->user()->role === 'super_admin' && $municipalityContext ? ['municipality_id' => $municipalityContext] : []) }}">
                <x-icon name="plus" class="h-4 w-4" />
                <span>{{ __('together.campaigns.create') }}</span>
            </a>
            @if (in_array(auth()->user()->role, ['municipal_staff', 'municipal_admin', 'super_admin'], true))
                <a class="pc-btn pc-btn--outline" href="{{ route('projects.review.queue', auth()->user()->role === 'super_admin' && $municipalityContext ? ['municipality_id' => $municipalityContext] : []) }}">
                    <x-icon name="lightbulb" class="h-4 w-4" />
                    <span>{{ __('together.projects.review_queue') }}</span>
                </a>
            @endif
        </div>
    </section>

    <!-- Approval Queues if any -->
    @if ($pending->isNotEmpty() || $pendingCampaigns->isNotEmpty())
        <section class="pc-card pc-card--padding-lg space-y-4 border-amber-200 bg-amber-50/20">
            <div class="pb-3 border-b border-amber-200/60">
                <p class="pc-eyebrow text-amber-800">Pending Review</p>
                <h2 class="text-lg font-bold text-slate-900">Items Awaiting Municipal Approval</h2>
            </div>

            <div class="space-y-3">
                @foreach ($pending as $activity)
                    <article class="p-4 rounded-xl border border-amber-200 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <span class="text-xs font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200">Activity Submission</span>
                            <h3 class="text-base font-bold text-slate-900 mt-1 m-0">{{ $activity->title }}</h3>
                            <p class="text-xs text-slate-500 m-0 mt-0.5">{{ $activity->municipality?->nameFor(app()->getLocale()) }} · Organized by {{ $activity->organizer->name }}</p>
                        </div>
                        <form method="POST" action="{{ route('volunteering.activities.approve', $activity) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="pc-btn pc-btn--community !min-h-[2.2rem] !py-1 !px-3 text-xs">
                                <x-icon name="check" class="h-3.5 w-3.5" />
                                <span>{{ __('together.organizer.approve') }}</span>
                            </button>
                        </form>
                    </article>
                @endforeach

                @foreach ($pendingCampaigns as $campaign)
                    <article class="p-4 rounded-xl border border-amber-200 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <span class="text-xs font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200">Campaign Submission</span>
                            <h3 class="text-base font-bold text-slate-900 mt-1 m-0">{{ $campaign->title }}</h3>
                            <p class="text-xs text-slate-500 m-0 mt-0.5">{{ $campaign->municipality?->nameFor(app()->getLocale()) }} · Organized by {{ $campaign->organizer->name }}</p>
                        </div>
                        <form method="POST" action="{{ route('volunteering.campaigns.approve', $campaign) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="pc-btn pc-btn--community !min-h-[2.2rem] !py-1 !px-3 text-xs">
                                <x-icon name="check" class="h-3.5 w-3.5" />
                                <span>{{ __('together.organizer.approve') }}</span>
                            </button>
                        </form>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Managed Volunteer Activities -->
    <section class="pc-card pc-card--padding-lg space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <p class="pc-eyebrow">Active Pipeline</p>
                <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">{{ __('together.activities.title') }}</h2>
                <p class="text-xs text-slate-500 m-0">Managed activities, participant counts, and attendance sheets.</p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700">
                {{ $activities->total() }} drives
            </span>
        </div>

        @if ($activities->isEmpty())
            <div class="text-center py-12 text-slate-400">
                <x-icon name="heart-handshake" class="h-10 w-10 mx-auto mb-2 opacity-40" />
                <p class="font-bold text-slate-700 text-sm">{{ __('together.organizer.empty') }}</p>
                <p class="text-xs text-slate-400 mt-1">Create an activity to start rallying community volunteers.</p>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($activities as $activity)
                    <article class="p-4 rounded-xl border border-slate-200/90 hover:border-[var(--pc-brand-blue-500)] bg-white transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-semibold text-slate-700">
                                    {{ $activity->municipality?->nameFor(app()->getLocale()) }}
                                </span>
                                <span class="text-slate-400">·</span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                    {{ \Illuminate\Support\Str::headline($activity->status) }}
                                </span>
                            </div>
                            <h3 class="text-base font-bold text-slate-900 m-0">
                                <a href="{{ route('volunteering.activities.show', $activity) }}" class="hover:text-[var(--pc-brand-primary)] text-slate-900 no-underline">
                                    {{ $activity->title }}
                                </a>
                            </h3>
                            <p class="text-xs text-slate-500 m-0">
                                <strong class="text-slate-800">{{ $activity->registrations_count }}</strong> registered {{ __('together.organizer.participants') }}
                                · Scheduled {{ $activity->starts_at->translatedFormat('M j, Y · H:i') }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                            @if (auth()->user()->can('manage', $activity))
                                <a href="{{ route('volunteering.activities.attendance', $activity) }}" class="pc-btn pc-btn--primary !min-h-[2.15rem] !py-1 !px-3 text-xs">
                                    <x-icon name="check" class="h-3.5 w-3.5" />
                                    <span>{{ __('together.activities.attendance') }}</span>
                                </a>
                                @if ($activity->status === 'published' && $activity->ends_at->isPast())
                                    <form method="POST" action="{{ route('volunteering.activities.complete', $activity) }}">
                                        @csrf
                                        <button type="submit" class="pc-btn pc-btn--community !min-h-[2.15rem] !py-1 !px-3 text-xs">
                                            <span>{{ __('together.activities.mark_completed') }}</span>
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                        @if (auth()->user()->can('manage', $activity) && $activity->starts_at->isFuture() && in_array($activity->status, ['pending_review', 'published'], true))
                            <details class="w-full rounded-lg border border-slate-200 p-3 sm:col-span-2">
                                <summary class="cursor-pointer text-sm font-semibold text-[#173D6B]">Volunteer Rewards settings</summary>
                                <form method="POST" action="{{ route('volunteering.activities.rewards.update', $activity) }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="volunteer_reward_enabled" value="0">
                                    <label class="flex items-center gap-2 text-sm font-medium sm:col-span-2"><input type="checkbox" name="volunteer_reward_enabled" value="1" @checked($activity->volunteer_reward_enabled)> Enable volunteer reward points</label>
                                    <label class="text-sm">Additional points for verified completion<input type="number" name="volunteer_reward_points" min="1" max="1000" value="{{ $activity->volunteer_reward_enabled ? $activity->volunteer_reward_points : '' }}" class="mt-1 w-full rounded-lg border-slate-300"></label>
                                    <label class="text-sm">Reward description<input name="volunteer_reward_description" maxlength="1000" value="{{ $activity->volunteer_reward_description }}" class="mt-1 w-full rounded-lg border-slate-300"></label>
                                    <label class="text-sm sm:col-span-2">Eligibility or completion conditions<textarea name="volunteer_reward_conditions" maxlength="1000" rows="2" class="mt-1 w-full rounded-lg border-slate-300">{{ $activity->volunteer_reward_conditions }}</textarea></label>
                                    <button class="w-fit rounded-lg bg-[#173D6B] px-4 py-2 text-sm font-semibold text-white">Save reward settings</button>
                                </form>
                            </details>
                        @endif
                    </article>
                @endforeach
            </div>
            <div class="mt-4">{{ $activities->links() }}</div>
        @endif
    </section>

    <!-- Managed Campaigns -->
    <section class="pc-card pc-card--padding-lg space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <p class="pc-eyebrow">Civic Awareness</p>
                <h2 class="text-lg font-bold text-[var(--pc-brand-dark)]">{{ __('together.campaigns.title') }}</h2>
            </div>
        </div>

        @if ($campaigns->isEmpty())
            <p class="text-xs text-slate-400 py-4 text-center italic">{{ __('together.campaigns.empty') }}</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($campaigns as $campaign)
                    <div class="p-4 rounded-xl border border-slate-200 bg-white space-y-2 flex flex-col justify-between">
                        <div>
                            <span class="text-xs text-slate-400 block">{{ $campaign->municipality?->nameFor(app()->getLocale()) }} · {{ \Illuminate\Support\Str::headline($campaign->status) }}</span>
                            <h3 class="text-base font-bold text-slate-900 m-0">{{ $campaign->title }}</h3>
                        </div>
                        <div class="pt-2">
                            <a href="{{ route('volunteering.campaigns.show', $campaign) }}" class="pc-btn pc-btn--outline !min-h-[2.15rem] !py-1 !px-3 text-xs">
                                <span>{{ __('together.activities.view') }}</span>
                                <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.dashboard>
