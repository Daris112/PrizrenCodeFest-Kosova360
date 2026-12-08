<x-layouts.dashboard :title="__('police.tickets.title')" current="police.admin.tickets.index">
    <section class="pc-dash-banner">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/police-connect-official-logo-transparent.png') }}" alt="{{ __('police.admin_dashboard.crest_alt') }}" class="pc-police-report-logo h-16 w-16 shrink-0 object-contain">
            <div>
                <p class="pc-eyebrow text-[var(--pc-brand-accent)]">{{ __('police.admin_dashboard.operations') }}</p>
                <h1>{{ __('police.tickets.title') }}</h1>
                <p>{{ __('police.tickets.description') }}</p>
            </div>
        </div>
        <div class="pc-dash-banner-actions">
            <a class="pc-btn pc-btn--outline" href="{{ route('police.admin.dashboard') }}">{{ __('navigation.dashboard_police_overview') }}</a>
        </div>
    </section>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    <section class="pc-card pc-card--padding-md" aria-label="{{ __('police.tickets.filters_title') }}">
        <form method="GET" action="{{ route('police.admin.tickets.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 items-end">
            <label class="pc-field">
                <span class="pc-label text-xs">{{ __('police.tickets.ticket_reference') }}</span>
                <input class="pc-input !min-h-[2.6rem]" type="search" name="ticket_reference" value="{{ $filters['ticket_reference'] ?? '' }}" maxlength="40">
            </label>
            <label class="pc-field">
                <span class="pc-label text-xs">{{ __('police.tickets.report_reference') }}</span>
                <input class="pc-input !min-h-[2.6rem]" type="search" name="report_reference" value="{{ $filters['report_reference'] ?? '' }}" maxlength="40">
            </label>
            <label class="pc-field">
                <span class="pc-label text-xs">{{ __('police.tickets.category') }}</span>
                <select class="pc-input pc-select !min-h-[2.6rem]" name="category">
                    <option value="">{{ __('search.all') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ __('police.categories.'.$category) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="pc-field">
                <span class="pc-label text-xs">{{ __('police.tickets.delivery_status') }}</span>
                <select class="pc-input pc-select !min-h-[2.6rem]" name="status">
                    <option value="">{{ __('search.all') }}</option>
                    <option value="not_sent" @selected(($filters['status'] ?? '') === 'not_sent')>{{ __('police.actions.status.not_sent') }}</option>
                    <option value="sent_to_address" @selected(($filters['status'] ?? '') === 'sent_to_address')>{{ __('police.actions.status.sent_to_address') }}</option>
                </select>
            </label>
            <label class="pc-field">
                <span class="pc-label text-xs">{{ __('police.tickets.issued_from') }}</span>
                <input class="pc-input !min-h-[2.6rem]" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
            </label>
            <label class="pc-field">
                <span class="pc-label text-xs">{{ __('police.tickets.issued_to') }}</span>
                <input class="pc-input !min-h-[2.6rem]" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
            </label>
            <div class="flex items-center gap-2 sm:col-span-2">
                <button class="pc-btn pc-btn--primary !min-h-[2.6rem] w-full text-xs" type="submit">{{ __('search.apply') }}</button>
                <a class="pc-btn pc-btn--outline !min-h-[2.6rem] px-3 text-xs text-slate-500" href="{{ route('police.admin.tickets.index') }}">{{ __('search.clear') }}</a>
            </div>
        </form>
    </section>

    <section class="pc-card pc-card--padding-md space-y-4" aria-labelledby="police-tickets-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
            <div>
                <h2 id="police-tickets-heading" class="text-lg font-bold text-[var(--pc-brand-dark)]">{{ __('police.tickets.list_title') }}</h2>
                <p class="m-0 text-xs text-slate-500">{{ __('police.tickets.count', ['count' => $tickets->total()]) }}</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ auth()->user()->municipality->nameFor(app()->getLocale()) }}</span>
        </div>

        <div class="pc-table-wrap">
            <table class="pc-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('police.tickets.ticket_reference') }}</th>
                        <th scope="col">{{ __('police.tickets.report_reference') }}</th>
                        <th scope="col">{{ __('police.tickets.category') }}</th>
                        <th scope="col">{{ __('police.tickets.recipient') }}</th>
                        <th scope="col">{{ __('police.tickets.licence_plate') }}</th>
                        <th scope="col">{{ __('police.tickets.delivery_address') }}</th>
                        <th scope="col">{{ __('police.tickets.issued_at') }}</th>
                        <th scope="col">{{ __('police.tickets.delivery_status') }}</th>
                        <th scope="col"><span class="sr-only">{{ __('police.tickets.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tickets as $ticket)
                        @php($deliveryStatus = $catalog->deliveryStatus($ticket->type, $ticket->status))
                        <tr>
                            <th scope="row">
                                <a class="font-semibold text-[var(--pc-brand-primary)]" href="{{ route('police.admin.tickets.show', $ticket) }}">{{ $ticket->reference }}</a>
                            </th>
                            <td>
                                <a class="font-medium text-[var(--pc-brand-primary)]" href="{{ route('police.reports.show', $ticket->report) }}">{{ $ticket->report->reference }}</a>
                            </td>
                            <td>{{ __('police.categories.'.$ticket->report_category) }}@if ($ticket->report_subcategory) <span class="text-slate-500">· {{ __('police.subcategories.'.$ticket->report_subcategory) }}</span>@endif</td>
                            <td>{{ $ticket->type === 'traffic_ticket' ? __('police.tickets.vehicle_recipient') : $ticket->recipient_name }}</td>
                            <td>{{ $ticket->vehicle_registration ?: __('police.form.review_empty') }}</td>
                            <td class="max-w-56 whitespace-normal">{{ $ticket->recipient_address ?: __('police.form.review_empty') }}</td>
                            <td><time datetime="{{ $ticket->created_at->toAtomString() }}">{{ $ticket->created_at->translatedFormat('M j, Y · H:i') }}</time></td>
                            <td><x-status-badge :status="$deliveryStatus">{{ __('police.actions.status.'.$deliveryStatus) }}</x-status-badge></td>
                            <td><a class="pc-btn pc-btn--outline !min-h-9 !px-3 !py-1 text-xs" href="{{ route('police.admin.tickets.show', $ticket) }}">{{ __('police.tickets.view_details') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="p-6 text-center text-slate-500">{{ __('police.tickets.none') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $tickets->links() }}</div>
    </section>
</x-layouts.dashboard>
