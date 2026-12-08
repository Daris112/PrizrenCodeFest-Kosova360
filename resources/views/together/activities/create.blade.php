<x-layouts.app :title="__('together.organizer.create')" current="volunteering.index">
    <section class="pc-section"><div class="pc-container pc-community-form-page">
        <p class="pc-eyebrow">{{ __('together.organizer.title') }}</p>
        <h1 class="pc-page-title">{{ __('together.organizer.create') }}</h1>
        <p class="pc-description">{{ __('together.safety.text') }}</p>
        <form method="POST" action="{{ route('volunteering.activities.store') }}" enctype="multipart/form-data" class="pc-card pc-community-form">
            @csrf
            @if (in_array(auth()->user()->role, ['municipal_staff', 'municipal_admin'], true))
                <input type="hidden" name="municipality_id" value="{{ $municipalityContext }}">
            @endif
            <div class="pc-form-grid">
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.title_label') }} *</span><input class="pc-input" name="title" value="{{ old('title') }}" maxlength="180" required>@error('title')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.category') }} *</span><select class="pc-input" name="category" required><option value="">—</option>@foreach (\App\Models\VolunteerActivity::CATEGORIES as $category)<option value="{{ $category }}" @selected(old('category') === $category)>{{ \Illuminate\Support\Str::headline($category) }}</option>@endforeach</select>@error('category')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                @if (auth()->user()->role === 'super_admin' || auth()->user()->role === 'volunteer_organizer')
                    <label class="pc-field"><span class="pc-label">{{ __('together.organizer.municipality') }}</span><select class="pc-input" name="municipality_id"><option value="">—</option>@foreach ($municipalities as $municipality)<option value="{{ $municipality->id }}" @selected(old('municipality_id', $municipalityContext) == $municipality->id)>{{ $municipality->nameFor(app()->getLocale()) }}</option>@endforeach</select>@error('municipality_id')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                @endif
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.location') }} *</span><input class="pc-input" name="location" value="{{ old('location') }}" required maxlength="180">@error('location')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.starts_at') }} *</span><input class="pc-input" type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required>@error('starts_at')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.ends_at') }} *</span><input class="pc-input" type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" required>@error('ends_at')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.duration') }} *</span><input class="pc-input" type="number" name="duration_minutes" min="15" max="1440" value="{{ old('duration_minutes') }}" required>@error('duration_minutes')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.capacity') }}</span><input class="pc-input" type="number" name="max_participants" min="1" max="5000" value="{{ old('max_participants') }}">@error('max_participants')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.minimum_age') }}</span><input class="pc-input" type="number" name="minimum_age" min="13" max="100" value="{{ old('minimum_age') }}">@error('minimum_age')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.deadline') }}</span><input class="pc-input" type="datetime-local" name="registration_deadline" value="{{ old('registration_deadline') }}">@error('registration_deadline')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.skills') }}</span><textarea class="pc-input" name="required_skills" rows="3">{{ old('required_skills') }}</textarea>@error('required_skills')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.requirements') }}</span><textarea class="pc-input" name="participation_requirements" rows="3">{{ old('participation_requirements') }}</textarea>@error('participation_requirements')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.description') }} *</span><textarea class="pc-input" name="description" rows="6" required>{{ old('description') }}</textarea>@error('description')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.safety') }} *</span><textarea class="pc-input" name="safety_information" rows="5" required>{{ old('safety_information', __('together.safety.text')) }}</textarea>@error('safety_information')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.cover') }}</span><input class="pc-input" type="file" name="cover" accept="image/jpeg,image/png,image/webp">@error('cover')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><input type="checkbox" name="adult_supervision_required" value="1" @checked(old('adult_supervision_required'))> {{ __('together.organizer.supervision') }}</label>
                <fieldset class="pc-card pc-card--padding-lg pc-stack sm:col-span-2">
                    <legend class="pc-section-title">Volunteer Rewards</legend>
                    <p class="pc-helper">Optional Civic Rewards points are added after an authorized organizer verifies attendance.</p>
                    <label class="pc-field"><span><input type="checkbox" name="volunteer_reward_enabled" value="1" @checked(old('volunteer_reward_enabled'))> Enable activity reward points</span></label>
                    <label class="pc-field"><span class="pc-label">Additional points for verified completion</span><input class="pc-input" type="number" name="volunteer_reward_points" min="1" max="1000" value="{{ old('volunteer_reward_points') }}">@error('volunteer_reward_points')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                    <label class="pc-field"><span class="pc-label">Reward description</span><input class="pc-input" name="volunteer_reward_description" maxlength="1000" value="{{ old('volunteer_reward_description') }}" placeholder="For example, 20 bonus Civic Rewards points"></label>
                    <label class="pc-field"><span class="pc-label">Eligibility or completion conditions</span><textarea class="pc-input" name="volunteer_reward_conditions" rows="2" maxlength="1000">{{ old('volunteer_reward_conditions') }}</textarea></label>
                </fieldset>
            </div>
            <x-button type="submit" variant="community">{{ __('together.organizer.save') }}</x-button>
        </form>
    </div></section>
</x-layouts.app>
