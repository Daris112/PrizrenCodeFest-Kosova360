<x-layouts.dashboard :title="__('report_moderation.archive_title')" current="police.staff.reports.index">
    <section class="pc-section">
        <div class="pc-container space-y-5">
            <header class="pc-dash-banner">
                <div><h1>{{ __('report_moderation.archive_title') }}</h1><p>{{ __('report_moderation.archive_description') }}</p></div>
                <a class="pc-btn pc-btn--outline" href="{{ route('police.staff.reports.index') }}">{{ __('report_moderation.back_to_reports') }}</a>
            </header>
            <div class="pc-card divide-y">
                @forelse ($reports as $report)
                    <a class="block p-4 hover:bg-slate-50" href="{{ route('police.staff.reports.invalidated.show', $report) }}">
                        <strong>{{ $report->reference }} · {{ $report->title }}</strong>
                        <p>{{ $report->updates->first()?->description }}</p>
                    </a>
                @empty
                    <p class="p-4">{{ __('report_moderation.archive_empty') }}</p>
                @endforelse
            </div>
            {{ $reports->links() }}
        </div>
    </section>
</x-layouts.dashboard>
