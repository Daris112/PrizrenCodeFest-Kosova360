<x-layouts.app :title="__('police.confirmation.title')" current="police.index">
    <section class="pc-section">
        <div class="pc-container pc-police-narrow">
            <article class="pc-card pc-police-confirmation">
                <span class="pc-police-confirmation__icon"><x-icon name="check" class="h-7 w-7" /></span>
                <p class="pc-eyebrow">{{ __('police.confirmation.eyebrow') }}</p>
                <h1 class="pc-page-title">{{ __('police.confirmation.title') }}</h1>
                <p>{{ __('police.confirmation.description') }}</p>
                <div class="pc-police-reference">
                    <span>{{ __('police.confirmation.reference_label') }}</span>
                    <strong>{{ $report->reference }}</strong>
                </div>
                @if ($report->is_anonymous)
                    <x-alert type="warning" :title="__('police.confirmation.tracking_code_title')" class="mt-5">
                        <p>{{ __('police.confirmation.tracking_code_explanation') }}</p>
                        <p class="pc-police-tracking-code">{{ $trackingCode }}</p>
                        <p>{{ __('police.confirmation.tracking_code_warning') }}</p>
                    </x-alert>
                    <x-button :href="route('police.reports.track')" variant="primary" class="mt-5">
                        {{ __('police.confirmation.track_anonymous') }}
                    </x-button>
                @else
                    <p class="pc-helper mt-5">{{ __('police.confirmation.account_tracking') }}</p>
                    <x-button :href="route('police.reports.show', ['report' => $report->reference])" variant="primary" class="mt-5">
                        {{ __('police.confirmation.view_report') }}
                    </x-button>
                @endif
                <p class="pc-caption mt-5">{{ __('police.confirmation.no_outcome_promise') }}</p>
            </article>
        </div>
    </section>
</x-layouts.app>
