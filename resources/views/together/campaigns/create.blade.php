<x-layouts.app :title="__('together.campaigns.create')" current="volunteering.index">
    <section class="pc-section"><div class="pc-container pc-community-form-page">
        <p class="pc-eyebrow">{{ __('together.organizer.title') }}</p><h1 class="pc-page-title">{{ __('together.campaigns.create') }}</h1>
        <form method="POST" action="{{ route('volunteering.campaigns.store') }}" enctype="multipart/form-data" class="pc-card pc-community-form">
            @csrf
            @if (in_array(auth()->user()->role, ['municipal_staff', 'municipal_admin'], true))
                <input type="hidden" name="municipality_id" value="{{ $municipalityContext }}">
            @endif
            <div class="pc-form-grid">
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.campaign_title') }} *</span><input class="pc-input" name="title" value="{{ old('title') }}" required maxlength="180">@error('title')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                @if (in_array(auth()->user()->role, ['super_admin', 'volunteer_organizer'], true))
                    <label class="pc-field"><span class="pc-label">{{ __('together.organizer.municipality') }}</span><select class="pc-input" name="municipality_id"><option value="">—</option>@foreach ($municipalities as $municipality)<option value="{{ $municipality->id }}" @selected(old('municipality_id', $municipalityContext) == $municipality->id)>{{ $municipality->nameFor(app()->getLocale()) }}</option>@endforeach</select></label>
                @endif
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.starts_on') }} *</span><input class="pc-input" type="date" name="starts_on" value="{{ old('starts_on') }}" required>@error('starts_on')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.ends_on') }} *</span><input class="pc-input" type="date" name="ends_on" value="{{ old('ends_on') }}" required>@error('ends_on')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.cover') }}</span><input class="pc-input" type="file" name="cover" accept="image/jpeg,image/png,image/webp">@error('cover')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.campaign_description') }} *</span><textarea class="pc-input" name="description" rows="6" required>{{ old('description') }}</textarea>@error('description')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
            </div>
            @if ($activities->isNotEmpty())
                <fieldset class="pc-community-review"><legend>{{ __('together.organizer.related_activities') }}</legend>
                    @foreach ($activities as $activity)
                        <label class="pc-field"><input type="checkbox" name="activity_ids[]" value="{{ $activity->id }}" @checked(in_array($activity->id, old('activity_ids', [])))> {{ $activity->title }}</label>
                    @endforeach
                </fieldset>
            @endif
            @error('activity_ids')<p class="pc-field-error">{{ $message }}</p>@enderror
            <x-button type="submit" variant="community">{{ __('together.organizer.submit_campaign') }}</x-button>
        </form>
    </div></section>
</x-layouts.app>
