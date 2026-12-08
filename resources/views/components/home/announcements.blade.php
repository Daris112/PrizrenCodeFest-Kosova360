<section class="pc-home-section pc-home-announcements" aria-labelledby="announcements-heading">
    <div class="pc-container">
        <div class="pc-home-section-heading">
            <p class="pc-eyebrow">{{ __('home.announcements_eyebrow') }}</p>
            <h2 id="announcements-heading" class="pc-section-title">{{ __('home.announcements_title') }}</h2>
            <p class="pc-description">{{ __('home.announcements_intro') }}</p>
        </div>
        @if ($announcements->isNotEmpty())
            <div class="pc-announcement-grid">
                @foreach ($announcements as $announcement)
                    <article class="pc-announcement">
                        <div class="pc-announcement-topline">
                            <span class="pc-announcement-icon" aria-hidden="true"><x-icon name="map-pin" class="h-5 w-5" /></span>
                            <span class="pc-announcement-category">{{ $announcement->municipality?->nameFor(app()->getLocale()) }}</span>
                        </div>
                        <h3>{{ $announcement->title }}</h3>
                        <p class="pc-announcement-copy">{{ \Illuminate\Support\Str::limit(strip_tags($announcement->description), 160) }}</p>
                        <div class="pc-announcement-bottom">
                            <time datetime="{{ $announcement->published_at->toDateString() }}">{{ $announcement->published_at->translatedFormat('M j, Y') }}</time>
                            <a href="{{ route('community.announcements.index', ['municipality' => $announcement->municipality_id]) }}">
                                {{ __('home.read_more') }} <x-icon name="arrow-up-right" class="h-4 w-4" />
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="pc-announcements-empty">
                <span><x-icon name="bell" class="h-6 w-6" /></span>
                <div><strong>{{ __('home.announcements_empty_title') }}</strong><p>{{ __('home.announcements_empty_text') }}</p></div>
            </div>
        @endif
        <a class="pc-text-link" href="{{ route('community.announcements.index') }}">
            {{ __('home.view_all_updates') }} <x-icon name="arrow-up-right" class="h-4 w-4" />
        </a>
    </div>
</section>
