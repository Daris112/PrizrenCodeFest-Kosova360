@if ($canViewEnforcementActions)
    <section class="pc-card pc-card--padding-lg pc-stack" aria-labelledby="enforcement-actions-heading">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="space-y-2">
                <p class="pc-eyebrow">{{ __('police.actions.eyebrow') }}</p>
                <h2 id="enforcement-actions-heading" class="pc-section-title">{{ __('police.actions.title') }}</h2>
                <p class="pc-description">{{ __('police.actions.demo_notice') }}</p>
            </div>
            <span class="inline-flex rounded-full border border-amber-300 bg-amber-50 px-3 py-1 text-xs font-bold uppercase tracking-wide text-amber-900">
                {{ __('police.actions.demo_badge') }}
            </span>
        </div>

        @unless ($enforcementActionsReady)
            <p id="enforcement-actions-setup-pending" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950" role="status">
                {{ __('police.actions.setup_pending') }}
            </p>
        @endunless

        @if ($canManageEnforcementActions)
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:p-5">
                <h3 class="text-base font-bold text-[var(--pc-brand-dark)]">{{ __('police.actions.create_title') }}</h3>
                <p class="mt-1 text-sm text-slate-600">{{ __('police.actions.create_help') }}</p>
                @if ($errors->any())
                    <ul class="pc-report-form-errors mt-4" role="alert">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @endif

                @if ($actionSelection['available'] !== [])
                    @php($selectedActionType = old('action_type', $actionSelection['suggested']))
                    <form method="POST" action="{{ route('police.admin.reports.actions.store', ['report' => $report->reference]) }}" class="mt-5 space-y-5" data-enforcement-action-form>
                        @csrf
                        <input type="hidden" name="submission_key" value="{{ old('submission_key', (string) \Illuminate\Support\Str::uuid()) }}">

                        <section class="rounded-xl border border-slate-200 bg-white p-4" aria-labelledby="action-report-context">
                            <h4 id="action-report-context" class="text-sm font-bold text-[var(--pc-brand-dark)]">{{ __('police.actions.report_context') }}</h4>
                            <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                                <div>
                                    <dt class="font-semibold text-slate-600">{{ __('police.actions.fields.category') }}</dt>
                                    <dd class="mt-1">{{ __('police.categories.'.$report->category) }}@if($report->subcategory) · {{ __('police.subcategories.'.$report->subcategory) }}@endif</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-600">{{ __('police.actions.fields.incident') }}</dt>
                                    <dd class="mt-1">{{ $report->incident_date?->translatedFormat('M j, Y') ?? __('police.form.review_empty') }}{{ $report->incident_time ? ' · '.substr((string) $report->incident_time, 0, 5) : '' }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-600">{{ __('police.actions.fields.location') }}</dt>
                                    <dd class="mt-1">{{ $report->location_description ?: __('police.form.review_empty') }}</dd>
                                </div>
                                <div>
                                    <dt class="font-semibold text-slate-600">{{ __('police.actions.fields.municipality') }}</dt>
                                    <dd class="mt-1">{{ $report->municipalityNameFor(app()->getLocale()) ?: __('police.form.review_empty') }}</dd>
                                </div>
                                <div class="sm:col-span-2">
                                    <dt class="font-semibold text-slate-600">{{ __('police.actions.report_description') }}</dt>
                                    <dd class="mt-1 whitespace-pre-line">{{ $report->description }}</dd>
                                </div>
                                <div class="sm:col-span-2">
                                    <dt class="font-semibold text-slate-600">{{ __('police.actions.fields.evidence') }}</dt>
                                    <dd class="mt-1">{{ $report->attachments->pluck('original_name')->implode(', ') ?: __('report_attachments.none') }}</dd>
                                </div>
                            </dl>
                        </section>

                        <div>
                            <label for="enforcement-action-type" class="pc-label">{{ __('police.actions.fields.action_type') }}</label>
                            <select id="enforcement-action-type" name="action_type" class="pc-input" required data-enforcement-action-type>
                                @foreach ($actionSelection['available'] as $type)
                                    <option value="{{ $type }}" @selected(old('action_type', $actionSelection['suggested']) === $type)>
                                        {{ __('police.actions.types.'.$type) }}@if ($actionSelection['suggested'] === $type) · {{ __('police.actions.suggested') }}@endif
                                    </option>
                                @endforeach
                            </select>
                            @error('action_type')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div data-action-fields="traffic_ticket" class="space-y-4 sm:col-span-2" @if ($selectedActionType !== 'traffic_ticket') hidden @endif>
                                <h4 class="text-sm font-bold text-[var(--pc-brand-dark)]">{{ __('police.tickets.delivery_address') }} <span class="text-red-600">*</span></h4>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <label class="pc-field">
                                        <span class="pc-label">{{ __('police.actions.fields.vehicle_registration') }} <span class="text-red-600">*</span></span>
                                        <input class="pc-input" name="vehicle_registration" value="{{ old('vehicle_registration', data_get($report->category_details, 'vehicle_plate')) }}" maxlength="32" data-required-for-action="traffic_ticket" @if ($selectedActionType === 'traffic_ticket') required @endif>
                                    </label>
                                    <label class="pc-field">
                                        <span class="pc-label">{{ __('police.actions.fields.fine_amount') }} (€) <span class="text-red-600">*</span></span>
                                        <input class="pc-input" type="number" name="fine_amount" min="0.01" max="10000" step="0.01" value="{{ old('fine_amount') }}" data-required-for-action="traffic_ticket" @if ($selectedActionType === 'traffic_ticket') required @endif>
                                    </label>
                                    <label class="pc-field">
                                        <span class="pc-label">{{ __('police.tickets.delivery_street') }} <span class="text-red-600">*</span></span>
                                        <input class="pc-input" name="delivery_street" value="{{ old('delivery_street') }}" maxlength="160" autocomplete="street-address" data-required-for-action="traffic_ticket" @if ($selectedActionType === 'traffic_ticket') required @endif>
                                        @error('delivery_street')<span class="pc-field-error" role="alert">{{ $message }}</span>@enderror
                                    </label>
                                    <label class="pc-field">
                                        <span class="pc-label">{{ __('police.tickets.delivery_building_number') }} <span class="text-red-600">*</span></span>
                                        <input class="pc-input" name="delivery_building_number" value="{{ old('delivery_building_number') }}" maxlength="32" data-required-for-action="traffic_ticket" @if ($selectedActionType === 'traffic_ticket') required @endif>
                                        @error('delivery_building_number')<span class="pc-field-error" role="alert">{{ $message }}</span>@enderror
                                    </label>
                                    <label class="pc-field">
                                        <span class="pc-label">{{ __('police.tickets.delivery_municipality') }} <span class="text-red-600">*</span></span>
                                        <input class="pc-input" name="delivery_municipality" value="{{ old('delivery_municipality') }}" maxlength="120" data-required-for-action="traffic_ticket" @if ($selectedActionType === 'traffic_ticket') required @endif>
                                        @error('delivery_municipality')<span class="pc-field-error" role="alert">{{ $message }}</span>@enderror
                                    </label>
                                    <label class="pc-field">
                                        <span class="pc-label">{{ __('police.tickets.delivery_additional_details') }}</span>
                                        <input class="pc-input" name="delivery_additional_details" value="{{ old('delivery_additional_details') }}" maxlength="200">
                                        @error('delivery_additional_details')<span class="pc-field-error" role="alert">{{ $message }}</span>@enderror
                                    </label>
                                </div>
                                @error('confirm_delivery_address')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                                <label class="flex items-start gap-3 text-sm text-slate-700">
                                    <input type="checkbox" name="confirm_delivery_address" value="1" @checked(old('confirm_delivery_address')) class="mt-1" data-required-for-action="traffic_ticket" @if ($selectedActionType === 'traffic_ticket') required @endif>
                                    <span>{{ __('police.tickets.confirm_delivery_address') }}</span>
                                </label>
                                <label class="flex items-start gap-3 text-sm text-slate-700">
                                    <input type="checkbox" name="confirm_vehicle_registration" value="1" @checked(old('confirm_vehicle_registration')) class="mt-1" data-required-for-action="traffic_ticket" @if ($selectedActionType === 'traffic_ticket') required @endif>
                                    <span>{{ __('police.actions.confirm_vehicle_registration') }}</span>
                                </label>
                                @error('vehicle_registration')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                                @error('confirm_vehicle_registration')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                                @error('fine_amount')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                            </div>

                            <div data-action-fields="address_notice" class="space-y-4" @if ($selectedActionType !== 'address_notice') hidden @endif>
                                <p class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-950">{{ __('police.actions.recipient_warning') }}</p>
                                <label class="pc-field">
                                    <span class="pc-label">{{ __('police.actions.fields.recipient_name') }}</span>
                                    <input class="pc-input" name="recipient_name" value="{{ old('recipient_name') }}" maxlength="160" data-required-for-action="address_notice" @if ($selectedActionType === 'address_notice') required @endif>
                                </label>
                                @error('recipient_name')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                                <label class="pc-field">
                                    <span class="pc-label">{{ __('police.tickets.delivery_address') }}</span>
                                    <textarea class="pc-textarea" name="recipient_address" rows="3" maxlength="500" data-required-for-action="address_notice" @if ($selectedActionType === 'address_notice') required @endif>{{ old('recipient_address') }}</textarea>
                                </label>
                                @error('recipient_address')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                                <label class="flex items-start gap-3 text-sm text-slate-700">
                                    <input type="checkbox" name="confirm_recipient_details" value="1" @checked(old('confirm_recipient_details')) class="mt-1" data-required-for-action="address_notice" @if ($selectedActionType === 'address_notice') required @endif>
                                    <span>{{ __('police.actions.confirm_recipient_details') }}</span>
                                </label>
                                @error('confirm_recipient_details')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div>
                            <label for="action-rationale" class="pc-label">{{ __('police.actions.fields.rationale') }}</label>
                            <textarea id="action-rationale" class="pc-textarea" name="rationale" rows="4" maxlength="2000" required>{{ old('rationale') }}</textarea>
                            @error('rationale')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                        </div>

                        @if ($report->attachments->isNotEmpty())
                            <fieldset class="space-y-3">
                                <legend class="pc-label">{{ __('police.actions.fields.evidence') }}</legend>
                                <p class="text-sm text-slate-600">{{ __('police.actions.evidence_help') }}</p>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    @foreach ($report->attachments as $attachment)
                                        <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-3 text-sm">
                                            <input type="checkbox" name="evidence_attachment_ids[]" value="{{ $attachment->id }}" @checked(in_array((string) $attachment->id, (array) old('evidence_attachment_ids', []), true)) class="mt-1">
                                            <span>{{ $attachment->original_name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('evidence_attachment_ids')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                            </fieldset>
                        @endif

                        <label class="pc-field">
                            <span class="pc-label">{{ __('police.actions.fields.internal_note') }}</span>
                            <textarea class="pc-textarea" name="internal_note" rows="3" maxlength="5000">{{ old('internal_note') }}</textarea>
                            <span class="text-xs text-slate-500">{{ __('police.actions.internal_note_help') }}</span>
                        </label>
                        @error('internal_note')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror

                        <label class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                            <input type="checkbox" name="confirm_demo" value="1" @checked(old('confirm_demo')) required class="mt-1">
                            <span>{{ __('police.actions.confirm_demo') }}</span>
                        </label>
                        @error('confirm_demo')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror

                        <button
                            type="submit"
                            class="pc-btn pc-btn--primary"
                            data-action-submit
                            data-ticket-label="{{ __('police.actions.issue_ticket') }}"
                            data-record-label="{{ __('police.actions.record_action') }}"
                            @disabled(! $enforcementActionsReady)
                            @if (! $enforcementActionsReady) aria-describedby="enforcement-actions-setup-pending" @endif
                        >{{ $selectedActionType === 'traffic_ticket' ? __('police.actions.issue_ticket') : __('police.actions.record_action') }}</button>
                    </form>
                @else
                    <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">{{ __('police.actions.no_actions_available') }}</p>
                @endif
            </div>
        @endif

        @if ($enforcementActionsReady)
            <div class="space-y-4">
                <h3 class="text-base font-bold text-[var(--pc-brand-dark)]">{{ __('police.actions.history_title') }}</h3>
                @forelse ($enforcementActions as $action)
                <article class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                    <header class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('police.actions.fields.reference') }}</p>
                            <h4 class="mt-1 font-bold text-[var(--pc-brand-dark)]">{{ $action->reference }}</h4>
                            <p class="mt-1 text-sm text-slate-600">{{ __('police.actions.types.'.$action->type) }}</p>
                        </div>
                        @php($displayStatus = $actionCatalog->deliveryStatus($action->type, $action->status))
                        <x-status-badge :status="$displayStatus">{{ __('police.actions.status.'.$displayStatus) }}</x-status-badge>
                    </header>

                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                        <div><dt class="font-semibold text-slate-600">{{ __('police.actions.fields.category') }}</dt><dd class="mt-1">{{ __('police.categories.'.$action->report_category) }}@if($action->report_subcategory) · {{ __('police.subcategories.'.$action->report_subcategory) }}@endif</dd></div>
                        <div><dt class="font-semibold text-slate-600">{{ __('police.actions.fields.incident') }}</dt><dd class="mt-1">{{ $action->incident_date?->translatedFormat('M j, Y') ?? __('police.form.review_empty') }}{{ $action->incident_time ? ' · '.substr((string) $action->incident_time, 0, 5) : '' }}</dd></div>
                        <div><dt class="font-semibold text-slate-600">{{ __('police.actions.fields.location') }}</dt><dd class="mt-1">{{ $action->incident_location ?: __('police.form.review_empty') }}</dd></div>
                        <div><dt class="font-semibold text-slate-600">{{ __('police.actions.fields.municipality') }}</dt><dd class="mt-1">{{ $report->municipalityNameFor(app()->getLocale()) ?: $action->municipality ?: __('police.form.review_empty') }}</dd></div>
                        <div><dt class="font-semibold text-slate-600">{{ __('police.actions.fields.created_by') }}</dt><dd class="mt-1">{{ $action->creator->name }} · {{ $action->created_at->translatedFormat('M j, Y · H:i') }}</dd></div>
                        @if ($action->type === 'traffic_ticket')
                            <div><dt class="font-semibold text-slate-600">{{ __('police.actions.fields.vehicle_registration') }}</dt><dd class="mt-1">{{ $action->vehicle_registration }}</dd></div>
                            <div class="sm:col-span-2"><dt class="font-semibold text-slate-600">{{ __('police.tickets.delivery_address') }}</dt><dd class="mt-1 whitespace-pre-line">{{ $action->recipient_address ?: __('police.form.review_empty') }}</dd></div>
                            <div><dt class="font-semibold text-slate-600">{{ __('police.actions.fields.fine_amount') }}</dt><dd class="mt-1">€{{ number_format((float) $action->fine_amount, 2) }}</dd></div>
                        @elseif ($action->type === 'address_notice')
                            <div><dt class="font-semibold text-slate-600">{{ __('police.actions.fields.recipient_name') }}</dt><dd class="mt-1">{{ $action->recipient_name }}</dd></div>
                            <div><dt class="font-semibold text-slate-600">{{ __('police.tickets.delivery_address') }}</dt><dd class="mt-1 whitespace-pre-line">{{ $action->recipient_address }}</dd></div>
                        @endif
                    </dl>

                    <div class="mt-4">
                        <h5 class="text-sm font-bold text-slate-800">{{ __('police.actions.fields.rationale') }}</h5>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $action->rationale }}</p>
                    </div>
                    @if ($action->internal_note)
                        <div class="mt-4 rounded-xl bg-slate-50 p-3">
                            <h5 class="text-sm font-bold text-slate-800">{{ __('police.actions.fields.internal_note') }}</h5>
                            <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $action->internal_note }}</p>
                        </div>
                    @endif

                    @if ($canManageEnforcementActions && in_array($action->type, ['traffic_ticket', 'address_notice'], true))
                        <div class="mt-4">
                            <a class="pc-text-link" href="{{ route('police.admin.tickets.show', $action) }}">{{ __('police.tickets.view_details') }}</a>
                        </div>
                    @endif

                    @if ($action->evidence->isNotEmpty())
                        <div class="mt-4">
                            <h5 class="text-sm font-bold text-slate-800">{{ __('police.actions.fields.evidence') }}</h5>
                            <div class="pc-report-attachment-grid mt-2">
                                @foreach ($action->evidence as $attachment)
                                    <x-report-attachment-preview
                                        :attachment="$attachment"
                                        :preview-url="route('police.reports.attachments.preview', ['report' => $report->reference, 'attachment' => $attachment->id])"
                                        :download-url="route('police.reports.attachments.download', ['report' => $report->reference, 'attachment' => $attachment->id])"
                                    />
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="mt-5 border-t border-slate-200 pt-4">
                        <h5 class="text-sm font-bold text-slate-800">{{ __('police.actions.history_title') }}</h5>
                        <ol class="mt-3 space-y-3">
                            @foreach ($action->histories as $history)
                                <li class="flex gap-3 text-sm">
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-[var(--pc-brand-accent)]"></span>
                                    <div>
                                        <p class="font-semibold text-slate-800">
                                            @if ($history->previous_status)
                                                {{ __('police.actions.status.'.$actionCatalog->deliveryStatus($action->type, $history->previous_status)) }} →
                                            @endif
                                            {{ __('police.actions.status.'.$actionCatalog->deliveryStatus($action->type, $history->new_status)) }}
                                        </p>
                                        <p class="text-slate-500">{{ $history->changedBy->name }} · {{ $history->changed_at->translatedFormat('M j, Y · H:i') }}</p>
                                        @if ($history->explanation)<p class="mt-1 whitespace-pre-line text-slate-700">{{ $history->explanation }}</p>@endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    @if ($canManageEnforcementActions && ($actionStatusOptions[$action->id] ?? []) !== [])
                        <form method="POST" action="{{ route('police.admin.reports.actions.status', ['report' => $report->reference, 'action' => $action->id]) }}" class="mt-5 grid gap-3 border-t border-slate-200 pt-4 sm:grid-cols-2" @if (in_array($action->type, ['traffic_ticket', 'address_notice'], true)) data-confirm-message="{{ __('police.tickets.confirm_sent_dialog') }}" onsubmit="return window.confirm(this.dataset.confirmMessage)" @endif>
                            @csrf
                            @method('PATCH')
                            @if (in_array($action->type, ['traffic_ticket', 'address_notice'], true))
                                <input type="hidden" name="confirm_sent" value="1">
                            @endif
                            <label class="pc-field">
                                <span class="pc-label">{{ __('police.actions.fields.new_status') }}</span>
                                <select name="status" class="pc-input" required>
                                    <option value="">{{ __('police.form.choose_category') }}</option>
                                    @foreach ($actionStatusOptions[$action->id] as $status)
                                        <option value="{{ $status }}">{{ __('police.actions.status.'.$status) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="pc-field">
                                <span class="pc-label">{{ __('police.actions.fields.status_explanation') }}</span>
                                <input name="explanation" class="pc-input" maxlength="1000">
                            </label>
                            <button type="submit" class="pc-btn pc-btn--outline sm:col-span-2">{{ __('police.actions.update_status') }}</button>
                        </form>
                    @endif
                </article>
                @empty
                    <p class="pc-description">{{ __('police.actions.no_history') }}</p>
                @endforelse
            </div>
        @endif
    </section>

    @if ($canManageEnforcementActions)
        @push('scripts')
            <script>
                document.querySelectorAll('[data-enforcement-action-form]').forEach((form) => {
                    const select = form.querySelector('[data-enforcement-action-type]');
                    const submit = form.querySelector('[data-action-submit]');
                    const updateFields = () => {
                        form.querySelectorAll('[data-action-fields]').forEach((group) => {
                            const visible = group.dataset.actionFields === select.value;
                            group.hidden = !visible;
                            group.querySelectorAll('[data-required-for-action]').forEach((field) => {
                                field.required = visible;
                                field.disabled = !visible;
                            });
                        });
                        submit.textContent = select.value === 'traffic_ticket'
                            ? submit.dataset.ticketLabel
                            : submit.dataset.recordLabel;
                    };
                    select.addEventListener('change', updateFields);
                    updateFields();
                });
            </script>
        @endpush
    @endif
@endif
