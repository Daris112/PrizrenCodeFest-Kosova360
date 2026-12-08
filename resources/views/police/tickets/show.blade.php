<x-layouts.dashboard :title="__('police.tickets.details_title')" current="police.admin.tickets.index">
    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    @if ($errors->any())
        <ul class="pc-report-form-errors" role="alert">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif

    <section class="pc-dash-banner">
        <div>
            <p class="pc-eyebrow text-[var(--pc-brand-accent)]">{{ __('police.tickets.details_title') }}</p>
            <h1 class="break-all">{{ $ticket->reference }}</h1>
            <p>{{ __('police.tickets.details_description') }}</p>
        </div>
        <div class="pc-dash-banner-actions">
            <x-status-badge :status="$deliveryStatus">{{ __('police.actions.status.'.$deliveryStatus) }}</x-status-badge>
            <a class="pc-btn pc-btn--outline" href="{{ route('police.admin.tickets.index') }}">{{ __('police.tickets.back_to_tickets') }}</a>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        <article class="pc-card pc-card--padding-lg space-y-5 xl:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <p class="pc-eyebrow">{{ __('police.tickets.ticket_reference') }}</p>
                    <h2 class="break-all text-xl font-bold text-[var(--pc-brand-dark)]">{{ $ticket->reference }}</h2>
                </div>
                <div class="text-sm text-slate-600">
                    <span class="font-semibold">{{ __('police.tickets.issued_at') }}:</span>
                    <time datetime="{{ $ticket->created_at->toAtomString() }}">{{ $ticket->created_at->translatedFormat('M j, Y · H:i') }}</time>
                </div>
            </div>

            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ __('police.tickets.original_report') }}</dt>
                    <dd class="mt-1">
                        <a class="font-semibold text-[var(--pc-brand-primary)] underline" href="{{ route('police.reports.show', $ticket->report) }}">{{ $ticket->report->reference }}</a>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ __('police.tickets.violation_category') }}</dt>
                    <dd class="mt-1">{{ __('police.categories.'.$ticket->report_category) }}@if ($ticket->report_subcategory) · {{ __('police.subcategories.'.$ticket->report_subcategory) }}@endif</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ __('police.tickets.recipient') }}</dt>
                    <dd class="mt-1">{{ $ticket->type === 'traffic_ticket' ? __('police.tickets.vehicle_recipient') : $ticket->recipient_name }}</dd>
                </div>
                @if ($ticket->vehicle_registration)
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ __('police.tickets.licence_plate') }}</dt>
                        <dd class="mt-1 font-mono font-semibold">{{ $ticket->vehicle_registration }}</dd>
                    </div>
                @endif
                <div class="sm:col-span-2">
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ __('police.tickets.delivery_address') }}</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $ticket->recipient_address ?: __('police.form.review_empty') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ __('police.tickets.issued_by') }}</dt>
                    <dd class="mt-1">{{ $ticket->creator->name }}</dd>
                </div>
                @if ($sentHistory)
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ __('police.tickets.sent_by') }}</dt>
                        <dd class="mt-1">{{ $sentHistory->changedBy->name }}</dd>
                    </div>
                @endif
                @if ($ticket->type === 'traffic_ticket')
                    <div>
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ __('police.actions.fields.fine_amount') }}</dt>
                        <dd class="mt-1">€{{ number_format((float) $ticket->fine_amount, 2) }}</dd>
                    </div>
                @endif
            </dl>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <h2 class="font-bold text-[var(--pc-brand-dark)]">{{ __('police.actions.fields.rationale') }}</h2>
                <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $ticket->rationale }}</p>
            </div>

            @if ($ticket->internal_note)
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <h2 class="font-bold text-amber-950">{{ __('police.actions.fields.internal_note') }}</h2>
                    <p class="mt-2 whitespace-pre-line text-sm text-amber-900">{{ $ticket->internal_note }}</p>
                </div>
            @endif

            <a class="pc-btn pc-btn--outline" href="{{ route('police.reports.show', $ticket->report) }}">
                <x-icon name="arrow-left" class="h-4 w-4" />
                <span>{{ __('police.tickets.open_report') }} · {{ $ticket->report->reference }}</span>
            </a>
        </article>

        <aside class="space-y-5">
            <section class="pc-card pc-card--padding-md" aria-labelledby="ticket-status-heading">
                <h2 id="ticket-status-heading" class="text-base font-bold text-[var(--pc-brand-dark)]">{{ __('police.tickets.delivery_status') }}</h2>
                <div class="mt-3"><x-status-badge :status="$deliveryStatus">{{ __('police.actions.status.'.$deliveryStatus) }}</x-status-badge></div>
                @if ($deliveryStatus === 'not_sent' && filled($ticket->recipient_address))
                    <form method="POST" action="{{ route('police.admin.tickets.status', $ticket) }}" class="mt-4 space-y-3" data-confirm-message="{{ __('police.tickets.confirm_sent_dialog') }}" onsubmit="return window.confirm(this.dataset.confirmMessage)">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="sent_to_address">
                        <input type="hidden" name="confirm_sent" value="1">
                        <label class="pc-field">
                            <span class="pc-label">{{ __('police.actions.fields.status_explanation') }}</span>
                            <input name="explanation" class="pc-input" maxlength="1000">
                        </label>
                        @error('status')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                        <button type="submit" class="pc-btn pc-btn--primary w-full">{{ __('police.tickets.mark_sent') }}</button>
                    </form>
                @elseif ($deliveryStatus === 'not_sent')
                    <p class="mt-3 text-sm text-amber-800">{{ __('police.tickets.address_missing') }}</p>
                @else
                    <p class="mt-3 text-sm text-slate-600">{{ __('police.tickets.sent_on', ['date' => $sentHistory?->changed_at?->translatedFormat('M j, Y · H:i') ?? '']) }}</p>
                @endif
            </section>

            <section class="pc-card pc-card--padding-md" aria-labelledby="ticket-history-heading">
                <h2 id="ticket-history-heading" class="text-base font-bold text-[var(--pc-brand-dark)]">{{ __('police.tickets.status_history') }}</h2>
                <ol class="mt-4 space-y-4">
                    @foreach ($ticket->histories->sortBy('changed_at') as $history)
                        @php($previousStatus = $history->previous_status ? $catalog->deliveryStatus($ticket->type, $history->previous_status) : null)
                        @php($historyStatus = $catalog->deliveryStatus($ticket->type, $history->new_status))
                        <li class="flex gap-3 text-sm">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-[var(--pc-brand-accent)]"></span>
                            <div>
                                <p class="font-semibold text-slate-800">
                                    @if ($previousStatus)
                                        {{ __('police.actions.status.'.$previousStatus) }} →
                                    @endif
                                    {{ __('police.actions.status.'.$historyStatus) }}
                                </p>
                                <p class="text-slate-500">{{ $history->changedBy->name }} · {{ $history->changed_at->translatedFormat('M j, Y · H:i') }}</p>
                                @if ($history->explanation)<p class="mt-1 whitespace-pre-line text-slate-700">{{ $history->explanation }}</p>@endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </section>
</x-layouts.dashboard>
