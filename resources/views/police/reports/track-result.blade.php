<x-layouts.app :title="__('police.tracking.result_title')" current="police.index">
    <section class="pc-page py-8 lg:py-14">
        <div class="pc-container max-w-3xl mx-auto px-4 sm:px-6">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('police.title'), 'href' => route('police.index')],
                ['label' => __('police.tracking.title'), 'href' => route('police.reports.track')],
                ['label' => $report->reference],
            ]" class="mb-6" />

            <div class="mb-6">
                <p class="pc-eyebrow">{{ __('police.tracking.eyebrow') }}</p>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-[var(--pc-brand-dark)] tracking-tight">
                    {{ __('police.tracking.result_title') }}
                </h1>
            </div>

            <article class="bg-white rounded-3xl border border-slate-200/90 shadow-xl p-8 sm:p-10 relative overflow-hidden mb-6">
                <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-[var(--pc-brand-primary)] via-[var(--pc-brand-blue-500)] to-[var(--pc-brand-accent)]"></div>

                <!-- Reference Header -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 mb-6 border-b border-slate-100">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500 block mb-1">
                            {{ __('police.confirmation.reference_label') }}
                        </span>
                        <h2 class="pc-report-reference text-2xl font-black text-[var(--pc-brand-dark)] font-mono tracking-tight">{{ $report->reference }}</h2>
                    </div>
                    <div>
                        <x-status-badge status="info">{{ $report->status === \App\Models\PoliceReport::STATUS_INVALID ? __('report_moderation.invalid_status') : __('police.status.'.$report->status) }}</x-status-badge>
                    </div>
                </div>

                <!-- Incident Meta Grid -->
                <div class="pc-tracking-meta-grid grid grid-cols-1 sm:grid-cols-3 gap-4 p-5 rounded-2xl bg-slate-50/80 border border-slate-100 mb-8">
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('police.form.category') }}</dt>
                        <dd class="text-sm font-semibold text-slate-900 m-0">{{ __('police.categories.'.$report->category) }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('police.tracking.submitted') }}</dt>
                        <dd class="text-sm font-semibold text-slate-900 m-0">{{ $report->created_at->format('M j, Y') }}</dd>
                    </div>
                    <div class="pc-tracking-meta-grid__latest">
                        <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ __('police.tracking.latest_update') }}</dt>
                        <dd class="text-sm font-semibold text-slate-900 m-0">{{ $report->updates->first()?->description ?? __('police.tracking.no_updates') }}</dd>
                    </div>
                </div>

                <!-- Timeline Section -->
                <div>
                    <h3 class="text-base font-bold text-[var(--pc-brand-dark)] mb-2 flex items-center gap-2">
                        <x-icon name="clock" class="w-4 h-4 text-[var(--pc-brand-primary)]" />
                        Official Activity Log
                    </h3>
                    @include('police.reports.timeline', ['updates' => $report->updates])
                </div>
            </article>

            @if ($report->report_type === \App\Models\PoliceReport::REPORT_TYPE_POLICE
                && $report->police_ai_translation_consent_at !== null)
                <section class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-950" aria-labelledby="anonymous-translation-consent-heading">
                    <h2 id="anonymous-translation-consent-heading" class="text-base font-bold">{{ __('police.translation.consent_management_title') }}</h2>
                    <p class="mt-2 text-sm">{{ __('police.translation.revoke_notice') }}</p>
                    <form method="POST" action="{{ route('police.reports.track.translation-consent.revoke') }}" class="mt-4 space-y-3">
                        @csrf
                        <input type="hidden" name="reference" value="{{ $report->reference }}">
                        <div>
                            <label for="translation-revocation-tracking-code" class="block text-sm font-medium">{{ __('police.tracking.code') }}</label>
                            <input id="translation-revocation-tracking-code" name="tracking_code" type="password" required minlength="8" maxlength="32" autocomplete="off" class="pc-input mt-1">
                            @error('tracking_code')
                                <p class="pc-field-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <label class="flex items-start gap-3 text-sm">
                            <input type="checkbox" name="confirm_revocation" value="1" required class="mt-1">
                            <span>{{ __('police.translation.revoke_confirmation') }}</span>
                        </label>
                        <button type="submit" class="pc-btn pc-btn--outline">{{ __('police.translation.revoke_button') }}</button>
                    </form>
                </section>
            @elseif ($report->report_type === \App\Models\PoliceReport::REPORT_TYPE_POLICE)
                <section class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-950" aria-labelledby="anonymous-translation-consent-heading">
                    <h2 id="anonymous-translation-consent-heading" class="text-base font-bold">{{ __('police.form.translation_consent_title') }}</h2>
                    <p class="mt-2 text-sm">{{ __('police.form.translation_consent_notice') }}</p>
                    <form method="POST" action="{{ route('police.reports.track.translation-consent.grant') }}" class="mt-4 space-y-3">
                        @csrf
                        <input type="hidden" name="reference" value="{{ $report->reference }}">
                        <div>
                            <label for="translation-grant-tracking-code" class="block text-sm font-medium">{{ __('police.tracking.code') }}</label>
                            <input id="translation-grant-tracking-code" name="tracking_code" type="password" required minlength="8" maxlength="32" autocomplete="off" class="pc-input mt-1">
                        </div>
                        <label class="flex items-start gap-3 text-sm">
                            <input type="checkbox" name="accept_translation_consent" value="1" required class="mt-1">
                            <span>{{ __('police.translation.grant_consent_confirmation') }}</span>
                        </label>
                        @error('tracking_code')
                            <p class="pc-field-error" role="alert">{{ $message }}</p>
                        @enderror
                        @error('accept_translation_consent')
                            <p class="pc-field-error" role="alert">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="pc-btn pc-btn--outline">{{ __('police.translation.grant_consent_button') }}</button>
                    </form>
                </section>
            @endif

            <p class="text-xs text-slate-500 leading-relaxed text-center">
                {{ __('police.confirmation.no_outcome_promise') }}
            </p>
        </div>
    </section>
</x-layouts.app>
