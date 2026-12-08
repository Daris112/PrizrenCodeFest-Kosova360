<x-layouts.dashboard :title="__('civic_rewards.admin.title')" current="civic-rewards.admin.index">
    <div class="mx-auto max-w-6xl space-y-8">
        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-800">{{ session('success') }}</div>
        @endif

        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h1 class="text-2xl font-bold text-[#102E55]">{{ __('civic_rewards.admin.title') }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('civic_rewards.admin.description') }}</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="rounded-lg bg-slate-50 p-4"><p class="text-sm text-slate-500">{{ $isSuperAdmin ? __('civic_rewards.admin.global_ledger_entries') : __('civic_rewards.admin.municipal_ledger_entries') }}</p><p class="text-2xl font-bold">{{ $isSuperAdmin ? $aggregateTransactionCount : $transactions->count() }}</p></div>
                <div class="rounded-lg bg-slate-50 p-4"><p class="text-sm text-slate-500">{{ $isSuperAdmin ? __('civic_rewards.admin.global_pending_requests') : __('civic_rewards.admin.pending_redemptions') }}</p><p class="text-2xl font-bold">{{ $isSuperAdmin ? $aggregatePendingRedemptions : $redemptions->where('status', 'pending')->count() }}</p></div>
                <div class="rounded-lg bg-slate-50 p-4"><p class="text-sm text-slate-500">{{ __('civic_rewards.admin.catalogue_entries') }}</p><p class="text-2xl font-bold">{{ $rewards->count() }}</p></div>
            </div>
        </section>

        <section class="grid gap-6 lg:grid-cols-2">
            <form method="POST" action="{{ route('civic-rewards.admin.catalogue.store') }}" enctype="multipart/form-data" class="space-y-3 rounded-xl border border-slate-200 bg-white p-6">
                @csrf
                <h2 class="text-lg font-bold">{{ __('civic_rewards.admin.add_catalogue_entry') }}</h2>
                <input name="name" required maxlength="140" placeholder="{{ __('civic_rewards.admin.reward_name') }}" class="w-full rounded-lg border-slate-300">
                <textarea name="description" required maxlength="4000" placeholder="{{ __('civic_rewards.admin.description') }}" class="w-full rounded-lg border-slate-300"></textarea>
                <div class="grid gap-3 sm:grid-cols-2"><input type="number" name="points_required" min="1" required placeholder="{{ __('civic_rewards.admin.points_required') }}" class="rounded-lg border-slate-300"><input type="number" name="quantity_available" min="0" placeholder="{{ __('civic_rewards.admin.quantity_unlimited') }}" class="rounded-lg border-slate-300"></div>
                <div class="grid gap-3 sm:grid-cols-2"><label class="text-sm">{{ __('civic_rewards.admin.recognition_icon') }}<select name="icon" class="mt-1 w-full rounded-lg border-slate-300">@foreach(['file-text', 'heart-handshake', 'sparkles', 'calendar', 'globe', 'check'] as $icon)<option value="{{ $icon }}">{{ str($icon)->replace('-', ' ')->title() }}</option>@endforeach</select></label><label class="text-sm">{{ __('civic_rewards.admin.availability') }}<select name="municipality_id" class="mt-1 w-full rounded-lg border-slate-300" @disabled(!$isSuperAdmin)>@if($isSuperAdmin)<option value="">{{ __('civic_rewards.admin.nationwide') }}</option>@foreach($municipalities as $municipality)<option value="{{ $municipality->id }}">{{ $municipality->nameFor(app()->getLocale()) }}</option>@endforeach@else<option value="{{ $municipalityId }}">{{ __('civic_rewards.admin.assigned_municipality') }}</option>@endif</select></label></div>
                <label class="text-sm">{{ __('civic_rewards.admin.reward_image_optional') }}<input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="mt-1 w-full rounded-lg border-slate-300"></label>
                <input type="number" name="minimum_verified_contributions" min="0" placeholder="{{ __('civic_rewards.admin.minimum_contributions_optional') }}" class="w-full rounded-lg border-slate-300">
                <textarea name="redemption_instructions" placeholder="{{ __('civic_rewards.admin.fulfilment_instructions') }}" class="w-full rounded-lg border-slate-300"></textarea>
                <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" checked> {{ __('civic_rewards.admin.active_eligible_citizens') }}</label>
                <button class="rounded-lg bg-[#173D6B] px-4 py-2 font-semibold text-white">{{ __('civic_rewards.admin.create_entry') }}</button>
            </form>

            <div class="space-y-3 rounded-xl border border-slate-200 bg-white p-6">
                <h2 class="text-lg font-bold">{{ __('civic_rewards.admin.reward_catalogue') }}</h2>
                @forelse($rewards as $reward)
                    <form method="POST" action="{{ route('civic-rewards.admin.catalogue.update', $reward) }}" enctype="multipart/form-data" class="space-y-2 border-b border-slate-100 py-3 last:border-0">
                        @csrf @method('PATCH')
                <div class="flex gap-2"><input name="name" value="{{ $reward->name }}" required class="w-full rounded-lg border-slate-300"><select name="icon" class="rounded-lg border-slate-300">@foreach(['file-text', 'heart-handshake', 'sparkles', 'calendar', 'globe', 'check'] as $icon)<option value="{{ $icon }}" @selected($reward->icon === $icon)>{{ str($icon)->replace('-', ' ')->title() }}</option>@endforeach</select></div>
                        <textarea name="description" required class="w-full rounded-lg border-slate-300">{{ $reward->description }}</textarea>
                        @if($reward->image_path)<img src="{{ route('civic-rewards.reward.image', $reward) }}" alt="" class="h-20 w-20 rounded-lg object-cover">@endif
                        <label class="text-sm">{{ __('civic_rewards.admin.replace_reward_image') }}<input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="mt-1 w-full rounded-lg border-slate-300"></label>
                        <div class="grid gap-2 sm:grid-cols-2"><input type="number" name="points_required" min="1" value="{{ $reward->points_required }}" class="rounded-lg border-slate-300"><input type="number" name="quantity_available" min="0" value="{{ $reward->quantity_available }}" placeholder="{{ __('civic_rewards.admin.unlimited_quantity') }}" class="rounded-lg border-slate-300"></div>
                        <input type="number" name="minimum_verified_contributions" min="0" value="{{ $reward->eligibility_conditions['minimum_verified_contributions'] ?? '' }}" placeholder="{{ __('civic_rewards.admin.minimum_contributions_optional') }}" class="w-full rounded-lg border-slate-300">
                        <textarea name="redemption_instructions" placeholder="{{ __('civic_rewards.admin.fulfilment_instructions') }}">{{ $reward->redemption_instructions }}</textarea>
                        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($reward->is_active)> {{ __('civic_rewards.admin.active') }}</label>
                        <button class="rounded-lg border border-[#173D6B] px-3 py-2 text-sm font-semibold text-[#173D6B]">{{ __('civic_rewards.admin.save_changes') }}</button>
                    </form>
                @empty
                    <p class="text-slate-600">{{ __('civic_rewards.admin.no_entries') }}</p>
                @endforelse
            </div>
        </section>

        @if($isSuperAdmin)
            <section class="rounded-xl border border-slate-200 bg-white p-6">
                <h2 class="mb-4 text-lg font-bold">{{ __('civic_rewards.admin.global_configuration') }}</h2>
                <form method="POST" action="{{ route('civic-rewards.admin.configuration.update') }}" class="space-y-5">
                    @csrf @method('PUT')
                    <div class="grid gap-3 sm:grid-cols-2">@foreach($rules as $rule)<label class="text-sm font-medium">{{ __('civic_rewards.contribution_types.'.$rule->contribution_type) }}<input type="number" min="0" max="1000" name="points[{{ $rule->id }}]" value="{{ $rule->points }}" class="mt-1 w-full rounded-lg border-slate-300"></label>@endforeach</div>
                    <div class="grid gap-3 sm:grid-cols-2">@foreach($levels as $level)<label class="text-sm font-medium">{{ $level->name }} threshold<input type="number" min="0" name="levels[{{ $level->id }}]" value="{{ $level->minimum_points }}" class="mt-1 w-full rounded-lg border-slate-300"></label>@endforeach</div>
                    <button class="rounded-lg bg-[#173D6B] px-4 py-2 font-semibold text-white">{{ __('civic_rewards.admin.save_configuration') }}</button>
                </form>
            </section>
        @endif

        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="mb-4 text-lg font-bold">{{ $isSuperAdmin ? __('civic_rewards.admin.municipal_queues') : __('civic_rewards.admin.redemption_review') }}</h2>
            @if($isSuperAdmin)
                <p class="text-sm text-slate-600">{{ __('civic_rewards.admin.aggregate_counts_only') }}</p>
            @else
                <div class="space-y-3">
                    @forelse($redemptions as $redemption)
                        <article class="flex flex-col justify-between gap-3 rounded-lg bg-slate-50 p-4 md:flex-row md:items-center">
                            <div><strong>{{ $redemption->user->name }}</strong> · {{ $redemption->reward->name }}<p class="text-sm text-slate-600">{{ $redemption->points_cost }} points · {{ $redemption->status }}</p></div>
                            @if($redemption->status === 'pending')
                                <form method="POST" action="{{ route('civic-rewards.admin.redemptions.review', $redemption) }}" class="flex flex-wrap gap-2">@csrf @method('PATCH')<input name="reason" required placeholder="{{ __('civic_rewards.admin.decision_reason') }}" class="min-w-40 rounded-lg border-slate-300"><button name="decision" value="approved" class="rounded-lg bg-emerald-700 px-3 py-2 text-white">{{ __('civic_rewards.admin.approve') }}</button><button name="decision" value="rejected" class="rounded-lg bg-rose-700 px-3 py-2 text-white">{{ __('civic_rewards.admin.reject') }}</button></form>
                            @elseif($redemption->status === 'approved')
                                <form method="POST" action="{{ route('civic-rewards.admin.redemptions.fulfill', $redemption) }}">@csrf @method('PATCH')<button class="rounded-lg bg-[#173D6B] px-3 py-2 text-sm font-semibold text-white">{{ __('civic_rewards.admin.mark_fulfilled') }}</button></form>
                            @else
                                <p class="text-sm text-slate-600">{{ ucfirst($redemption->status) }}@if($redemption->fulfilled_at) · {{ $redemption->fulfilled_at->format('M j, Y') }}@else · {{ $redemption->review_reason }}@endif</p>
                            @endif
                        </article>
                    @empty
                        <p class="text-slate-600">{{ __('civic_rewards.admin.no_redemptions') }}</p>
                    @endforelse
                </div>
                {{ $redemptions->links() }}
            @endif
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="mb-4 text-lg font-bold">{{ $isSuperAdmin ? __('civic_rewards.admin.global_aggregates') : __('civic_rewards.admin.recent_transactions') }}</h2>
            <div class="overflow-x-auto">
                @if($isSuperAdmin)
                    <table class="w-full text-left text-sm"><thead><tr class="border-b"><th class="py-2">{{ __('civic_rewards.admin.contribution_type') }}</th><th>{{ __('civic_rewards.admin.transactions') }}</th><th>{{ __('civic_rewards.admin.net_points') }}</th></tr></thead><tbody>@forelse($aggregateStats as $stat)<tr class="border-b border-slate-100"><td class="py-2">{{ __('civic_rewards.contribution_types.'.$stat->contribution_type) }}</td><td>{{ $stat->transaction_count }}</td><td>{{ $stat->point_total }}</td></tr>@empty<tr><td colspan="3" class="py-4">{{ __('civic_rewards.admin.no_aggregate_activity') }}</td></tr>@endforelse</tbody></table>
                @else
                    <table class="w-full text-left text-sm"><thead><tr class="border-b"><th class="py-2">{{ __('civic_rewards.admin.citizen') }}</th><th>{{ __('civic_rewards.admin.contribution') }}</th><th>{{ __('civic_rewards.points') }}</th><th>{{ __('civic_rewards.admin.reason') }}</th><th>{{ __('civic_rewards.admin.date') }}</th></tr></thead><tbody>@forelse($transactions as $transaction)<tr class="border-b border-slate-100"><td class="py-2">{{ $transaction->user->name }}</td><td>{{ __('civic_rewards.contribution_types.'.$transaction->contribution_type) }}</td><td>{{ $transaction->points }}</td><td>{{ $transaction->reason }}</td><td>{{ $transaction->created_at?->format('M j, Y') }}</td></tr>@empty<tr><td colspan="5" class="py-4">{{ __('civic_rewards.admin.no_transactions') }}</td></tr>@endforelse</tbody></table>
                @endif
            </div>
        </section>

        @unless($isSuperAdmin)
            <section class="rounded-xl border border-slate-200 bg-white p-6"><h2 class="mb-3 text-lg font-bold">{{ __('civic_rewards.admin.manual_adjustment') }}</h2><form method="POST" action="{{ route('civic-rewards.admin.adjustments.store') }}" class="grid gap-3 sm:grid-cols-3">@csrf<input type="number" name="user_id" min="1" required placeholder="{{ __('civic_rewards.admin.citizen_user_id') }}" class="rounded-lg border-slate-300"><input type="number" name="points" min="-10000" max="10000" required placeholder="{{ __('civic_rewards.admin.points_adjustment') }}" class="rounded-lg border-slate-300"><input name="reason" required maxlength="1000" placeholder="{{ __('civic_rewards.admin.audit_reason') }}" class="rounded-lg border-slate-300 sm:col-span-3"><button class="w-fit rounded-lg bg-[#173D6B] px-4 py-2 font-semibold text-white">{{ __('civic_rewards.admin.record_adjustment') }}</button></form></section>
        @endunless
    </div>
</x-layouts.dashboard>
