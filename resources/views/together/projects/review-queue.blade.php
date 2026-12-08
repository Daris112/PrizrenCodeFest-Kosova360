<x-layouts.app :title="__('together.projects.review_queue')" current="volunteering.index">
    <section class="pc-section"><div class="pc-container">
        <p class="pc-eyebrow">{{ __('together.organizer.title') }}</p><h1 class="pc-page-title">{{ __('together.projects.review_queue') }}</h1>
        @forelse ($projects as $proposal)
            <article class="pc-card pc-community-report-row">
                <div><p class="pc-caption">{{ $proposal->municipality->nameFor(app()->getLocale()) }} · {{ \Illuminate\Support\Str::headline($proposal->status) }} · {{ $proposal->supporters_count }} {{ __('together.projects.supports') }}</p><h2><a href="{{ route('projects.show', $proposal) }}">{{ $proposal->title }}</a></h2><p>{{ \Illuminate\Support\Str::limit($proposal->description, 160) }}</p><span class="pc-caption">{{ $proposal->proposer->name }}</span></div>
                <x-button :href="route('projects.show', $proposal)" variant="outline">{{ __('together.projects.review') }}</x-button>
            </article>
        @empty
            <x-empty-state :title="__('together.projects.empty')" :description="__('together.projects.review_queue')" />
        @endforelse
        <div class="pc-pagination">{{ $projects->links() }}</div>
    </div></section>
</x-layouts.app>
