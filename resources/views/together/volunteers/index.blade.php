<x-layouts.app :title="__('together.volunteers.title')" current="volunteering.index">
    <section class="pc-section"><div class="pc-container">
        <p class="pc-eyebrow">{{ __('together.title') }}</p><h1 class="pc-page-title">{{ __('together.volunteers.title') }}</h1>
        @if ($profiles->isEmpty())
            <x-empty-state :title="__('together.volunteers.empty')" :description="__('together.intro')" />
        @else
            <div class="pc-community-card-grid">
                @foreach ($profiles as $profile)
                    <article class="pc-card pc-community-issue-card">
                        @if ($profile->photo_path)
                            <img class="pc-community-photo-preview" src="{{ route('volunteering.volunteers.photo', $profile->user) }}" alt="" loading="lazy">
                        @endif
                        <p class="pc-caption">{{ $profile->municipality?->nameFor(app()->getLocale()) }}</p>
                        <h2><a href="{{ route('volunteering.volunteers.show', $profile->user) }}">{{ $profile->user->name }}</a></h2>
                        <p>{{ \Illuminate\Support\Str::limit($profile->biography, 150) }}</p>
                        <a class="pc-text-link" href="{{ route('volunteering.volunteers.show', $profile->user) }}">{{ __('together.activities.view') }}</a>
                    </article>
                @endforeach
            </div>
            <div class="pc-pagination">{{ $profiles->links() }}</div>
        @endif
    </div></section>
</x-layouts.app>
