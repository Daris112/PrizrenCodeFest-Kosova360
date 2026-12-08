<x-layouts.app :title="$proposal->title" current="volunteering.index">
    <section class="pc-section pc-project-proposals-page"><div class="pc-container">
        <a class="pc-text-link" href="{{ route('projects.index') }}">← {{ __('together.projects.title') }}</a>
        <div class="pc-community-report-heading">
            <div><p class="pc-eyebrow">{{ $proposal->municipality->nameFor(app()->getLocale()) }} · {{ \Illuminate\Support\Str::headline($proposal->category) }}</p><h1 class="pc-page-title">{{ $proposal->title }}</h1></div>
            <x-status-badge :status="$proposal->status">{{ \Illuminate\Support\Str::headline($proposal->status) }}</x-status-badge>
        </div>

        @if ($proposal->status === 'submitted' || $proposal->status === 'under_review' || $proposal->status === 'information_requested')
            <div class="pc-card pc-community-tool-form"><strong>{{ __('together.projects.submitted_public') }}</strong><p>{{ __('together.projects.not_endorsed') }}</p></div>
        @elseif (in_array($proposal->status, ['approved', 'in_progress', 'completed'], true))
            <div class="pc-card pc-community-tool-form"><strong>{{ __('together.projects.approved_status') }}</strong><p>{{ __('together.projects.approved_not_authorized') }}</p></div>
        @endif

        <div class="pc-community-detail-grid">
            <article class="pc-card pc-community-report-content">
                <h2 class="pc-section-title">{{ __('together.projects.title') }}</h2>
                @if (in_array($proposal->status, ['approved', 'in_progress', 'completed'], true) && $proposal->photo_path)
                    <img src="{{ route('projects.photo', $proposal) }}" alt="" loading="lazy" class="pc-community-photo-preview">
                @endif
                <p>{{ $proposal->description }}</p>
                <h3>{{ __('together.projects.goals') }}</h3><p>{{ $proposal->goals }}</p>
                <h3>{{ __('together.projects.benefits') }}</h3><p>{{ $proposal->expected_benefits }}</p>
                <dl><dt>{{ __('together.projects.timeline') }}</dt><dd>{{ $proposal->estimated_timeline }}</dd>
                    @if ($proposal->locality)<dt>{{ __('together.projects.location') }}</dt><dd>{{ $proposal->locality->name }}</dd>@endif
                    <dt>{{ __('together.projects.supports') }}</dt><dd>{{ $proposal->supporters_count }}</dd>
                </dl>
                @auth
                    @if ($proposal->proposer_user_id !== auth()->id() && in_array($proposal->status, ['submitted', 'under_review', 'approved', 'in_progress', 'completed'], true))
                        <form method="POST" action="{{ route('projects.support', $proposal) }}">@csrf
                            <x-button type="submit" variant="community">{{ $isSupporter ? __('together.projects.remove_support') : __('together.projects.support') }}</x-button>
                        </form>
                    @endif
                @else
                    <x-button :href="route('login')" variant="community">{{ __('together.projects.support') }}</x-button>
                @endauth

                @if ($proposal->statusHistory->isNotEmpty())
                    <h3>{{ __('together.projects.review') }}</h3>
                    @foreach ($proposal->statusHistory as $history)
                        <div class="pc-community-timeline-item"><strong>{{ \Illuminate\Support\Str::headline($history->new_status) }}</strong><p>{{ $history->public_message }}</p><span class="pc-caption">{{ $history->created_at->translatedFormat('M j, Y') }}</span></div>
                    @endforeach
                @endif
            </article>
            <aside class="pc-card pc-community-timeline">
                <h2>{{ __('together.projects.progress') }}</h2>
                @forelse ($proposal->progressUpdates as $update)
                    <div class="pc-community-timeline-item">
                        <strong>{{ $update->title }}</strong>
                        @if ($update->photo_path)<img src="{{ route('projects.progress.photo', [$proposal, $update]) }}" alt="" loading="lazy" class="pc-community-photo-preview">@endif
                        <p>{{ $update->description }}</p><span class="pc-caption">{{ $update->created_at->translatedFormat('M j, Y') }}</span>
                    </div>
                @empty
                    <p>{{ __('together.projects.no_progress') }}</p>
                @endforelse
            </aside>
        </div>

        @auth
            @can('review', $proposal)
                <section class="pc-card pc-community-tool-form">
                    <h2>{{ __('together.projects.review') }}</h2>
                    <form method="POST" action="{{ route('projects.review', $proposal) }}">@csrf @method('PATCH')
                        <label class="pc-field"><span class="pc-label">{{ __('together.projects.status') }}</span><select class="pc-input" name="status" required>
                            @foreach (match ($proposal->status) {
                                'submitted' => ['under_review', 'information_requested', 'approved', 'rejected'],
                                'under_review' => ['information_requested', 'approved', 'rejected'],
                                'information_requested' => ['under_review', 'rejected'],
                                'approved' => ['in_progress', 'completed'],
                                'in_progress' => ['completed'],
                                default => [],
                            } as $status)<option value="{{ $status }}">{{ \Illuminate\Support\Str::headline($status) }}</option>@endforeach
                        </select></label>
                        <label class="pc-field"><span class="pc-label">{{ __('together.projects.public_message') }}</span><textarea class="pc-input" name="public_message" rows="3"></textarea></label>
                        <label class="pc-field"><span class="pc-label">{{ __('together.projects.internal_note') }}</span><textarea class="pc-input" name="internal_note" rows="3"></textarea></label>
                        <x-button type="submit">{{ __('together.projects.save_review') }}</x-button>
                    </form>
                </section>
            @endcan
            @can('progress', $proposal)
                @if (in_array($proposal->status, ['approved', 'in_progress'], true))
                    <section class="pc-card pc-community-tool-form">
                        <h2>{{ __('together.projects.add_progress') }}</h2>
                        <form method="POST" action="{{ route('projects.progress.store', $proposal) }}" enctype="multipart/form-data">@csrf
                            <label class="pc-field"><span class="pc-label">{{ __('together.projects.progress_title') }}</span><input class="pc-input" name="title" required maxlength="160"></label>
                            <label class="pc-field"><span class="pc-label">{{ __('together.projects.progress_description') }}</span><textarea class="pc-input" name="description" rows="4" required></textarea></label>
                            <label class="pc-field"><span class="pc-label">{{ __('together.organizer.cover') }}</span><input class="pc-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
                            <label><input type="checkbox" name="is_public" value="1"> {{ __('together.projects.public_progress') }}</label>
                            <x-button type="submit" variant="community">{{ __('together.projects.add_progress') }}</x-button>
                        </form>
                    </section>
                @endif
            @endcan
        @endauth
    </div></section>
</x-layouts.app>
