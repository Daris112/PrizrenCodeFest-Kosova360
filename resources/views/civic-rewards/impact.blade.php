<x-layouts.app :title="__('civic_rewards.page_title')" current="civic-rewards.impact">
    <div class="bg-[#F5F7FA]">
        <div class="mx-auto max-w-6xl space-y-10 px-4 py-8 sm:px-6 lg:px-8 lg:py-12">
            @if ($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-rose-800" role="alert">
                    <p class="font-semibold">{{ __('civic_rewards.request_error') }}</p>
                    <ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @if (session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800" role="status">{{ session('success') }}</div>
            @endif

            <header class="rounded-3xl bg-[#102E55] p-6 text-white shadow-xl sm:p-10">
                <p class="text-sm font-bold uppercase tracking-[0.18em] text-amber-300">{{ __('civic_rewards.brand') }}</p>
                <div class="mt-4 grid gap-8 lg:grid-cols-[1fr_20rem] lg:items-end">
                    <div>
                        <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">{{ __('civic_rewards.page_title') }}</h1>
                        <p class="mt-3 max-w-2xl text-sm leading-6 text-blue-100">{{ __('civic_rewards.page_intro') }}</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/5 p-5">
                        <p class="text-sm font-medium text-blue-100">{{ __('civic_rewards.my_points') }}</p>
                        <p class="mt-1 text-4xl font-extrabold">{{ number_format($balance) }} <span class="text-base font-semibold text-amber-300">{{ __('civic_rewards.points') }}</span></p>
                        <p class="mt-3 text-sm text-blue-100">{{ __('civic_rewards.current_level') }}: <span class="font-bold text-white">{{ $level?->name ?? __('civic_rewards.community_starter') }}</span></p>
                    </div>
                </div>
                <div class="mt-7 max-w-2xl">
                    @if ($nextLevel)
                        <div class="mb-2 flex flex-wrap justify-between gap-2 text-sm">
                            <span>{{ __('civic_rewards.progress_to', ['level' => $nextLevel->name]) }}</span>
                            <span>{{ number_format($pointsToNext) }} {{ __('civic_rewards.points_to_next_short') }}</span>
                        </div>
                        <div class="h-3 overflow-hidden rounded-full bg-white/20" role="progressbar" aria-label="{{ __('civic_rewards.progress_to', ['level' => $nextLevel->name]) }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}">
                            <div class="h-full rounded-full bg-[#C9A044] transition-[width]" style="width: {{ $progress }}%"></div>
                        </div>
                        <p class="mt-2 text-xs text-blue-100">{{ number_format($balance) }} / {{ number_format($nextLevel->minimum_points) }} {{ __('civic_rewards.points') }}</p>
                    @else
                        <p class="font-semibold text-amber-200">{{ __('civic_rewards.impact_leader') }}</p>
                    @endif
                </div>
                <div class="mt-8 grid gap-3 border-t border-white/15 pt-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($levels as $statusLevel)
                        @php($nextThreshold = $levels->get($loop->index + 1)?->minimum_points)
                        <div class="rounded-xl bg-white/5 px-3 py-2.5">
                            <p class="text-xs font-bold text-amber-200">{{ $statusLevel->name }}</p>
                            <p class="mt-1 text-xs text-blue-100">{{ number_format($statusLevel->minimum_points) }}@if ($nextThreshold)–{{ number_format($nextThreshold - 1) }}@else+@endif {{ __('civic_rewards.points') }}</p>
                        </div>
                    @endforeach
                </div>
            </header>

            <section aria-labelledby="earn-points-title">
                <div class="mb-4">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#A47B24]">{{ __('civic_rewards.section_guide') }}</p>
                    <h2 id="earn-points-title" class="mt-1 text-2xl font-extrabold text-[#102E55]">{{ __('civic_rewards.how_to_earn') }}</h2>
                </div>
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    @php($earningTypes = [
                        'community_report_verified' => ['accepted_report', 'file-text'],
                        'community_issue_resolved' => ['resolved_issue', 'check'],
                        'volunteer_activity_attended' => ['verified_attendance', 'heart-handshake'],
                        'community_project_completed' => ['completed_project', 'sparkles'],
                        'environmental_campaign_participation' => ['campaign_participation', 'globe'],
                        'community_activity_organized' => ['completed_activity', 'calendar'],
                    ])
                    @foreach ($earningTypes as $type => [$label, $icon])
                        @php($rule = $pointRules->firstWhere('contribution_type', $type))
                        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 px-4 py-4 last:border-0 sm:px-6">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#F8F3E7] text-[#A47B24]"><x-icon :name="$icon" class="h-5 w-5" /></span>
                                <div><h3 class="font-bold text-[#173D6B]">{{ __('civic_rewards.earn.'.$label) }}</h3><p class="mt-0.5 text-sm text-slate-600">{{ __('civic_rewards.earn.'.$label.'_description') }}</p></div>
                            </div>
                            <span class="shrink-0 rounded-full px-3 py-1.5 text-sm font-bold {{ $rule && $rule->is_active && $rule->points > 0 ? 'bg-amber-50 text-amber-900' : 'bg-slate-100 text-slate-500' }}">
                                @if ($rule && $rule->is_active && $rule->points > 0) +{{ $rule->points }} {{ __('civic_rewards.points') }} @else {{ __('civic_rewards.earn.not_configured') }} @endif
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section aria-labelledby="available-rewards-title">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <div><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#A47B24]">{{ __('civic_rewards.section_catalogue') }}</p><h2 id="available-rewards-title" class="mt-1 text-2xl font-extrabold text-[#102E55]">{{ __('civic_rewards.available_rewards') }}</h2></div>
                    <p class="max-w-xl text-sm text-slate-600">{{ __('civic_rewards.reviewed_rewards') }}</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse ($rewards as $reward)
                        @php($available = $reward->quantity_available === null || $reward->reserved_count < $reward->quantity_available)
                        @php($awaitingPartner = ($reward->eligibility_conditions['fulfillment_state'] ?? null) === 'awaiting_partner')
                        <article class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            @if ($reward->image_path)<img src="{{ route('civic-rewards.reward.image', $reward) }}" alt="" class="mb-4 h-36 w-full rounded-xl object-cover">@endif
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-2"><x-icon :name="in_array($reward->icon, ['file-text', 'heart-handshake', 'sparkles', 'calendar', 'globe', 'check'], true) ? $reward->icon : 'sparkles'" class="h-5 w-5 shrink-0 text-[#C9A044]" /><h3 class="font-bold text-[#102E55]">{{ $reward->display_name ?? $reward->name }}</h3></div>
                                <span class="shrink-0 rounded-full bg-amber-50 px-3 py-1 text-sm font-bold text-amber-900">{{ number_format($reward->points_required) }} {{ __('civic_rewards.points') }}</span>
                            </div>
                            <p class="mt-3 text-sm leading-6 text-slate-600">{{ $reward->display_description ?? $reward->description }}</p>
                            @if ($reward->eligibility_conditions)
                                <p class="mt-3 text-xs leading-5 text-slate-500">{{ $reward->eligibility_conditions['text'] ?? '' }}</p>
                                @if (isset($reward->eligibility_conditions['minimum_verified_contributions']))<p class="mt-1 text-xs text-slate-500">{{ __('civic_rewards.requires_contributions', ['count' => $reward->eligibility_conditions['minimum_verified_contributions']]) }}</p>@endif
                            @endif
                            @if ($reward->redemption_instructions)<p class="mt-2 text-xs text-slate-500">{{ $reward->display_redemption_instructions ?? $reward->redemption_instructions }}</p>@endif
                            @if ($reward->display_translation_needs_review ?? false)<p class="mt-2 text-xs text-amber-800" role="note">Demo translations are drafts pending review by a fluent speaker.</p>@endif
                            <div class="mt-auto pt-4">
                                @if ($awaitingPartner)
                                    <p class="text-xs font-semibold text-amber-800">{{ __('civic_rewards.awaiting_partner_label') }}</p>
                                @elseif (! $reward->is_active)
                                    <p class="text-xs font-semibold text-slate-600">{{ __('civic_rewards.currently_unavailable') }}</p>
                                @elseif ($reward->quantity_available === null)
                                    <p class="text-xs font-semibold text-emerald-700">{{ __('civic_rewards.available') }}</p>
                                @else
                                    <p class="text-xs font-semibold {{ $available ? 'text-emerald-700' : 'text-rose-700' }}">{{ $available ? __('civic_rewards.remaining', ['count' => max(0, $reward->quantity_available - $reward->reserved_count)]) : __('civic_rewards.currently_unavailable') }}</p>
                                @endif
                                @if ($awaitingPartner)
                                    <p class="mt-3 rounded-xl bg-amber-50 p-3 text-xs font-semibold leading-5 text-amber-900">{{ __('civic_rewards.awaiting_partner') }}</p>
                                @elseif ($reward->is_active)
                                    <form method="POST" action="{{ route('civic-rewards.redeem', $reward) }}" class="mt-3">@csrf<input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><button class="w-full rounded-xl bg-[#173D6B] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#102E55] disabled:cursor-not-allowed disabled:opacity-50" @disabled(!$canRedeem || !$available || $availablePoints < $reward->points_required)>{{ __('civic_rewards.request_reward') }}</button>@unless ($canRedeem)<p class="mt-2 text-xs text-slate-500">{{ __('civic_rewards.set_municipality') }}</p>@endunless</form>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-slate-600 sm:col-span-2 lg:col-span-3">{{ __('civic_rewards.no_rewards') }}</p>
                    @endforelse
                </div>
            </section>

            <section aria-labelledby="achievements-title">
                <div class="mb-4"><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#A47B24]">{{ __('civic_rewards.section_recognition') }}</p><h2 id="achievements-title" class="mt-1 text-2xl font-extrabold text-[#102E55]">{{ __('civic_rewards.my_achievements') }}</h2></div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($achievements as $achievement)
                        <article class="rounded-2xl border p-5 {{ $achievement['earned'] ? 'border-amber-300 bg-amber-50' : 'border-slate-200 bg-white' }}">
                            <div class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-full {{ $achievement['earned'] ? 'bg-[#C9A044] text-[#102E55]' : 'bg-slate-100 text-slate-500' }}"><x-icon :name="$achievement['icon']" class="h-5 w-5" /></span><div><h3 class="font-bold text-[#102E55]">{{ $achievement['name'] }}</h3><p class="text-xs font-bold {{ $achievement['earned'] ? 'text-amber-900' : 'text-slate-500' }}">{{ $achievement['earned'] ? __('civic_rewards.earned') : __('civic_rewards.locked') }}</p></div></div>
                            <p class="mt-3 text-sm leading-5 text-slate-600">{{ $achievement['description'] }}</p>
                            @unless ($achievement['earned'])
                                <p class="mt-2 text-xs font-medium text-slate-500">{{ $achievement['requirement'] }}</p>
                                <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="{{ $achievement['name'] }}" aria-valuemin="0" aria-valuemax="{{ $achievement['target'] }}" aria-valuenow="{{ $achievement['progress'] }}"><div class="h-full rounded-full bg-[#C9A044]" style="width: {{ $achievement['target'] > 0 ? round(100 * $achievement['progress'] / $achievement['target']) : 0 }}%"></div></div>
                                <p class="mt-1 text-right text-xs text-slate-500">{{ __('civic_rewards.achievement_progress', ['current' => $achievement['progress'], 'target' => $achievement['target']]) }}</p>
                            @endunless
                        </article>
                    @endforeach
                </div>
            </section>

            <section class="grid gap-8 lg:grid-cols-2">
                <div aria-labelledby="activity-title">
                    <div class="mb-4"><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#A47B24]">{{ __('civic_rewards.section_history') }}</p><h2 id="activity-title" class="mt-1 text-2xl font-extrabold text-[#102E55]">{{ __('civic_rewards.my_activity') }}</h2></div>
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        @forelse ($transactions as $transaction)
                            <article class="flex justify-between gap-4 border-b border-slate-100 px-4 py-4 last:border-0 sm:px-5">
                                <div class="min-w-0"><h3 class="font-bold text-slate-800">{{ \Illuminate\Support\Facades\Lang::has('civic_rewards.contribution_types.'.$transaction->contribution_type) ? __('civic_rewards.contribution_types.'.$transaction->contribution_type) : str($transaction->contribution_type)->replace('_', ' ')->title() }}</h3><p class="mt-1 text-sm leading-5 text-slate-600">{{ $transaction->reason }}</p><p class="mt-1 text-xs text-slate-500">{{ $transaction->created_at?->format('M j, Y') }}@if ($transaction->related_activity) · <a class="font-semibold text-[#173D6B] underline" href="{{ route('volunteering.activities.show', $transaction->related_activity) }}">{{ $transaction->related_activity->title }}</a>@endif</p></div>
                                <strong class="shrink-0 text-sm {{ $transaction->points > 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ $transaction->points > 0 ? '+' : '' }}{{ number_format($transaction->points) }}</strong>
                            </article>
                        @empty
                            <p class="p-5 text-sm text-slate-600">{{ __('civic_rewards.verified_contributions_appear') }}</p>
                        @endforelse
                    </div>
                    @if ($transactions->hasPages())<div class="mt-4">{{ $transactions->links() }}</div>@endif
                </div>
                <div aria-labelledby="redemptions-title">
                    <div class="mb-4"><p class="text-xs font-bold uppercase tracking-[0.16em] text-[#A47B24]">{{ __('civic_rewards.section_requests') }}</p><h2 id="redemptions-title" class="mt-1 text-2xl font-extrabold text-[#102E55]">{{ __('civic_rewards.my_redemptions') }}</h2></div>
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        @forelse ($redemptions as $redemption)
                            <article class="flex justify-between gap-4 border-b border-slate-100 px-4 py-4 last:border-0 sm:px-5"><div><h3 class="font-bold text-slate-800">{{ $redemption->reward->name }}</h3><p class="mt-1 text-xs text-slate-500">{{ $redemption->requested_at->format('M j, Y') }} · {{ number_format($redemption->points_cost) }} {{ __('civic_rewards.points') }}@if ($redemption->fulfilled_at) · {{ __('civic_rewards.fulfilled') }} {{ $redemption->fulfilled_at->format('M j, Y') }}@endif</p></div><span class="h-fit rounded-full px-3 py-1 text-xs font-bold {{ match ($redemption->status) { 'approved', 'fulfilled' => 'bg-emerald-50 text-emerald-800', 'rejected' => 'bg-rose-50 text-rose-800', default => 'bg-amber-50 text-amber-900' } }}">{{ \Illuminate\Support\Facades\Lang::has('civic_rewards.redemption_status.'.$redemption->status) ? __('civic_rewards.redemption_status.'.$redemption->status) : ucfirst($redemption->status) }}</span></article>
                        @empty
                            <p class="p-5 text-sm text-slate-600">{{ __('civic_rewards.no_reward_requests') }}</p>
                        @endforelse
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
