@php
    $translatedFields = $report->display_translations ?? [];
    $processingFields = $report->translation_processing_fields ?? [];
    $pendingFields = $report->translation_pending_fields ?? [];
    $reviewFields = $report->translation_review_fields ?? [];
    $hasOriginalPublicText = count(array_diff(['public_title', 'public_description'], array_keys($translatedFields))) > 0;
@endphp
@if ($hasOriginalPublicText && ($report->community_original_locale === null || $report->community_original_locale !== app()->getLocale()))
    <span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-600" role="note">
        {{ $report->community_original_locale === null ? __('community_ui.original_content_unknown') : __('community_ui.original_content', ['locale' => strtoupper($report->community_original_locale)]) }}
    </span>
@endif
@if ($translatedFields !== [])
    <span class="inline-flex rounded-full border border-blue-200 bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-800" lang="{{ app()->getLocale() }}">
        {{ __('language_intelligence.translated') }} · {{ strtoupper(app()->getLocale()) }}
    </span>
@endif
@if ($processingFields !== [])
    <span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-600" role="status">
        {{ __('language_intelligence.processing') }}
    </span>
@endif
@if ($pendingFields !== [])
    <span class="inline-flex rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs text-slate-600" role="status">
        {{ __('language_intelligence.pending') }}
    </span>
@endif
@if ($reviewFields !== [])
    <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs text-amber-800" role="status">
        {{ __('language_intelligence.awaiting_review') }}
    </span>
@endif
@if (($report->translation_failed_fields ?? []) !== [])
    <span class="inline-flex rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-xs text-rose-800" role="status">
        {{ __('language_intelligence.status.failed') }}
    </span>
@endif
@if ($translatedFields !== [])
    <details class="mt-2 text-sm">
        <summary class="w-fit cursor-pointer font-semibold text-[var(--pc-brand-primary)] underline">{{ __('language_intelligence.view_original') }}</summary>
        @if (isset($translatedFields['public_title']))<p class="mt-2"><strong>{{ $report->public_title }}</strong></p>@endif
        @if (isset($translatedFields['public_description']))<p class="mt-1">{{ $report->public_description }}</p>@endif
    </details>
@endif
