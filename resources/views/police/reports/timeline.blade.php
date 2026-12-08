<ol class="pc-police-timeline">
    @foreach ($updates as $update)
        <li class="pc-police-timeline__item">
            <span class="pc-police-timeline__marker" aria-hidden="true"></span>
            <div>
                <p class="pc-police-timeline__heading">
                    @if ($update->action === 'invalid')
                        {{ __('report_moderation.mark_invalid') }}
                    @elseif ($update->action === 'validity_restored')
                        {{ __('report_moderation.restore') }}
                    @elseif ($update->new_status)
                        {{ __('police.status.'.$update->new_status) }}
                    @else
                        {{ __('police.staff.internal_note') }}
                    @endif
                    <time datetime="{{ $update->created_at->toIso8601String() }}">{{ $update->created_at->format('M j, Y · H:i') }}</time>
                </p>
                <p>{{ $update->description }}</p>
            </div>
        </li>
    @endforeach
</ol>
