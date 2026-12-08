<x-layouts.app :title="($report->display_translations['title'] ?? $report->title).' · '.__('community.title')" current="community.index">
    <section class="pc-section pc-community-review-page @if ($canManage) pc-community-review-page--staff @endif">
        <div class="pc-container">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('community.reports.mine'), 'href' => route('community.reports.index')],
                ['label' => $report->reference],
            ]" />
            @if (session('success'))<x-alert type="success" class="mb-5">{{ session('success') }}</x-alert>@endif
            <div class="pc-community-report-heading">
                <div>
                    <p class="pc-eyebrow">{{ $report->reference }}</p>
                    <h1 class="pc-page-title">{{ $report->display_translations['title'] ?? $report->title }}</h1>
                    @if (isset($report->display_translations['title']))<span class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-800">{{ __('language_intelligence.translated') }} · {{ strtoupper(app()->getLocale()) }}</span>@if (in_array('title', $report->translation_review_fields ?? [], true))<span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs text-amber-800">{{ __('language_intelligence.awaiting_review') }}</span>@endif @elseif (in_array('title', $report->translation_pending_fields ?? [], true))<span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-600" role="status">{{ __('language_intelligence.pending') }}</span>@elseif (in_array('title', $report->translation_processing_fields ?? [], true))<span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-600" role="status">{{ __('language_intelligence.processing') }}</span>@elseif (in_array('title', $report->translation_review_fields ?? [], true))<span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs text-amber-800" role="status">{{ __('language_intelligence.awaiting_review') }}</span>@endif
                    <p class="pc-description">{{ $report->municipalityDisplayNameFor(app()->getLocale()) }} · {{ $report->locality_text ?: $report->locality?->name }} · {{ $report->communityCategory?->nameFor(app()->getLocale()) }} @if ($report->community_subcategory) · {{ __('community_report.subcategories.'.$report->community_subcategory) }} @endif</p>
                    <p class="pc-community-report-heading__submitted"><time datetime="{{ $report->created_at->toAtomString() }}">{{ __('community.reports.submitted') }} · {{ $report->created_at->translatedFormat('M j, Y · H:i') }}</time></p>
                </div>
                <x-status-badge :status="$report->status">{{ $report->status === \App\Models\PoliceReport::COMMUNITY_STATUS_INVALID ? __('report_moderation.invalid_status') : __('community.status.'.$report->status) }}</x-status-badge>
            </div>
            <x-reports.moderation-actions :report="$report" :can-invalidate="$canInvalidate" route-prefix="community.staff.reports" />
            @if (! $canManage && $report->duplicateWarnings->isNotEmpty())
                <section class="pc-card mt-5 border border-amber-200 bg-amber-50" aria-labelledby="duplicate-warning-heading">
                    <h2 id="duplicate-warning-heading" class="text-base font-bold text-amber-950">{{ $report->duplicateWarnings->contains('review_status', 'confirmed') ? __('duplicate_intelligence.confirmed_duplicate') : __('duplicate_intelligence.possible_duplicate') }}</h2>
                    @foreach ($report->duplicateWarnings as $warning)
                        <div class="mt-3 border-t border-amber-200 pt-3">
                            <p class="text-sm text-amber-900">{{ __('duplicate_intelligence.citizen_review_status') }}: {{ __('duplicate_intelligence.review_states.'.$warning->review_status) }}</p>
                            @if ($warning->review_status === 'confirmed')<span class="text-sm font-semibold text-amber-950">{{ __('duplicate_intelligence.confirmed_duplicate') }}</span>@endif
                            @php
                                $existingReport = $warning->report_id === $report->id ? $warning->candidateReport : $warning->report;
                            @endphp
                            @if ($existingReport?->is_public && $existingReport?->public_approved_at && $existingReport?->public_title && $existingReport?->public_description)
                                <a class="mt-2 inline-flex font-semibold text-[var(--pc-brand-primary)] underline" href="{{ route('community.public-report', $existingReport) }}" target="_blank" rel="noopener">{{ $existingReport->public_title }} · {{ __('duplicate_intelligence.review_existing') }}</a>
                                <p class="mt-1 text-sm text-slate-700">{{ $existingReport->public_location_description }} · {{ $existingReport->created_at->format('M j, Y') }}</p>
                            @endif
                        </div>
                    @endforeach
                </section>
            @endif
            @if ((! isset($report->display_translations['title']) || ! isset($report->display_translations['description'])) && ($report->community_original_locale === null || $report->community_original_locale !== app()->getLocale()))
                <p class="pc-helper" role="note">{{ $report->community_original_locale === null ? __('community_ui.original_content_unknown') : __('community_ui.original_content', ['locale' => strtoupper($report->community_original_locale)]) }}</p>
            @endif
            <div class="pc-community-detail-grid">
                <article class="pc-card pc-community-report-content">
                    <h2 class="pc-community-report-content__heading">{{ __('community.reports.details') }}</h2>
                    <p class="pc-community-report-content__summary">{{ $report->display_translations['description'] ?? $report->description }}</p>
                    @if (isset($report->display_translations['description']))<span class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-800">{{ __('language_intelligence.translated') }} · {{ strtoupper(app()->getLocale()) }}</span>@if (in_array('description', $report->translation_review_fields ?? [], true))<span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs text-amber-800">{{ __('language_intelligence.awaiting_review') }}</span>@endif @elseif (in_array('description', $report->translation_pending_fields ?? [], true))<span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-600" role="status">{{ __('language_intelligence.pending') }}</span>@elseif (in_array('description', $report->translation_processing_fields ?? [], true))<span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-600" role="status">{{ __('language_intelligence.processing') }}</span>@elseif (in_array('description', $report->translation_review_fields ?? [], true))<span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs text-amber-800" role="status">{{ __('language_intelligence.awaiting_review') }}</span>@endif
                    @if (in_array('description', $report->translation_failed_fields ?? [], true))<span class="inline-flex rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-xs text-rose-800" role="status">{{ __('language_intelligence.status.failed') }}</span>@endif
                    <div class="pc-community-report-content__metadata">
                    @if (filled($report->additional_context))<p><strong>{{ __('community.form.details') }}:</strong> {{ $report->display_translations['additional_context'] ?? $report->additional_context }}</p>@if (in_array('additional_context', $report->translation_pending_fields ?? [], true))<span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-600" role="status">{{ __('language_intelligence.pending') }}</span>@elseif (in_array('additional_context', $report->translation_failed_fields ?? [], true))<span class="inline-flex rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-xs text-rose-800" role="status">{{ __('language_intelligence.status.failed') }}</span>@endif @endif
                    @if (($report->display_translations ?? []) !== [])
                        <details class="mt-4"><summary class="cursor-pointer text-sm font-semibold text-[var(--pc-brand-primary)] underline">{{ __('language_intelligence.view_original') }}</summary><h3>{{ $report->title }}</h3><p>{{ $report->description }}</p>@if (filled($report->additional_context))<p>{{ $report->additional_context }}</p>@endif @if (is_array($report->category_details))<ul>@foreach ($report->category_details as $key => $value)@if (filled($value) && \App\Support\CommunityReportTranslationFields::supports('detail_'.$key))<li>{{ __('community_report.details.'.$key) }}: {{ $value }}</li>@endif @endforeach</ul>@endif</details>
                    @endif
                    @if ($report->street_name)<p><strong>{{ __('community_report.form.street') }}:</strong> {{ $report->street_name }}</p>@endif
                    @if ($report->incident_date || $report->incident_time)<p><strong>{{ __('community.form.incident_date') }}:</strong> {{ $report->incident_date?->translatedFormat('M j, Y') ?: '' }} {{ $report->incident_time ? '· '.$report->incident_time : '' }}</p>@endif
                    @if (is_array($report->category_details) && count($report->category_details))
                        <h3>{{ __('community.form.details') }}</h3>
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($report->category_details as $key => $value)
                                @if (filled($value))<div><dt class="text-xs font-semibold text-slate-500">{{ __('community_report.details.'.$key) }}</dt><dd class="text-sm text-slate-800">{{ in_array($key, ['road_blocked', 'problem_ongoing', 'nearby_properties_affected', 'area_accessible', 'safety_concern'], true) ? __('community_report.details.'.($value ? 'yes' : 'no')) : ($report->display_translations['detail_'.$key] ?? $value) }}</dd>@if (in_array('detail_'.$key, $report->translation_pending_fields ?? [], true))<span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-600" role="status">{{ __('language_intelligence.pending') }}</span>@elseif (in_array('detail_'.$key, $report->translation_failed_fields ?? [], true))<span class="inline-flex rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-xs text-rose-800" role="status">{{ __('language_intelligence.status.failed') }}</span>@endif</div>@endif
                            @endforeach
                        </dl>
                    @endif
                    @if ($report->location_description)<p><strong>{{ __('community.form.location') }}:</strong> {{ $report->location_description }}</p>@endif
                    @if ($report->latitude && $report->longitude)
                        <p><strong>{{ __('community.staff.exact_location') }}:</strong> {{ $report->latitude }}, {{ $report->longitude }}</p>
                    @endif
                    @if ($report->resolution_details)<p><strong>{{ __('community.staff.resolution') }}:</strong> {{ $report->resolution_details }}</p>@endif
                    @if ($canManage && ($report->municipal_department_name || $report->municipalDepartment))<p><strong>{{ __('community.staff.department') }}:</strong> {{ $report->municipal_department_name ?? $report->municipalDepartment?->name }}</p>@endif
                    @if ($canManage && ($report->assigned_to_name || $report->assignedTo))<p><strong>{{ __('community.staff.assigned_to') }}:</strong> {{ $report->assigned_to_name ?? $report->assignedTo?->name }}</p>@endif
                    @if ($canManage && $report->referred_institution)<p><strong>{{ __('community.staff.referred') }}:</strong> {{ $report->referred_institution }}</p>@endif
                    </div>
                    @if ($canManage)
                        <x-reports.exact-location
                            :report="$report"
                            :municipality="$report->municipalityDisplayNameFor(app()->getLocale())"
                            :locality="$report->locality_text ?: $report->locality?->name"
                        />
                    @endif
                    <section class="pc-community-report-content__attachments" aria-labelledby="community-attachments-heading">
                    <h3 id="community-attachments-heading">{{ __('community.form.photos') }}</h3>
                    @if ($report->attachments->isNotEmpty())
                        <div class="pc-report-attachment-grid">
                            @foreach ($report->attachments as $attachment)
                                <x-report-attachment-preview
                                    :attachment="$attachment"
                                    :preview-url="route('community.reports.attachments.preview', [$report, $attachment])"
                                    :download-url="route('community.reports.attachments.download', [$report, $attachment])"
                                />
                            @endforeach
                        </div>
                    @else
                        <p class="pc-community-report-content__empty">{{ __('report_attachments.none') }}</p>
                    @endif
                    </section>
                </article>
                <aside class="pc-card pc-community-timeline">
                    <h2 class="pc-community-timeline__heading">{{ __('police.tracking.timeline') }}</h2>
                    @foreach ($report->updates->reverse() as $update)
                        <div class="pc-community-timeline-item">
                            <time class="pc-caption" datetime="{{ $update->created_at->toAtomString() }}">{{ $update->created_at->translatedFormat('M j, Y · H:i') }}</time>
                            @if ($update->action === 'invalid')<strong>{{ __('report_moderation.mark_invalid') }}</strong>
                            @elseif ($update->action === 'validity_restored')<strong>{{ __('report_moderation.restore') }}</strong>
                            @elseif ($update->new_status)<strong>{{ $update->new_status === \App\Models\PoliceReport::COMMUNITY_STATUS_INVALID ? __('report_moderation.invalid_status') : __('community.status.'.$update->new_status) }}</strong>@endif
                            <p>{{ $update->description }}</p>
                            @if ($update->is_internal)<x-status-badge status="pending">{{ __('community.staff.private_note') }}</x-status-badge>@endif
                        </div>
                    @endforeach
                </aside>
            </div>

            @if ($canManage)
                <section class="pc-community-staff-tools" aria-labelledby="community-response-workspace-title">
                    <header class="pc-community-staff-tools__header">
                        <div>
                            <p class="pc-eyebrow">{{ __('community.staff.title') }}</p>
                            <h2 id="community-response-workspace-title" class="pc-section-title">{{ $report->reference }}</h2>
                        </div>
                        <div class="pc-community-staff-tools__context">
                            <x-status-badge :status="$report->status">{{ $report->status === \App\Models\PoliceReport::COMMUNITY_STATUS_INVALID ? __('report_moderation.invalid_status') : __('community.status.'.$report->status) }}</x-status-badge>
                            <span>{{ __('language_intelligence.source_language') }}: {{ \App\Support\SupportedLocale::profile($report->community_original_locale ?? app()->getLocale())['language'] ?? ($report->community_original_locale ?? app()->getLocale()) }}</span>
                        </div>
                    </header>
                    @if ($errors->any())
                        <ul class="pc-report-form-errors" role="alert">@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
                    @endif
                    @if ($duplicateMatches->isNotEmpty())
                        <section class="pc-duplicate-review" aria-labelledby="duplicate-review-heading">
                            <header class="pc-duplicate-review__header">
                                <div>
                                    <p class="pc-eyebrow">{{ __('duplicate_intelligence.review_action') }}</p>
                                    <h3 id="duplicate-review-heading">{{ __('duplicate_intelligence.review_heading') }}</h3>
                                </div>
                                <p class="pc-duplicate-review__intro">{{ __('duplicate_intelligence.review_explanation') }}</p>
                            </header>
                            @foreach ($duplicateMatches as $match)
                                @php
                                    $otherReport = $match->report_id === $report->id ? $match->candidateReport : $match->report;
                                    $signals = collect($match->explanation['reasons'] ?? []);
                                @endphp
                                @if ($otherReport)
                                    <article class="pc-duplicate-review__pair">
                                        <div class="pc-duplicate-review__pair-heading">
                                            <span>{{ __('duplicate_intelligence.review_heading') }}</span>
                                            <x-status-badge status="pending">{{ __('duplicate_intelligence.review_states.'.$match->review_status) }}</x-status-badge>
                                        </div>
                                        <div class="pc-duplicate-review__comparison">
                                            @foreach ([[$report, 'current_report'], [$otherReport, 'possible_matching_report']] as [$comparisonReport, $comparisonLabel])
                                                @php
                                                    $comparisonMunicipality = $comparisonReport->municipalityDisplayNameFor(app()->getLocale());
                                                    $comparisonCategory = $comparisonReport->communityCategory?->nameFor(app()->getLocale());
                                                @endphp
                                                <section class="pc-duplicate-report" aria-label="{{ __('duplicate_intelligence.'.$comparisonLabel) }}">
                                                    <header class="pc-duplicate-report__header">
                                                        <span class="pc-duplicate-report__label">{{ __('duplicate_intelligence.'.$comparisonLabel) }}</span>
                                                        <x-status-badge :status="$comparisonReport->status">{{ __('community.status.'.$comparisonReport->status) }}</x-status-badge>
                                                    </header>
                                                    @if (filled($comparisonReport->reference))
                                                        <p class="pc-duplicate-report__reference">{{ $comparisonReport->reference }}</p>
                                                    @endif
                                                    @if (filled($comparisonReport->title))
                                                        <h4 class="pc-duplicate-report__title">{{ $comparisonReport->display_translations['title'] ?? $comparisonReport->title }}</h4>
                                                    @endif
                                                    @if (filled($comparisonReport->description))
                                                        <p class="pc-duplicate-report__description">{{ $comparisonReport->display_translations['description'] ?? $comparisonReport->description }}</p>
                                                    @endif
                                                    <dl class="pc-duplicate-report__metadata">
                                                        @if (filled($comparisonMunicipality))<div><dt>{{ __('community.form.municipality') }}</dt><dd>{{ $comparisonMunicipality }}</dd></div>@endif
                                                        @if (filled($comparisonCategory))<div><dt>{{ __('duplicate_intelligence.category_label') }}</dt><dd>{{ $comparisonCategory }}</dd></div>@endif
                                                        @if ($comparisonReport->created_at)<div><dt>{{ __('duplicate_intelligence.reported') }}</dt><dd><time datetime="{{ $comparisonReport->created_at->toAtomString() }}">{{ $comparisonReport->created_at->format('M j, Y') }}</time></dd></div>@endif
                                                    </dl>
                                                    @if ($comparisonLabel === 'possible_matching_report')
                                                        <a class="pc-duplicate-report__open" href="{{ route('community.reports.show', $comparisonReport) }}">{{ __('duplicate_intelligence.review_existing') }}</a>
                                                    @endif
                                                    @if ($comparisonReport->attachments->isNotEmpty())
                                                        <div class="pc-duplicate-report__attachments" aria-label="{{ __('community.form.photos') }}">
                                                            @foreach ($comparisonReport->attachments as $attachment)
                                                                <x-report-attachment-preview
                                                                    :attachment="$attachment"
                                                                    :preview-url="route('community.reports.attachments.preview', [$comparisonReport, $attachment])"
                                                                    :download-url="route('community.reports.attachments.download', [$comparisonReport, $attachment])"
                                                                />
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </section>
                                            @endforeach
                                        </div>
                                        @if ($match->group)
                                            <p class="pc-duplicate-review__group">{{ __('duplicate_intelligence.group') }}: <strong>{{ $match->group->title }}</strong></p>
                                        @endif
                                        @if ($signals->isNotEmpty() || $match->overall_score !== null)
                                            <section class="pc-duplicate-review__signals" aria-label="{{ __('duplicate_intelligence.review_explanation') }}">
                                                <h4>{{ __('duplicate_intelligence.review_explanation') }}</h4>
                                                @if ($signals->isNotEmpty())
                                                    <ul>@foreach ($signals as $signal)<li>{{ __('duplicate_intelligence.reason.'.$signal) }}</li>@endforeach</ul>
                                                @endif
                                                @if ($match->overall_score !== null)<p>{{ __('duplicate_intelligence.similarity_index', ['score' => number_format($match->overall_score * 100, 0)]) }}. {{ __('duplicate_intelligence.not_probability') }}</p>@endif
                                            </section>
                                        @endif
                                        <p class="pc-duplicate-review__citizen-context">{{ __('duplicate_intelligence.citizen_warned') }}: {{ $match->citizen_warned_at ? __('duplicate_intelligence.yes') : __('duplicate_intelligence.no') }} <span aria-hidden="true">?</span> {{ __('duplicate_intelligence.citizen_proceeded') }}: {{ $match->citizen_proceeded_at ? __('duplicate_intelligence.yes') : __('duplicate_intelligence.no') }}</p>
                                        @if ($match->reviewer)
                                            <p class="pc-duplicate-review__history">{{ $match->reviewer->name }} ? {{ $match->reviewed_at?->format('M j, Y H:i') }} ? {{ $match->review_reason }}</p>
                                        @endif
                                        <form method="POST" action="{{ route('community.staff.reports.duplicates.review', [$report, $match]) }}" class="pc-duplicate-review__form" data-duplicate-review-form data-confirm-message="{{ __('duplicate_intelligence.review_confirmation') }}">
                                            @csrf @method('PATCH')
                                            <div class="pc-duplicate-review__fields">
                                                <x-form.textarea name="reason" :label="__('duplicate_intelligence.review_reason')" rows="2" maxlength="500" />
                                                <x-form.input name="group_title" :label="__('duplicate_intelligence.group_title')" maxlength="180" />
                                            </div>
                                            <div class="pc-duplicate-review__actions" aria-label="{{ __('duplicate_intelligence.review_action') }}">
                                                <button class="pc-btn pc-btn--primary" name="decision" value="confirmed" type="submit">
                                                    <span data-review-submit-label>{{ __('duplicate_intelligence.confirm_duplicate') }}</span>
                                                    <span data-review-loading-label hidden>{{ __('duplicate_intelligence.review_submitting') }}</span>
                                                </button>
                                                <button class="pc-btn pc-btn--outline" name="decision" value="not_duplicate" type="submit">
                                                    <span data-review-submit-label>{{ __('duplicate_intelligence.mark_not_duplicate') }}</span>
                                                    <span data-review-loading-label hidden>{{ __('duplicate_intelligence.review_submitting') }}</span>
                                                </button>
                                                <button class="pc-btn pc-btn--outline" name="decision" value="needs_review" type="submit">
                                                    <span data-review-submit-label>{{ __('duplicate_intelligence.needs_review') }}</span>
                                                    <span data-review-loading-label hidden>{{ __('duplicate_intelligence.review_submitting') }}</span>
                                                </button>
                                                @if ($report->status === \App\Models\PoliceReport::COMMUNITY_STATUS_IN_PROGRESS)
                                                    <button class="pc-btn pc-btn--outline" name="decision" value="already_addressed" type="submit">
                                                        <span data-review-submit-label>{{ __('duplicate_intelligence.mark_addressed') }}</span>
                                                        <span data-review-loading-label hidden>{{ __('duplicate_intelligence.review_submitting') }}</span>
                                                    </button>
                                                @endif
                                            </div>
                                        </form>
                                    </article>
                                @else
                                    <p class="pc-duplicate-review__unavailable">{{ __('duplicate_intelligence.match_unavailable') }}</p>
                                @endif
                            @endforeach
                        </section>
                    @endif
                    <div class="pc-community-staff-layout">
                    @if ($nextStatuses)
                        <section class="pc-community-workspace-section pc-community-workspace-section--public" aria-labelledby="community-public-response-title">
                        <div class="pc-community-workspace-section__heading">
                            <span class="pc-community-workspace-section__index">01</span>
                            <h3 id="community-public-response-title">{{ __('community.staff.description') }}</h3>
                        </div>
                        <form method="POST" action="{{ route('community.staff.reports.status', $report) }}" class="pc-community-tool-form pc-community-response-form" data-report-response-form>
                            @csrf @method('PATCH')
                            <div class="pc-community-response-form__heading">
                                <span class="pc-community-response-form__icon"><x-icon name="file-text" class="h-5 w-5" /></span>
                                <div>
                                    <h3>{{ __('community.staff.description') }}</h3>
                                    <p>{{ __('community.staff.status') }} · {{ $report->reference }}</p>
                                </div>
                            </div>
                            <div class="pc-community-response-form__language" role="note">
                                <x-icon name="globe" class="h-4 w-4" />
                                <span>{{ __('language_intelligence.source_language') }}: <strong>{{ \App\Support\SupportedLocale::profile(app()->getLocale())['language'] ?? app()->getLocale() }}</strong></span>
                            </div>
                            <div class="pc-community-response-form__fields">
                                <label class="pc-field">
                                    <span class="pc-label">{{ __('community.staff.status') }}</span>
                                    <select name="status" required>
                                        @foreach ($nextStatuses as $status)<option value="{{ $status }}">{{ __('community.status.'.$status) }}</option>@endforeach
                                    </select>
                                    @error('status')<span class="pc-field-error" role="alert">{{ $message }}</span>@enderror
                                </label>
                                <label class="pc-field">
                                    <span class="pc-label">{{ __('community.staff.department') }}</span>
                                    <input class="pc-input" type="text" name="municipal_department_name" maxlength="160" value="{{ old('municipal_department_name', $report->municipal_department_name ?? $report->municipalDepartment?->name) }}" placeholder="{{ __('community_assignment.department_placeholder') }}">
                                    @error('municipal_department_name')<span class="pc-field-error" role="alert">{{ $message }}</span>@enderror
                                </label>
                            </div>
                            <div class="pc-community-response-form__message"><x-form.textarea name="description" :label="__('community.staff.description')" required rows="6" maxlength="2000" /></div>
                            <x-form.textarea name="resolution_details" :label="__('community.staff.resolution')" rows="3" maxlength="3000" />
                            <button type="submit" class="pc-btn pc-btn--primary pc-community-response-form__submit">
                                <span data-response-submit-label>{{ __('community.staff.save_status') }}</span>
                                <span data-response-loading-label hidden><x-icon name="refresh" class="h-4 w-4 animate-spin" /> {{ __('community.staff.save_status') }}…</span>
                            </button>
                        </form>
                        </section>
                    @endif
                    <section class="pc-community-workspace-section pc-community-workspace-section--assignment" aria-labelledby="community-assignment-title">
                    <div class="pc-community-workspace-section__heading">
                        <span class="pc-community-workspace-section__index">02</span>
                        <h3 id="community-assignment-title">{{ __('community.staff.assignment') }}</h3>
                    </div>
                    <form method="POST" action="{{ route('community.staff.reports.assignment', $report) }}" class="pc-community-tool-form pc-community-assignment-form" data-community-assignment-form>
                        @csrf @method('PATCH')
                        <h3>{{ __('community.staff.assignment') }}</h3>
                        <label class="pc-field">
                            <span class="pc-label">{{ __('community.staff.department') }}</span>
                            <input class="pc-input" type="text" name="municipal_department_name" maxlength="160" value="{{ old('municipal_department_name', $report->municipal_department_name ?? $report->municipalDepartment?->name) }}" placeholder="{{ __('community_assignment.department_placeholder') }}">
                            @error('municipal_department_name')<span class="pc-field-error" role="alert">{{ $message }}</span>@enderror
                        </label>
                        <label class="pc-field">
                            <span class="pc-label">{{ __('community.staff.assigned_to') }}</span>
                            <input class="pc-input" type="text" name="assigned_to_name" maxlength="160" value="{{ old('assigned_to_name', $report->assigned_to_name ?? $report->assignedTo?->name) }}" placeholder="{{ __('community_assignment.assignee_placeholder') }}">
                            @error('assigned_to_name')<span class="pc-field-error" role="alert">{{ $message }}</span>@enderror
                        </label>
                        <x-form.input name="referred_institution" :label="__('community.staff.referred')" maxlength="160" :value="$report->referred_institution" />
                        <x-button type="submit" variant="secondary">
                            <span data-assignment-submit-label>{{ __('community.staff.assignment') }}</span>
                            <span data-assignment-loading-label hidden>{{ __('community_assignment.assignment_saving') }}…</span>
                        </x-button>
                    </form>
                    </section>
                    <section class="pc-community-workspace-section pc-community-workspace-section--internal" aria-labelledby="community-internal-note-title">
                    <div class="pc-community-workspace-section__heading">
                        <span class="pc-community-workspace-section__index">03</span>
                        <h3 id="community-internal-note-title">{{ __('community.staff.note') }}</h3>
                    </div>
                    <form method="POST" action="{{ route('community.staff.reports.notes', $report) }}" class="pc-community-tool-form pc-community-note-form">
                        @csrf
                        <p class="pc-community-note-form__privacy"><x-icon name="lock" class="h-4 w-4" />{{ __('community.staff.private_note') }}</p>
                        <x-form.textarea name="description" :label="__('community.staff.note')" required rows="3" maxlength="5000" />
                        <x-button type="submit" variant="outline">{{ __('community.staff.note') }}</x-button>
                    </form>
                    </section>
                    <aside class="pc-community-staff-support" aria-label="{{ __('community.staff.approve') }}">
                    @if ($canApprove && ! $report->is_public)
                        <form method="POST" action="{{ route('community.staff.reports.approve', $report) }}" class="pc-card pc-community-tool-form">
                            @csrf
                            <h3>{{ __('community.staff.approve') }}</h3>
                            <x-form.input name="public_title" :label="__('community.staff.public_title')" required maxlength="180" />
                            <x-form.textarea name="public_description" :label="__('community.staff.public_description')" required rows="4" minlength="10" maxlength="3000" />
                            <x-form.input name="public_location_description" :label="__('community.staff.public_location')" required maxlength="160" />
                            <x-form.checkbox name="is_public" :label="__('community.staff.approve_confirm')" required />
                            <x-button type="submit" variant="primary">{{ __('community.staff.approve') }}</x-button>
                        </form>
                    @endif
                    </aside>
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

        document.querySelectorAll('[data-community-assignment-form]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (form.dataset.submitting === 'true') {
                    event.preventDefault();
                    return;
                }

                form.dataset.submitting = 'true';
                const button = form.querySelector('[type="submit"]');
                if (!button) {
                    return;
                }

                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                button.querySelector('[data-assignment-submit-label]').hidden = true;
                button.querySelector('[data-assignment-loading-label]').hidden = false;
            });
        });

        document.addEventListener('submit', (event) => {
            const form = event.target.closest('[data-duplicate-review-form]');
            if (!form) {
                return;
            }

            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            if (form.dataset.confirmed !== 'true') {
                event.preventDefault();
                const submitter = event.submitter;
                const decision = submitter?.querySelector('[data-review-submit-label]')?.textContent.trim() ?? '';
                const confirmation = [form.dataset.confirmMessage, decision].filter(Boolean).join('\n\n');
                if (!window.confirm(confirmation)) {
                    return;
                }

                form.dataset.confirmed = 'true';
                submitter ? form.requestSubmit(submitter) : form.requestSubmit();
                return;
            }

            delete form.dataset.confirmed;
            form.dataset.submitting = 'true';
            const submitter = event.submitter;
            if (submitter?.name && submitter.value) {
                const decisionInput = document.createElement('input');
                decisionInput.type = 'hidden';
                decisionInput.name = submitter.name;
                decisionInput.value = submitter.value;
                form.append(decisionInput);
            }
            form.querySelectorAll('button[type="submit"]').forEach((button) => {
                button.disabled = true;
                button.setAttribute('aria-disabled', 'true');
            });
            if (submitter) {
                submitter.setAttribute('aria-busy', 'true');
                const submitLabel = submitter.querySelector('[data-review-submit-label]');
                const loadingLabel = submitter.querySelector('[data-review-loading-label]');
                if (submitLabel) {
                    submitLabel.hidden = true;
                }
                if (loadingLabel) {
                    loadingLabel.hidden = false;
                }
            }
        }, true);
    </script>
@endPushOnce
</x-layouts.app>
