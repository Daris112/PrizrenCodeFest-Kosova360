<x-layouts.app :title="__('community.announcements.manage')" current="community.index">
    <section class="pc-section pc-announcements-page pc-announcements-page--manage">
        <div class="pc-container">
            @if (session('success'))<x-alert type="success" class="mb-5">{{ session('success') }}</x-alert>@endif
            <p class="pc-eyebrow">{{ __('community.title') }}</p>
            <h1 class="pc-page-title">{{ __('community.announcements.manage') }}</h1>
            @forelse ($announcements as $announcement)
                <article class="pc-card pc-community-announcement pc-community-announcement-manage">
                    <div>
                        <span class="pc-caption">{{ $announcement->municipality->nameFor(app()->getLocale()) }} · {{ $announcement->creator->name }}</span>
                        <h2>{{ $announcement->title }}</h2>
                        <p>{{ $announcement->description }}</p>
                        <x-status-badge :status="$announcement->is_published ? 'approved' : 'pending'">
                            {{ $announcement->is_published ? __('community.announcements.published') : __('community.announcements.draft') }}
                        </x-status-badge>
                    </div>
                    <form method="POST" action="{{ route('community.announcements.approval', $announcement) }}" class="pc-community-tool-form">
                        @csrf @method('PATCH')
                        <input type="hidden" name="is_published" value="{{ $announcement->is_published ? '0' : '1' }}">
                        @if (! $announcement->is_published)
                            <x-form.input name="published_at" :label="__('community.announcements.publish_at')" type="datetime-local" :value="old('published_at')" />
                            <x-form.input name="expires_at" :label="__('community.announcements.expires_at')" type="datetime-local" :value="old('expires_at')" />
                        @endif
                        <x-button type="submit" variant="{{ $announcement->is_published ? 'outline' : 'community' }}">
                            {{ $announcement->is_published ? __('community.announcements.unpublish') : __('community.announcements.publish') }}
                        </x-button>
                    </form>
                </article>
            @empty
                <x-empty-state :title="__('community.announcements.empty')" :description="__('community.announcements.intro')" />
            @endforelse
            @if ($announcements->isNotEmpty())<div class="mt-6">{{ $announcements->links() }}</div>@endif
        </div>
    </section>
</x-layouts.app>
