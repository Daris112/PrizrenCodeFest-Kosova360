<x-layouts.app :title="__('together.certificates.title')" current="volunteering.index">
    <section class="pc-section"><div class="pc-container" style="max-width: 760px">
        <article class="pc-card pc-community-report-content">
            <p class="pc-eyebrow">{{ __('together.title') }}</p>
            <h1 class="pc-page-title">{{ __('together.certificates.title') }}</h1>
            <p>{{ __('together.certificates.participant') }}: <strong>{{ $certificate->user->name }}</strong></p>
            @if ($certificate->activity)<p>{{ __('together.certificates.activity') }}: <strong>{{ $certificate->activity->title }}</strong></p>@endif
            @if ($certificate->achievement)<p>{{ __('together.certificates.achievement') }}: <strong>{{ $certificate->achievement->name }}</strong></p>@endif
            @if ($certificate->verified_minutes)<p>{{ __('together.certificates.verified_time') }}: <strong>{{ number_format($certificate->verified_minutes / 60, 1) }} h</strong></p>@endif
            <p>{{ __('together.certificates.reference') }}: <strong>{{ $certificate->reference }}</strong></p>
            <p>{{ __('together.certificates.issued') }}: {{ $certificate->issued_at->translatedFormat('M j, Y') }}</p>
            <p class="pc-helper">{{ __('together.certificates.verification_note') }}</p>
            <button type="button" class="pc-btn pc-btn--outline" onclick="window.print()">{{ __('together.certificates.print') }}</button>
        </article>
    </div></section>
</x-layouts.app>
