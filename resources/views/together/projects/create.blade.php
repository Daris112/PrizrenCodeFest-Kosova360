<x-layouts.app :title="__('together.projects.propose')" current="volunteering.index">
    <section class="pc-section"><div class="pc-container pc-community-form-page">
        <p class="pc-eyebrow">{{ __('together.projects.title') }}</p><h1 class="pc-page-title">{{ __('together.projects.propose') }}</h1>
        <p class="pc-helper">{{ __('together.projects.not_endorsed') }}</p>
        <form method="POST" action="{{ route('projects.store') }}" enctype="multipart/form-data" class="pc-card pc-community-form">
            @csrf
            <div class="pc-form-grid">
                <label class="pc-field"><span class="pc-label">{{ __('together.projects.title') }} *</span><input class="pc-input" name="title" value="{{ old('title') }}" maxlength="180" required>@error('title')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.projects.municipality') }} *</span><select class="pc-input" name="municipality_id" required><option value="">—</option>@foreach ($municipalities as $municipality)<option value="{{ $municipality->id }}" @selected(old('municipality_id') == $municipality->id)>{{ $municipality->nameFor(app()->getLocale()) }}</option>@endforeach</select>@error('municipality_id')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.projects.category') }} *</span><select class="pc-input" name="category" required><option value="">—</option>@foreach (['environment', 'public_space', 'education', 'community_event', 'youth', 'other'] as $category)<option value="{{ $category }}" @selected(old('category') === $category)>{{ \Illuminate\Support\Str::headline($category) }}</option>@endforeach</select>@error('category')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.projects.location') }}</span><select class="pc-input" name="municipality_locality_id"><option value="">—</option>@foreach (\App\Models\MunicipalityLocality::query()->where('is_active', true)->with('municipality')->orderBy('name')->get() as $locality)<option value="{{ $locality->id }}" @selected(old('municipality_locality_id') == $locality->id)>{{ $locality->name }} · {{ $locality->municipality->nameFor(app()->getLocale()) }}</option>@endforeach</select>@error('municipality_locality_id')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.projects.timeline') }} *</span><input class="pc-input" name="estimated_timeline" value="{{ old('estimated_timeline') }}" maxlength="120" required>@error('estimated_timeline')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.organizer.cover') }}</span><input class="pc-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp">@error('photo')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.projects.title') }} *</span><textarea class="pc-input" name="description" rows="5" required>{{ old('description') }}</textarea>@error('description')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.projects.goals') }} *</span><textarea class="pc-input" name="goals" rows="4" required>{{ old('goals') }}</textarea>@error('goals')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
                <label class="pc-field"><span class="pc-label">{{ __('together.projects.benefits') }} *</span><textarea class="pc-input" name="expected_benefits" rows="4" required>{{ old('expected_benefits') }}</textarea>@error('expected_benefits')<span class="pc-field-error">{{ $message }}</span>@enderror</label>
            </div>
            <x-button type="submit" variant="community">{{ __('together.projects.propose') }}</x-button>
        </form>
    </div></section>
</x-layouts.app>
