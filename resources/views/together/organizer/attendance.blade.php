<x-layouts.app :title="__('together.attendance.title')" current="volunteering.index">
    <section class="pc-section"><div class="pc-container">
        <p class="pc-eyebrow">{{ __('together.organizer.title') }}</p><h1 class="pc-page-title">{{ __('together.attendance.title') }}</h1>
        <h2 class="pc-section-title">{{ $activity->title }}</h2>
        <p class="pc-helper">{{ __('together.activities.complete_note') }}</p>
        @if ($activity->ends_at->isFuture())<p class="pc-status pc-status--pending">{{ __('together.attendance.not_ended') }}</p>@endif
        @if ($activity->registrations->isEmpty())
            <x-empty-state :title="__('together.organizer.empty')" :description="__('together.organizer.intro')" />
        @else
            <form method="POST" action="{{ route('volunteering.activities.attendance.store', $activity) }}" class="pc-card pc-community-form">
                @csrf
                @foreach ($activity->registrations as $index => $registration)
                    <fieldset class="pc-community-review">
                        <legend>{{ $registration->user->name }}</legend>
                        @if ($registration->attendance?->is_verified)
                            <p class="pc-status pc-status--completed">{{ __('together.attendance.already_verified') }}@if ($registration->attendance->attended) · {{ __('together.time', ['minutes' => $registration->attendance->verified_minutes]) }}@endif</p>
                        @else
                            <input type="hidden" name="attendance[{{ $index }}][registration_id]" value="{{ $registration->id }}">
                            <label class="pc-field"><span class="pc-label">{{ __('together.attendance.attended') }}</span><select class="pc-input" name="attendance[{{ $index }}][attended]" required><option value="1">{{ __('together.attendance.yes') }}</option><option value="0">{{ __('together.attendance.no') }}</option></select></label>
                            <label class="pc-field"><span class="pc-label">{{ __('together.attendance.minutes') }}</span><input class="pc-input" type="number" name="attendance[{{ $index }}][verified_minutes]" min="1" max="{{ $activity->duration_minutes }}" value="{{ $activity->duration_minutes }}"></label>
                        @endif
                    </fieldset>
                @endforeach
                @error('attendance')<p class="pc-field-error">{{ $message }}</p>@enderror
                <x-button type="submit" variant="community" :disabled="$activity->ends_at->isFuture()">{{ __('together.attendance.save') }}</x-button>
            </form>
        @endif
    </div></section>
</x-layouts.app>
