<x-layouts.app :title="__('community.announcements.title')" current="community.index">
    <section class="pc-section pc-announcements-page">
        <div class="pc-container">
            <div class="pc-community-section-heading">
                <div>
                    <p class="pc-eyebrow">{{ __('community.title') }}</p>
                    <h1 class="pc-page-title">{{ __('community.announcements.title') }}</h1>
                    <p class="pc-description">{{ __('community.announcements.intro') }}</p>
                </div>
                @auth
                    @if (in_array(auth()->user()->role, ['municipal_staff', 'municipal_admin', 'super_admin'], true))
                        <x-button :href="route('community.announcements.create')" variant="primary">{{ __('community.announcements.create') }}</x-button>
                    @endif
                    @if (in_array(auth()->user()->role, ['municipal_admin', 'super_admin'], true))
                        <x-button :href="route('community.announcements.manage')" variant="outline">{{ __('community.announcements.manage') }}</x-button>
                    @endif
                @endauth
            </div>
            @if (auth()->user()?->role === 'citizen')
                <p class="pc-card pc-community-context" role="status">
                    @if ($citizenMunicipality)
                        <strong>{{ __('community.my_municipality') }}:</strong> {{ $citizenMunicipality->nameFor(app()->getLocale()) }}
                    @else
                        {{ __('community.municipality_required') }} <a href="{{ route('account.complete.edit') }}">{{ __('community.complete_profile') }}</a>
                    @endif
                </p>
            @endif
            @forelse ($announcements as $announcement)
                <article class="pc-card pc-community-announcement">
                    <span class="pc-caption">
                        <a href="{{ route('community.municipality', ['municipality' => $announcement->municipality->code]) }}">{{ $announcement->municipality->nameFor(app()->getLocale()) }}</a>
                        · {{ $announcement->published_at->format('M j, Y') }}
                    </span>
                    <h2>{{ $announcement->title }}</h2>
                    <p>{{ $announcement->description }}</p>
                </article>
            @empty
                <x-empty-state :title="__('community.announcements.empty')" :description="__('community.announcements.intro')" />
            @endforelse
            @if ($announcements->isNotEmpty())<div class="mt-6">{{ $announcements->links() }}</div>@endif
        </div>
    </section>
</x-layouts.app>
