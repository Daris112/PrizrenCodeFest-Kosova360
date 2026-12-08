<x-layouts.dashboard :title="$report->reference" current="police.staff.reports.index">
    <section class="pc-section"><div class="pc-container space-y-5">
        @if (session('info'))<x-alert type="info">{{ session('info') }}</x-alert>@endif
        @if (session('success'))<x-alert type="success">{{ session('success') }}</x-alert>@endif
        <a href="{{ route('police.staff.reports.invalidated.index') }}">{{ __('report_moderation.back_to_archive') }}</a>
        <article class="pc-card space-y-4 p-6">
            <p class="pc-eyebrow">{{ $report->reference }} · {{ __('report_moderation.invalid_status') }}</p>
            <h1 class="pc-page-title">{{ $report->title }}</h1>
            <p class="whitespace-pre-line">{{ $report->description }}</p>
            <p>{{ $report->municipalityNameFor(app()->getLocale()) }} · {{ $report->created_at->translatedFormat('M j, Y H:i') }}</p>
            @foreach ($report->updates as $update)
                <div class="border-t pt-3"><strong>{{ $update->action === 'invalid' ? __('report_moderation.invalid_reason') : $update->action }}</strong><p>{{ $update->description }}</p><small>{{ $update->staffUser?->name }} · {{ $update->created_at->translatedFormat('M j, Y H:i') }}</small></div>
            @endforeach
        </article>
        <x-reports.moderation-actions :report="$report" :can-invalidate="true" route-prefix="police.staff.reports" />
    </div></section>
</x-layouts.dashboard>
