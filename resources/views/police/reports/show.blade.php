<x-layouts.app :title="$report->reference" current="police.index">
    <section class="pc-page pc-police-report-review">
        <div class="pc-container pc-police-casefile">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('police.my_reports.title'), 'href' => route('police.reports.index')],
                ['label' => $report->reference],
            ]" class="mb-6" />

            <!-- Report Header Card -->
            <div class="pc-police-casefile__record">
                <div class="pc-police-casefile__header">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="pc-police-casefile__reference">
                                {{ $report->reference }}
                            </span>
                            @if ($report->is_anonymous)
                                <span class="pc-police-casefile__anonymous">
                                    <x-icon name="shield" class="w-3 h-3" /> {{ __('police.staff_inbox.anonymous') }}
                                </span>
                            @endif
                        </div>
                        <h1 data-police-translation-field="title" data-original="{{ $report->title }}" data-translated="{{ $translatedFields['title'] ?? '' }}" class="text-2xl sm:text-3xl font-extrabold text-[var(--pc-brand-dark)] tracking-tight">
                            {{ $translatedFields['title'] ?? $report->title }}
                        </h1>
                    </div>
                    <div>
                <x-status-badge :status="$report->status">{{ $report->status === \App\Models\PoliceReport::STATUS_INVALID ? __('report_moderation.invalid_status') : __('police.status.'.$report->status) }}</x-status-badge>
                    </div>
                </div>

                @if (session('success'))
                    <x-alert type="success" class="mb-6">
                        {{ session('success') }}
                    </x-alert>
                @endif

                @if ($canTranslate)
                    <section class="mb-6 rounded-2xl border border-slate-200 bg-slate-50 p-5" aria-labelledby="police-translation-heading">
                        <h2 id="police-translation-heading" class="text-base font-bold text-[var(--pc-brand-dark)]">{{ __('police.translation.title') }}</h2>
                        <form id="police-translation-form" action="{{ route('police.reports.translation.store', $report->reference) }}" method="POST" class="hidden">
                            @csrf
                        </form>
                        <p id="police-translation-loading" class="mt-3 text-sm text-slate-600" role="status" @if (! $translationSupported || ! $translationConsented || ! $translatorConfigured || ! empty($translatedFields)) hidden @endif>{{ __('police.translation.loading') }}</p>
                        <p id="police-translation-error" class="mt-3 text-sm text-amber-800" role="status" @if (($translationSupported && $translationConsented && $translatorConfigured) || ! empty($translatedFields)) hidden @endif>{{ $translationSameLanguage ? __('police.translation.same_language') : (! $translationSupported ? __('police.translation.unavailable') : (! $translationConsented ? __('police.translation.consent_required') : __('police.translation.not_configured'))) }}</p>
                        <div id="police-translation-controls" class="mt-3 flex flex-wrap items-center gap-2" @if (empty($translatedFields)) hidden @endif>
                            <span id="police-translation-indicator" class="rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-800">{{ __('police.translation.openai_badge', ['language' => \App\Support\SupportedLocale::profile($translationLocale)['native_name'] ?? strtoupper($translationLocale)]) }}</span>
                            <button type="button" data-police-translation-view="original" class="pc-btn pc-btn--outline !min-h-9 !px-3 !py-1 text-xs">{{ __('police.translation.view_original') }}</button>
                            <button type="button" data-police-translation-view="translated" class="pc-btn pc-btn--outline !min-h-9 !px-3 !py-1 text-xs">{{ __('police.translation.view_translation') }}</button>
                        </div>
                    </section>
                @endif

                @if ($canManageTranslationConsent && $translationConsented)
                    <section class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-950" aria-labelledby="police-translation-consent-heading">
                        <h2 id="police-translation-consent-heading" class="text-base font-bold">{{ __('police.translation.consent_management_title') }}</h2>
                        <p class="mt-2 text-sm">{{ __('police.translation.revoke_notice') }}</p>
                        <form method="POST" action="{{ route('police.reports.translation.consent.revoke', $report->reference) }}" class="mt-4 space-y-3">
                            @csrf
                            <label class="flex items-start gap-3 text-sm">
                                <input type="checkbox" name="confirm_revocation" value="1" required class="mt-1">
                                <span>{{ __('police.translation.revoke_confirmation') }}</span>
                            </label>
                            <button type="submit" class="pc-btn pc-btn--outline">{{ __('police.translation.revoke_button') }}</button>
                        </form>
                    </section>
                @endif

                @if ($canGrantTranslationConsent && ! $translationConsented)
                    <section class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-950" aria-labelledby="police-translation-consent-heading">
                        <h2 id="police-translation-consent-heading" class="text-base font-bold">{{ __('police.form.translation_consent_title') }}</h2>
                        <p class="mt-2 text-sm">{{ __('police.form.translation_consent_notice') }}</p>
                        <form method="POST" action="{{ route('police.reports.translation.consent.grant', $report->reference) }}" class="mt-4 space-y-3">
                            @csrf
                            <label class="flex items-start gap-3 text-sm">
                                <input type="checkbox" name="accept_translation_consent" value="1" required class="mt-1">
                                <span>{{ __('police.translation.grant_consent_confirmation') }}</span>
                            </label>
                            @error('accept_translation_consent')
                                <p class="pc-field-error" role="alert">{{ $message }}</p>
                            @enderror
                            <button type="submit" class="pc-btn pc-btn--outline">{{ __('police.translation.grant_consent_button') }}</button>
                        </form>
                    </section>
                @endif

                <!-- Incident Quick Data Grid -->
                <dl class="pc-police-casefile__metadata">
                    <div>
                        <dt>{{ __('police.form.category') }}</dt>
                        <dd>{{ __('police.categories.'.$report->category) }}</dd>
                    </div>
                    @if ($report->subcategory)
                        <div>
                            <dt>{{ __('police.form.subcategory') }}</dt>
                            <dd>{{ __('police.subcategories.'.$report->subcategory) }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt>{{ __('police.tracking.submitted') }}</dt>
                        <dd><time datetime="{{ $report->created_at->toAtomString() }}">{{ $report->created_at->translatedFormat('M j, Y · H:i') }}</time></dd>
                    </div>
                    @if ($report->incident_date)
                    <div>
                        <dt>{{ __('police.form.incident_date') }}</dt>
                        <dd><time datetime="{{ $report->incident_date->toDateString() }}">{{ $report->incident_date->translatedFormat('M j, Y') }}</time></dd>
                    </div>
                    @endif
                    <div>
                        <dt>{{ __('police.form.municipality') }}</dt>
                        <dd>{{ $report->municipalityNameFor(app()->getLocale()) ?: __('police.form.review_empty') }}</dd>
                    </div>
                </dl>

                @if ($canManage)
                    <x-reports.exact-location
                        :report="$report"
                        :municipality="$report->municipalityNameFor(app()->getLocale())"
                        :locality="$report->locality_text"
                    />
                @endif

                <!-- Incident Content -->
                <div class="pc-police-casefile__body">
                    <div>
                        <h2 class="pc-police-casefile__section-title">{{ __('police.form.description') }}</h2>
                        <div data-police-translation-field="description" data-original="{{ $report->description }}" data-translated="{{ $translatedFields['description'] ?? '' }}" class="pc-police-casefile__description">
                            {{ $translatedFields['description'] ?? $report->description }}
                        </div>
                    </div>

                    @if ($report->location_description)
                        <div>
                        <h2 class="pc-police-casefile__section-title">{{ __('police.form.location') }}</h2>
                        <p data-police-translation-field="location_description" data-original="{{ $report->location_description }}" data-translated="{{ $translatedFields['location_description'] ?? '' }}" class="pc-police-casefile__value">{{ $translatedFields['location_description'] ?? $report->location_description }}</p>
                        </div>
                    @endif

                    @if ($report->additional_context)
                        <div>
                        <h2 class="pc-police-casefile__section-title">{{ __('police.form.additional_context') }}</h2>
                            <div data-police-translation-field="additional_context" data-original="{{ $report->additional_context }}" data-translated="{{ $translatedFields['additional_context'] ?? '' }}" class="pc-police-casefile__additional">
                                {{ $translatedFields['additional_context'] ?? $report->additional_context }}
                            </div>
                        </div>
                    @endif

                    @if (is_array($report->category_details) && count($report->category_details))
                        <section class="pc-police-casefile__classification" aria-labelledby="category-details-title">
                            <h2 id="category-details-title" class="pc-police-casefile__section-title">{{ __('police.details.section_title') }}</h2>
                            <dl class="pc-police-casefile__details-grid">
                                @foreach ($report->category_details as $key => $value)
                                    @if (filled($value))
                                        <div>
                                            <dt>{{ __('police.details.'.$key) }}</dt>
                                            <dd>{{ is_array($value) ? collect($value)->map(fn ($item) => __('police.details.behaviours.'.$item))->join(', ') : (in_array($value, [true, 1, '1'], true) && str_starts_with($key, 'blocks_') ? __('police.details.yes') : $value) }}</dd>
                                        </div>
                                    @endif
                                @endforeach
                            </dl>
                        </section>
                    @endif

                    @if ($report->latitude !== null && $report->longitude !== null)
                        <div class="pc-police-casefile__location">
                            <h2 class="pc-police-casefile__section-title">{{ __('community.form.map_selected') }}</h2>
                            <p class="pc-police-casefile__value">{{ $report->latitude }}, {{ $report->longitude }}</p>
                        </div>
                    @endif

                    <!-- Supporting Attachments -->
                    <section class="pc-police-casefile__attachments" aria-labelledby="police-attachments-title">
                            <h2 id="police-attachments-title" class="pc-police-casefile__section-title">{{ __('police.form.attachments') }}</h2>
                    @if ($report->attachments->isNotEmpty())
                            <div class="pc-report-attachment-grid">
                                @foreach ($report->attachments as $attachment)
                                    <x-report-attachment-preview
                                        :attachment="$attachment"
                                        :preview-url="route('police.reports.attachments.preview', ['report' => $report->reference, 'attachment' => $attachment->id])"
                                        :download-url="route('police.reports.attachments.download', ['report' => $report->reference, 'attachment' => $attachment->id])"
                                    />
                                @endforeach
                            </div>
                    @else
                        <p class="pc-police-casefile__empty">{{ __('report_attachments.none') }}</p>
                    @endif
                    </section>

                    <!-- Timeline -->
                    <section class="pc-police-casefile__timeline">
                        <h2 class="pc-police-casefile__section-title">
                            <x-icon name="clock" class="w-4 h-4 text-[var(--pc-brand-primary)]" />
                            {{ __('police.tracking.timeline') }}
                        </h2>
                        @include('police.reports.timeline', ['updates' => $report->updates->reverse()])
                    </section>
                </div>
            </div>

            @include('police.reports.actions')

            <x-reports.moderation-actions :report="$report" :can-invalidate="$canInvalidate" route-prefix="police.staff.reports" />

            <!-- Police Staff Operations Panel -->
            @if ($canManage)
                <section class="pc-police-casefile__actions" aria-labelledby="staff-actions-title">
                    <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-amber-500 to-[var(--pc-brand-primary)]"></div>

                    <div class="flex items-center gap-3 pb-5 mb-6 border-b border-slate-100">
                        <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 flex items-center justify-center shrink-0">
                            <x-icon name="shield" class="w-5 h-5" />
                        </span>
                        <div>
                            <h2 id="staff-actions-title" class="text-lg font-bold text-[var(--pc-brand-dark)] m-0">{{ __('police.staff.actions_title') }}</h2>
                        </div>
                    </div>
                    @if ($errors->any())
                        <ul class="pc-report-form-errors" role="alert">@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
                    @endif

                    <div class="pc-police-report-actions-layout">
                    @if ($nextStatuses)
                        <form method="POST" action="{{ route('police.staff.reports.status', ['report' => $report->reference]) }}" class="pc-police-response-editor" data-report-response-form>
                            @csrf
                            @method('PATCH')

                            <div class="pc-police-response-editor__heading">
                                <h3>{{ __('police.staff.public_update') }}</h3>
                                <p>{{ __('language_intelligence.source_language') }}: <strong>{{ \App\Support\SupportedLocale::profile(app()->getLocale())['language'] ?? app()->getLocale() }}</strong></p>
                            </div>

                            <div>
                                <label for="staff-status" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    {{ __('police.staff.new_status') }} <span class="text-red-500">*</span>
                                </label>
                                <select id="staff-status" name="status" required class="pc-input">
                                    <option value="">{{ __('police.form.choose_category') }}</option>
                                    @foreach ($nextStatuses as $status)
                                        <option value="{{ $status }}">{{ __('police.status.'.$status) }}</option>
                                    @endforeach
                                </select>
                                @error('status')
                                    <p class="pc-field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="staff-desc" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                    {{ __('police.staff.public_update') }} <span class="text-red-500">*</span>
                                </label>
                                <textarea id="staff-desc" name="description" required rows="6" maxlength="2000" class="pc-textarea"></textarea>
                                @error('description')
                                    <p class="pc-field-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit" class="pc-btn pc-btn--primary pc-police-response-editor__submit">
                                <span data-response-submit-label>{{ __('police.staff.save_status') }}</span>
                                <span data-response-loading-label hidden><x-icon name="refresh" class="h-4 w-4 animate-spin" /> {{ __('police.staff.save_status') }}…</span>
                            </button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('police.staff.reports.notes', ['report' => $report->reference]) }}" class="pc-police-private-note">
                        @csrf
                        <h3>{{ __('police.staff.internal_note') }}</h3>
                        <p>{{ __('community.staff.private_note') }}</p>
                        <div>
                            <label for="internal-note" class="pc-label">
                                {{ __('police.staff.internal_note') }} <span class="text-red-500">*</span>
                            </label>
                            <textarea id="internal-note" name="description" required rows="5" maxlength="5000" class="pc-textarea"></textarea>
                            @error('description')
                                <p class="pc-field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="pc-btn pc-btn--outline">
                            {{ __('police.staff.add_note') }}
                        </button>
                    </form>
                    </div>
                </section>
            @endif
        </div>
    </section>
@pushOnce('scripts')
    <script>
        document.querySelectorAll('[data-report-response-form]').forEach((form) => {
            form.addEventListener('submit', () => {
                const button = form.querySelector('[type="submit"]');
                if (!button || button.disabled) {
                    return;
                }

                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                button.querySelector('[data-response-submit-label]').hidden = true;
                button.querySelector('[data-response-loading-label]').hidden = false;
            });
        });
    </script>
@endPushOnce

@if ($canTranslate)
    @push('scripts')
        <script>
            (() => {
                const form = document.getElementById('police-translation-form');
                const loading = document.getElementById('police-translation-loading');
                const error = document.getElementById('police-translation-error');
                const controls = document.getElementById('police-translation-controls');
                const indicator = document.getElementById('police-translation-indicator');
                const fields = [...document.querySelectorAll('[data-police-translation-field]')];
                const showMode = (mode) => {
                    fields.forEach((field) => {
                        const translated = field.dataset.translated;
                        field.textContent = mode === 'translated' && translated ? translated : field.dataset.original;
                    });
                };
                const hasTranslations = () => fields.some((field) => Boolean(field.dataset.translated));
                const allFieldsTranslated = () => {
                    const translatableFields = fields.filter((field) => Boolean(field.dataset.original?.trim()));
                    return translatableFields.length > 0
                        && translatableFields.every((field) => Boolean(field.dataset.translated));
                };

                document.querySelectorAll('[data-police-translation-view]').forEach((button) => {
                    button.addEventListener('click', () => showMode(button.dataset.policeTranslationView));
                });

                const translate = async () => {
                    if (form.dataset.policeTranslationRequest) {
                        return;
                    }
                    if (allFieldsTranslated()) {
                        controls.hidden = false;
                        error.hidden = true;
                        showMode('translated');
                        return;
                    }
                    if (!@json($translationSupported)) {
                        error.textContent = @json($translationSameLanguage ? __('police.translation.same_language') : __('police.translation.unavailable'));
                        error.hidden = false;
                        return;
                    }
                    if (!@json($translationConsented)) {
                        error.textContent = @json(__('police.translation.consent_required'));
                        error.hidden = false;
                        return;
                    }
                    if (!@json($translatorConfigured)) {
                        return;
                    }
                    form.dataset.policeTranslationRequest = 'pending';
                    loading.hidden = false;
                    error.hidden = true;

                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                            },
                            body: JSON.stringify({}),
                        });
                        const result = await response.json().catch(() => ({}));
                        if (!response.ok) {
                            throw new Error(result.message || @json(__('police.translation.unavailable')));
                        }
                        if (!result.translations || typeof result.translations !== 'object' || Array.isArray(result.translations)
                            || Object.keys(result.translations).length === 0) {
                            throw new Error(@json(__('police.translation.unavailable')));
                        }

                        fields.forEach((field) => {
                            if (Object.prototype.hasOwnProperty.call(result.translations, field.dataset.policeTranslationField)) {
                                field.dataset.translated = result.translations[field.dataset.policeTranslationField];
                            }
                        });
                        indicator.textContent = @json(__('police.translation.openai_badge', ['language' => \App\Support\SupportedLocale::profile($translationLocale)['native_name'] ?? strtoupper($translationLocale)]));
                        controls.hidden = false;
                        showMode('translated');
                        form.dataset.policeTranslationRequest = 'complete';
                    } catch (requestError) {
                        if (hasTranslations()) {
                            controls.hidden = false;
                            showMode('translated');
                        }
                        error.textContent = requestError instanceof Error ? requestError.message : @json(__('police.translation.unavailable'));
                        error.hidden = false;
                    } finally {
                        loading.hidden = true;
                        if (form.dataset.policeTranslationRequest === 'pending') {
                            form.dataset.policeTranslationRequest = 'failed';
                        }
                    }
                };

                form.addEventListener('submit', (event) => event.preventDefault());
                translate();
            })();
        </script>
    @endpush
@endif
</x-layouts.app>
