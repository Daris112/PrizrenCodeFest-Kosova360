@php
    $steps = [
        __('community.form.category'),
        __('community.form.municipality'),
        __('community.form.description'),
        __('community.form.photos'),
        __('police.form.steps.review'),
    ];
@endphp

<x-layouts.app :title="__('community.form.title')" current="community.index">
    <section class="pc-section">
        <div class="pc-container pc-community-form-page">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('community.title'), 'href' => route('community.index')],
                ['label' => __('community.form.title')],
            ]" />
            <p class="pc-eyebrow">{{ __('community.form.eyebrow') }}</p>
            <h1 class="pc-page-title">{{ __('community.form.title') }}</h1>
            <p class="pc-description">{{ __('community.form.intro') }}</p>
            <x-alert type="info" class="mb-6">{{ __('community.form.privacy') }}</x-alert>
            @if ($errors->any())
                <x-alert type="danger" :title="__('police.form.validation_title')" class="mb-6">
                    {{ __('police.form.validation_message') }}
                </x-alert>
            @endif
            <form method="POST" action="{{ route('community.reports.store') }}" enctype="multipart/form-data"
                  class="pc-community-form pc-card" data-community-wizard
                  data-initial-step="{{ $initialStep }}"
                  data-locality-url="{{ route('community.localities', ['municipality' => '__ID__']) }}"
                  data-duplicate-suggestions-url="{{ route('community.duplicate-suggestions') }}"
                  data-suggestions-loading="{{ __('duplicate_intelligence.loading') }}"
                  data-suggestions-error="{{ __('duplicate_intelligence.suggestions_unavailable') }}"
                  data-step-label="{{ __('community_ui.step_of') }}"
                  data-upload-failed="{{ __('report_attachments.upload_failed') }}">
                @csrf
                <input type="hidden" name="submission_key" value="{{ $submissionKey }}">
                <input type="hidden" name="duplicate_check_token" value="">
                <input type="hidden" name="duplicate_warning_acknowledged" value="0">
                <x-form.progress :steps="$steps" :current-step="$initialStep" />
                <p class="pc-helper">{{ __('community.form.required') }}</p>

                <fieldset class="pc-community-form-step" data-community-step="1">
                    <legend tabindex="-1">{{ __('community.form.category') }}</legend>
                    <x-form.select name="community_category_id" :label="__('community.form.category')" required data-community-category>
                        <option value="">{{ __('community.form.choose_category') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" data-category-slug="{{ $category->slug }}" @selected((string) old('community_category_id') === (string) $category->id)>
                                {{ $category->nameFor(app()->getLocale()) }}
                            </option>
                        @endforeach
                    </x-form.select>
                    <x-form.select name="community_subcategory" :label="__('community_report.form.subcategory')" required data-community-subcategory>
                        <option value="">{{ __('community_report.form.choose_subcategory') }}</option>
                        @foreach ($subcategories as $categorySlug => $items)
                            @foreach ($items as $subcategory => $translationKey)
                                <option value="{{ $subcategory }}" data-category="{{ $categorySlug }}" @selected(old('community_subcategory') === $subcategory)>{{ __('community_report.subcategories.'.$translationKey) }}</option>
                            @endforeach
                        @endforeach
                    </x-form.select>
                </fieldset>

                <fieldset class="pc-community-form-step" data-community-step="2" hidden>
                    <legend tabindex="-1">{{ __('community.form.municipality') }}</legend>
                    <div class="pc-community-form-fields">
                        <x-form.select name="municipality_id" :label="__('community.form.municipality')" required data-community-municipality>
                            <option value="">{{ __('community.form.choose_municipality') }}</option>
                            @foreach ($municipalities as $municipality)
                                @php($mapCenter = config('municipality-map-centers.'.$municipality->code))
                                <option value="{{ $municipality->id }}" data-center-lat="{{ $mapCenter[0] ?? '' }}" data-center-lng="{{ $mapCenter[1] ?? '' }}" @selected((string) old('municipality_id') === (string) $municipality->id)>
                                    {{ $municipality->nameFor(app()->getLocale()) }}
                                </option>
                            @endforeach
                        </x-form.select>
                        <x-form.input name="locality_text" :label="__('community_report.form.locality')" maxlength="160" :value="old('locality_text')" :help="__('community_report.form.locality_help')" />
                        <x-form.input name="street_name" :label="__('community_report.form.street')" maxlength="160" :value="old('street_name')" />
                        <x-form.input name="location_description" :label="__('community.form.location')" maxlength="255"
                                      :value="old('location_description')" :help="__('community.form.location_help')" />
                        <div class="pc-community-map-field">
                            <div>
                                <h2>{{ __('community.form.map') }}</h2>
                                <p class="pc-helper">{{ __('community.form.map_help') }}</p>
                            </div>
                            <div id="community-report-map" class="pc-community-map"
                                 role="application" aria-label="{{ __('community.form.map') }}"
                                 data-selected-label="{{ __('community.form.map_selected') }}"
                                 data-clear-label="{{ __('community.form.map_clear') }}"
                                 data-latitude="{{ old('latitude') }}"
                                 data-longitude="{{ old('longitude') }}"></div>
                            <p class="pc-community-map-selection" data-map-selection aria-live="polite">
                                @if (old('latitude') && old('longitude'))
                                    {{ __('community.form.map_selected') }}: {{ old('latitude') }}, {{ old('longitude') }}
                                @endif
                            </p>
                            <div class="pc-community-coordinate-fields">
                                <x-form.input name="latitude" :label="__('community.form.map_selected').' · latitude'" type="number" step="0.0000001" min="-90" max="90" :value="old('latitude')" required data-community-latitude />
                                <x-form.input name="longitude" :label="__('community.form.map_selected').' · longitude'" type="number" step="0.0000001" min="-180" max="180" :value="old('longitude')" required data-community-longitude />
                            </div>
                            <input type="hidden" name="location_confirmed" value="{{ old('location_confirmed') }}" data-community-location-confirmed>
                            <x-button type="button" variant="outline" class="pc-community-map-clear" data-map-clear>{{ __('community.form.map_clear') }}</x-button>
                            <p class="pc-caption">{{ __('community.form.map_notice') }}</p>
                            @error('latitude')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                            @error('longitude')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                            @error('location_confirmed')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </fieldset>

                <fieldset class="pc-community-form-step" data-community-step="3" hidden>
                    <legend tabindex="-1">{{ __('community.form.description') }}</legend>
                    <div class="pc-community-form-fields">
                        <section class="grid grid-cols-1 sm:grid-cols-2 gap-4" data-community-detail-group="roads" hidden>
                            <label class="block text-sm font-medium text-slate-700">{{ __('community_report.details.affected_road_users') }}<input class="pc-input mt-1" name="category_details[affected_road_users]" value="{{ old('category_details.affected_road_users') }}" maxlength="160"></label>
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="category_details[road_blocked]" value="1" @checked(old('category_details.road_blocked'))>{{ __('community_report.details.road_blocked') }}</label>
                            <label class="block text-sm font-medium text-slate-700 sm:col-span-2">{{ __('community_report.details.detail_observations') }}<textarea class="pc-textarea mt-1" name="category_details[detail_observations]" rows="2" maxlength="3000">{{ old('category_details.detail_observations') }}</textarea></label>
                        </section>
                        <section class="grid grid-cols-1 sm:grid-cols-2 gap-4" data-community-detail-group="lighting" hidden>
                            @foreach (['affected_lights_count', 'area_affected', 'problem_duration'] as $field)<label class="block text-sm font-medium text-slate-700">{{ __('community_report.details.'.$field) }}<input class="pc-input mt-1" name="category_details[{{ $field }}]" value="{{ old('category_details.'.$field) }}" maxlength="160"></label>@endforeach
                            <label class="block text-sm font-medium text-slate-700 sm:col-span-2">{{ __('community_report.details.detail_observations') }}<textarea class="pc-textarea mt-1" name="category_details[detail_observations]" rows="2">{{ old('category_details.detail_observations') }}</textarea></label>
                        </section>
                        <section class="grid grid-cols-1 sm:grid-cols-2 gap-4" data-community-detail-group="waste" hidden>
                            @foreach (['waste_type', 'affected_area_size', 'nearby_public_places'] as $field)<label class="block text-sm font-medium text-slate-700">{{ __('community_report.details.'.$field) }}<input class="pc-input mt-1" name="category_details[{{ $field }}]" value="{{ old('category_details.'.$field) }}" maxlength="255"></label>@endforeach
                            <label class="block text-sm font-medium text-slate-700 sm:col-span-2">{{ __('community_report.details.detail_observations') }}<textarea class="pc-textarea mt-1" name="category_details[detail_observations]" rows="2">{{ old('category_details.detail_observations') }}</textarea></label>
                        </section>
                        <section class="grid grid-cols-1 sm:grid-cols-2 gap-4" data-community-detail-group="water" hidden>
                            <label class="block text-sm font-medium text-slate-700">{{ __('community_report.details.water_problem_type') }}<input class="pc-input mt-1" name="category_details[water_problem_type]" value="{{ old('category_details.water_problem_type') }}" maxlength="160"></label>
                            @foreach (['problem_ongoing', 'nearby_properties_affected'] as $field)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="category_details[{{ $field }}]" value="1" @checked(old('category_details.'.$field))>{{ __('community_report.details.'.$field) }}</label>@endforeach
                            <label class="block text-sm font-medium text-slate-700 sm:col-span-2">{{ __('community_report.details.detail_observations') }}<textarea class="pc-textarea mt-1" name="category_details[detail_observations]" rows="2">{{ old('category_details.detail_observations') }}</textarea></label>
                        </section>
                        <section class="grid grid-cols-1 sm:grid-cols-2 gap-4" data-community-detail-group="public_space" hidden>
                            <label class="block text-sm font-medium text-slate-700">{{ __('community_report.details.facility_type') }}<input class="pc-input mt-1" name="category_details[facility_type]" value="{{ old('category_details.facility_type') }}" maxlength="160"></label>
                            @foreach (['area_accessible', 'safety_concern'] as $field)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="category_details[{{ $field }}]" value="1" @checked(old('category_details.'.$field))>{{ __('community_report.details.'.$field) }}</label>@endforeach
                            <label class="block text-sm font-medium text-slate-700 sm:col-span-2">{{ __('community_report.details.detail_observations') }}<textarea class="pc-textarea mt-1" name="category_details[detail_observations]" rows="2">{{ old('category_details.detail_observations') }}</textarea></label>
                        </section>
                        <section class="grid grid-cols-1 sm:grid-cols-2 gap-4" data-community-detail-group="environment" hidden>
                            <label class="block text-sm font-medium text-slate-700">{{ __('community_report.details.affected_area_size') }}<input class="pc-input mt-1" name="category_details[affected_area_size]" value="{{ old('category_details.affected_area_size') }}" maxlength="160"></label>
                            <label class="block text-sm font-medium text-slate-700">{{ __('community_report.details.problem_duration') }}<input class="pc-input mt-1" name="category_details[problem_duration]" value="{{ old('category_details.problem_duration') }}" maxlength="160"></label>
                            <label class="block text-sm font-medium text-slate-700 sm:col-span-2">{{ __('community_report.details.detail_observations') }}<textarea class="pc-textarea mt-1" name="category_details[detail_observations]" rows="2">{{ old('category_details.detail_observations') }}</textarea></label>
                        </section>
                        <section class="grid grid-cols-1 sm:grid-cols-2 gap-4" data-community-detail-group="services" hidden>
                            <label class="block text-sm font-medium text-slate-700">{{ __('community_report.details.service_type') }}<input class="pc-input mt-1" name="category_details[service_type]" value="{{ old('category_details.service_type') }}" maxlength="160"></label>
                            <label class="block text-sm font-medium text-slate-700">{{ __('community_report.details.problem_duration') }}<input class="pc-input mt-1" name="category_details[problem_duration]" value="{{ old('category_details.problem_duration') }}" maxlength="160"></label>
                            <label class="block text-sm font-medium text-slate-700 sm:col-span-2">{{ __('community_report.details.detail_observations') }}<textarea class="pc-textarea mt-1" name="category_details[detail_observations]" rows="2">{{ old('category_details.detail_observations') }}</textarea></label>
                        </section>
                        <section class="grid grid-cols-1 sm:grid-cols-2 gap-4" data-community-detail-group="animals" hidden>
                            <label class="block text-sm font-medium text-slate-700">{{ __('community_report.details.animal_safety_concern') }}<textarea class="pc-textarea mt-1" name="category_details[animal_safety_concern]" rows="2" maxlength="1000">{{ old('category_details.animal_safety_concern') }}</textarea></label>
                            <label class="block text-sm font-medium text-slate-700">{{ __('community_report.details.animal_location_context') }}<input class="pc-input mt-1" name="category_details[animal_location_context]" value="{{ old('category_details.animal_location_context') }}" maxlength="500"></label>
                            <label class="block text-sm font-medium text-slate-700 sm:col-span-2">{{ __('community_report.details.detail_observations') }}<textarea class="pc-textarea mt-1" name="category_details[detail_observations]" rows="2">{{ old('category_details.detail_observations') }}</textarea></label>
                        </section>
                        <section data-community-detail-group="other" hidden>
                            <label class="block text-sm font-medium text-slate-700">{{ __('community_report.details.detail_observations') }}<textarea class="pc-textarea mt-1" name="category_details[detail_observations]" rows="3" maxlength="3000">{{ old('category_details.detail_observations') }}</textarea></label>
                        </section>
                        <x-form.input name="title" :label="__('community.form.title_label')" required maxlength="120" :value="old('title')" />
                        <x-form.textarea name="description" :label="__('community.form.description')" required rows="6" minlength="20" maxlength="10000">
                            {{ old('description') }}
                        </x-form.textarea>
                        <p class="pc-helper">{{ __('community.form.description_help') }}</p>
                        <x-form.select name="report_language" :label="__('community_report.form.report_language')">
                            <option value="">{{ __('community_report.form.detect_report_language') }}</option>
                            @foreach (\App\Support\SupportedLocale::profiles() as $locale => $profile)
                                <option value="{{ $locale }}" @selected(old('report_language') === $locale)>{{ $profile['native_name'] }} — {{ $profile['language'] }}</option>
                            @endforeach
                        </x-form.select>
                        <p class="pc-helper">{{ __('community_report.form.report_language_help') }}</p>
                        <label class="flex items-start gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm leading-6 text-slate-700"><input class="mt-1" type="checkbox" name="ai_processing_consent" value="1" data-duplicate-ai-consent required @checked(old('ai_processing_consent'))><span>{{ __('duplicate_intelligence.ai_submission_consent') }}</span></label>
                        <div class="pc-duplicate-check-status" role="status" aria-live="polite">
                            <p data-duplicate-check-status hidden></p>
                            <button class="pc-btn pc-btn--outline" type="button" data-duplicate-check-retry hidden>{{ __('duplicate_intelligence.retry_check') }}</button>
                        </div>
                        <x-form.input name="incident_date" :label="__('community.form.incident_date')" type="date" :value="old('incident_date')" />
                        <x-form.input name="incident_time" :label="__('community_report.form.incident_time')" type="time" :value="old('incident_time')" />
                        <x-form.textarea name="additional_context" :label="__('community.form.details')" rows="3" maxlength="5000">
                            {{ old('additional_context') }}
                        </x-form.textarea>
                    </div>
                </fieldset>

                <fieldset class="pc-community-form-step" data-community-step="4" hidden>
                    <legend tabindex="-1">{{ __('community.form.photos') }}</legend>
                    <p class="pc-helper">{{ __('community.form.photos_help') }}</p>
                    <x-form.file-upload name="photos" :label="__('community.form.photos')" accept=".jpg,.jpeg,.png,.webp" multiple data-community-photos />
                    <ul class="pc-community-file-list" data-community-file-list aria-live="polite"></ul>
                    @error('photos')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                    @error('photos.*')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                    <x-form.file-upload name="videos" :label="__('report_attachments.videos_label')" accept=".mp4,.mov,video/mp4,video/quicktime" multiple
                        :help="__('report_attachments.video_help')"
                        :data-file-limit-error="__('report_attachments.video_limit')"
                        :data-file-type-error="__('report_attachments.invalid_video')"
                        :data-file-size-error="__('report_attachments.video_too_large')"
                        :data-remove-label="__('report_attachments.remove_file')" data-report-videos />
                    <ul class="pc-community-file-list" data-community-video-list aria-live="polite"></ul>
                    @error('videos')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                    @error('videos.*')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                    <p class="pc-field-error" data-video-client-error role="alert" hidden></p>
                </fieldset>

                <fieldset class="pc-community-form-step" data-community-step="5" hidden>
                    <legend tabindex="-1">{{ __('police.form.steps.review') }}</legend>
                    <dl class="pc-community-review">
                        @foreach ([
                            'category' => __('community.form.category'),
                            'municipality' => __('community.form.municipality'),
                            'title' => __('community.form.title_label'),
                            'description' => __('community.form.description'),
                            'location' => __('community.form.location'),
                            'photos' => __('community.form.photos'),
                            'videos' => __('report_attachments.videos_label'),
                        ] as $key => $label)
                            <div><dt>{{ $label }}</dt><dd data-community-review="{{ $key }}">—</dd></div>
                        @endforeach
                    </dl>
                    <x-form.checkbox name="confirm_accuracy" :label="__('community.form.confirm_accuracy')" required :checked="old('confirm_accuracy')" />
                </fieldset>

                <div class="pc-community-form-actions">
                    <x-button type="button" variant="outline" data-community-previous hidden>{{ __('police.form.previous') }}</x-button>
                    <x-button type="button" variant="community" data-community-next>{{ __('police.form.continue') }}</x-button>
                    <x-button type="submit" variant="community" data-community-submit hidden>{{ __('community.form.submit') }}</x-button>
                </div>
                <div data-upload-errors role="alert" tabindex="-1" hidden></div>
                <p class="pc-upload-progress" data-upload-progress role="status" aria-live="polite" hidden>
                    <span data-upload-progress-label>{{ __('report_attachments.uploading') }}</span>
                    <progress data-upload-progress-meter></progress>
                </p>
            </form>
            <dialog class="pc-duplicate-warning" data-duplicate-warning-dialog aria-labelledby="duplicate-warning-title" aria-describedby="duplicate-warning-description">
                <div class="pc-duplicate-warning__content">
                    <span class="pc-duplicate-warning__badge">{{ __('duplicate_intelligence.possible_duplicate') }}</span>
                    <h2 id="duplicate-warning-title">{{ __('duplicate_intelligence.warning_title') }}</h2>
                    <p id="duplicate-warning-description">{{ __('duplicate_intelligence.warning_description') }}</p>
                    <ul class="pc-duplicate-warning__list" data-duplicate-warning-list></ul>
                    <div class="pc-duplicate-warning__actions">
                        <button class="pc-btn pc-btn--outline" type="button" data-duplicate-continue-editing>{{ __('duplicate_intelligence.cancel_submission') }}</button>
                        <button class="pc-btn pc-btn--primary" type="button" data-duplicate-submit-anyway>{{ __('duplicate_intelligence.submit_anyway') }}</button>
                    </div>
                </div>
            </dialog>
        </div>
    </section>
</x-layouts.app>

