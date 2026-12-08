@php
    $steps = [
        __('police.form.steps.category'),
        __('police.form.steps.details'),
        __('police.form.steps.attachments'),
        __('police.form.steps.review'),
    ];
@endphp

<x-layouts.app :title="__('police.form.title')" current="police.index">
    <section class="pc-section">
        <div class="pc-container pc-police-form-page">
            <x-breadcrumbs :items="[
                ['label' => __('navigation.home'), 'href' => route('home')],
                ['label' => __('police.title'), 'href' => route('police.index')],
                ['label' => __('police.form.title')],
            ]" />
            <div class="pc-police-form-heading">
                <img src="{{ asset('images/police-connect-official-logo-transparent.png') }}" alt="" width="56" height="56" class="pc-police-report-logo" decoding="async" />
                <p class="pc-eyebrow">{{ __('police.form.eyebrow') }}</p>
                <h1 class="pc-page-title">{{ __('police.form.title') }}</h1>
                <p class="pc-description">{{ __('police.form.intro') }}</p>
            </div>

            <x-alert type="danger" :title="__('police.emergency.title')" class="mb-6">
                {{ __('police.emergency.message') }}
            </x-alert>

            <form method="POST" action="{{ route('police.reports.store') }}" enctype="multipart/form-data"
                  class="pc-police-form pc-card" data-police-wizard data-initial-step="{{ $initialStep }}"
                  data-upload-failed="{{ __('report_attachments.upload_failed') }}" novalidate>
                @csrf
                <x-form.progress :steps="$steps" :current-step="$initialStep" />
                <p class="pc-police-form-required-note">{{ __('police.form.required_note') }}</p>

                <fieldset class="pc-police-form-step" data-wizard-step="1">
                    <legend tabindex="-1">{{ __('police.form.steps.category') }}</legend>
                    <p class="pc-helper">{{ __('police.form.category_help') }}</p>
                    <x-form.select name="category" :label="__('police.form.category')" required data-category-select>
                        <option value="">{{ __('police.form.choose_category') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(old('category', $selectedCategory) === $category)>
                                {{ __('police.categories.'.$category) }}
                            </option>
                        @endforeach
                    </x-form.select>
                    <x-form.select name="subcategory" :label="__('police.form.subcategory')" required data-subcategory-select>
                        <option value="">{{ __('police.form.choose_subcategory') }}</option>
                        @foreach ($subcategories as $categoryKey => $items)
                            @foreach ($items as $subcategoryKey => $translationKey)
                                <option value="{{ $subcategoryKey }}" data-category="{{ $categoryKey }}" @selected(old('subcategory') === $subcategoryKey)>
                                    {{ __('police.subcategories.'.$translationKey) }}
                                </option>
                            @endforeach
                        @endforeach
                    </x-form.select>
                </fieldset>

                <fieldset class="pc-police-form-step" data-wizard-step="2" hidden>
                    <legend tabindex="-1">{{ __('police.form.steps.details') }}</legend>
                    <div class="pc-police-form-fields">
                        <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-950" data-traffic-warning hidden>{{ __('police.form.traffic_safety') }}</div>
                        <section class="grid grid-cols-1 sm:grid-cols-2 gap-4" data-detail-group="vehicle" hidden aria-label="{{ __('police.details.vehicle_section') }}">
                            @foreach (['vehicle_plate', 'vehicle_make', 'vehicle_model', 'vehicle_colour', 'vehicle_type'] as $field)
                                <label class="block text-sm font-medium text-slate-700">{{ __('police.details.'.$field) }} <span class="text-slate-500">({{ __('police.details.optional') }})</span><input class="pc-input mt-1" name="category_details[{{ $field }}]" value="{{ old('category_details.'.$field) }}" maxlength="100" /></label>
                            @endforeach
                            <label class="block text-sm font-medium text-slate-700 sm:col-span-2">{{ __('police.details.vehicle_description') }}<textarea class="pc-textarea mt-1" name="category_details[vehicle_description]" rows="2" maxlength="1000">{{ old('category_details.vehicle_description') }}</textarea></label>
                        </section>
                        <section class="grid grid-cols-1 sm:grid-cols-2 gap-4" data-detail-group="parking" hidden>
                            <label class="block text-sm font-medium text-slate-700">{{ __('police.details.parking_violation_type') }}<input class="pc-input mt-1" name="category_details[parking_violation_type]" value="{{ old('category_details.parking_violation_type') }}" maxlength="100" /></label>
                            <label class="block text-sm font-medium text-slate-700">{{ __('police.details.parking_location') }}<input class="pc-input mt-1" name="category_details[parking_location]" value="{{ old('category_details.parking_location') }}" maxlength="255" /></label>
                            @foreach (['blocks_sidewalk', 'blocks_crossing', 'blocks_driveway', 'blocks_emergency'] as $field)
                                <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="category_details[{{ $field }}]" value="1" @checked(old('category_details.'.$field))>{{ __('police.details.'.$field) }}</label>
                            @endforeach
                        </section>
                        <section data-detail-group="driving" hidden>
                            <fieldset><legend class="text-sm font-semibold">{{ __('police.details.observed_behaviours') }}</legend>
                                @foreach (['unsafe_speed', 'dangerous_overtaking', 'ignored_signals', 'unsafe_driving', 'dangerous_lane_changes', 'other'] as $behaviour)
                                    <label class="mr-4 inline-flex items-center gap-2 text-sm"><input type="checkbox" name="category_details[observed_behaviours][]" value="{{ $behaviour }}" @checked(in_array($behaviour, old('category_details.observed_behaviours', []), true))>{{ __('police.details.behaviours.'.$behaviour) }}</label>
                                @endforeach
                            </fieldset>
                            <label class="mt-3 block text-sm font-medium text-slate-700">{{ __('police.details.direction') }}<input class="pc-input mt-1" name="category_details[direction]" value="{{ old('category_details.direction') }}" maxlength="255" /></label>
                        </section>
                        <section class="grid grid-cols-1 sm:grid-cols-2 gap-4" data-detail-group="property" hidden>
                            <label class="block text-sm font-medium text-slate-700">{{ __('police.details.property_type') }}<input class="pc-input mt-1" name="category_details[property_type]" value="{{ old('category_details.property_type') }}" maxlength="120" /></label>
                            <label class="block text-sm font-medium text-slate-700">{{ __('police.details.estimated_value') }}<input class="pc-input mt-1" type="number" min="0" step="0.01" name="category_details[estimated_value]" value="{{ old('category_details.estimated_value') }}" /></label>
                            <label class="block text-sm font-medium text-slate-700 sm:col-span-2">{{ __('police.details.property_description') }}<textarea class="pc-textarea mt-1" name="category_details[property_description]" rows="3" maxlength="2000">{{ old('category_details.property_description') }}</textarea></label>
                            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="category_details[incident_ongoing]" value="1" @checked(old('category_details.incident_ongoing'))>{{ __('police.details.incident_ongoing') }}</label>
                        </section>
                        <section class="space-y-3" data-detail-group="general" hidden>
                            <label class="block text-sm font-medium text-slate-700">{{ __('police.details.activity_description') }}<textarea class="pc-textarea mt-1" name="category_details[activity_description]" rows="3" maxlength="3000">{{ old('category_details.activity_description') }}</textarea></label>
                            <label class="block text-sm font-medium text-slate-700">{{ __('police.details.safety_concern') }}<textarea class="pc-textarea mt-1" name="category_details[safety_concern]" rows="2" maxlength="2000">{{ old('category_details.safety_concern') }}</textarea></label>
                            <label class="mr-4 inline-flex items-center gap-2 text-sm"><input type="checkbox" name="category_details[incident_ongoing]" value="1" @checked(old('category_details.incident_ongoing'))>{{ __('police.details.incident_ongoing') }}</label>
                            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="category_details[immediate_danger]" value="1" @checked(old('category_details.immediate_danger'))>{{ __('police.details.immediate_danger') }}</label>
                        </section>
                        <label class="block text-sm font-medium text-slate-700" data-detail-extra hidden>{{ __('police.details.extra_details') }}<textarea class="pc-textarea mt-1" name="category_details[extra_details]" rows="2" maxlength="3000">{{ old('category_details.extra_details') }}</textarea></label>
                        <x-form.input name="title" :label="__('police.form.report_title')" required maxlength="120" :value="old('title')" />
                        <x-form.select name="source_locale" :label="__('police.form.source_language')" required>
                            <option value="">{{ __('police.form.choose_source_language') }}</option>
                            @foreach (['sq', 'sr', 'en', 'bs', 'tr'] as $locale)
                                <option value="{{ $locale }}" @selected(old('source_locale') === $locale)>
                                    {{ __('police.form.source_languages.'.$locale) }}
                                </option>
                            @endforeach
                        </x-form.select>
                        <p class="pc-helper">{{ __('police.form.source_language_help') }}</p>
                        <x-form.textarea name="description" :label="__('police.form.description')" required rows="6" minlength="20" maxlength="10000">
                            {{ old('description') }}
                        </x-form.textarea>
                        <p class="pc-helper">{{ __('police.form.description_help') }}</p>
                        <div class="pc-police-form-row">
                            <x-form.input name="incident_date" :label="__('police.form.incident_date')" type="date" :value="old('incident_date')" />
                            <x-form.input name="incident_time" :label="__('police.form.incident_time')" type="time" :value="old('incident_time')" />
                        </div>
                        <x-form.select name="municipality_id" :label="__('police.form.municipality')" :help="__('police.form.municipality_help')" required>
                            <option value="">{{ __('police.form.choose_municipality') }}</option>
                            @foreach ($municipalities as $municipality)
                                @php($mapCenter = config('municipality-map-centers.'.$municipality->code))
                                <option value="{{ $municipality->id }}" data-center-lat="{{ $mapCenter[0] ?? '' }}" data-center-lng="{{ $mapCenter[1] ?? '' }}" @selected(old('municipality_id') == $municipality->id)>{{ $municipality->nameFor(app()->getLocale()) }}</option>
                            @endforeach
                        </x-form.select>
                        <x-form.input name="location_description" :label="__('police.form.location')" maxlength="255" :value="old('location_description')" :help="__('police.form.location_help')" />
                        <div class="pc-community-map-field">
                            <h2>{{ __('community.form.map') }}</h2>
                            <p class="pc-helper">{{ __('community.form.map_help') }}</p>
                            <div id="police-report-map" class="pc-community-map" role="application" aria-label="{{ __('community.form.map') }}" data-selected-label="{{ __('community.form.map_selected') }}" data-latitude="{{ old('latitude') }}" data-longitude="{{ old('longitude') }}"></div>
                            <p class="pc-community-map-selection" data-police-map-selection aria-live="polite"></p>
                            <div class="pc-community-coordinate-fields">
                            <x-form.input name="latitude" :label="__('community.form.map_selected').' · latitude'" type="number" step="0.0000001" min="-90" max="90" :value="old('latitude')" required data-police-latitude />
                            <x-form.input name="longitude" :label="__('community.form.map_selected').' · longitude'" type="number" step="0.0000001" min="-180" max="180" :value="old('longitude')" required data-police-longitude />
                            </div>
                        <input type="hidden" name="location_confirmed" value="{{ old('location_confirmed') }}" data-police-location-confirmed>
                            @error('latitude')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                            @error('longitude')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <x-form.textarea name="additional_context" :label="__('police.form.additional_context')" rows="3" maxlength="5000">
                            {{ old('additional_context') }}
                        </x-form.textarea>
                    </div>
                </fieldset>

                <fieldset class="pc-police-form-step" data-wizard-step="3" hidden>
                    <legend tabindex="-1">{{ __('police.form.steps.attachments') }}</legend>
                    <p class="pc-helper">{{ __('police.form.attachment_help') }}</p>
                    <p class="pc-required-evidence">{{ __('police_upload.photo_required_help') }}</p>
                    <x-form.file-upload name="attachments" :label="__('police_upload.required_label')" accept=".pdf,.jpg,.jpeg,.png,.webp" multiple aria-required="true" data-required-photo-input
                        :data-photo-required="__('police_upload.photo_required')"
                        :data-file-type-error="__('police_upload.invalid_file_type')"
                        :data-file-size-error="__('police_upload.file_too_large')"
                        :data-file-limit-error="__('police_upload.too_many_files')"
                        :data-remove-label="__('police_upload.remove_file')"
                        :data-preview-label="__('police_upload.photo_preview')" />
                    <ul class="pc-police-file-list" data-file-list aria-live="polite"></ul>
                    <p class="pc-field-error" data-attachment-client-error role="alert" hidden></p>
                    @error('attachments.*')
                        <p class="pc-field-error" role="alert">{{ $message }}</p>
                    @enderror
                    <x-form.file-upload name="videos" :label="__('report_attachments.videos_label')" accept=".mp4,.mov,video/mp4,video/quicktime" multiple
                        :help="__('report_attachments.video_help')"
                        :data-file-limit-error="__('report_attachments.video_limit')"
                        :data-file-type-error="__('report_attachments.invalid_video')"
                        :data-file-size-error="__('report_attachments.video_too_large')"
                        :data-remove-label="__('report_attachments.remove_file')" data-report-videos />
                    <ul class="pc-police-file-list" data-video-file-list aria-live="polite"></ul>
                    @error('videos')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                    @error('videos.*')<p class="pc-field-error" role="alert">{{ $message }}</p>@enderror
                    <p class="pc-field-error" data-video-client-error role="alert" hidden></p>
                </fieldset>

                <fieldset class="pc-police-form-step" data-wizard-step="4" hidden>
                    <legend tabindex="-1">{{ __('police.form.steps.review') }}</legend>
                    <p class="pc-helper">{{ __('police.form.review_help') }}</p>
                    <dl class="pc-police-review">
                        <div><dt>{{ __('police.form.category') }}</dt><dd data-review="category">{{ __('police.form.review_empty') }}</dd></div>
                        <div><dt>{{ __('police.form.report_title') }}</dt><dd data-review="title">{{ __('police.form.review_empty') }}</dd></div>
                        <div><dt>{{ __('police.form.source_language') }}</dt><dd data-review="source_locale">{{ __('police.form.review_empty') }}</dd></div>
                        <div><dt>{{ __('police.form.description') }}</dt><dd data-review="description">{{ __('police.form.review_empty') }}</dd></div>
                        <div><dt>{{ __('police.form.incident_date') }}</dt><dd data-review="incident_date">{{ __('police.form.review_empty') }}</dd></div>
                        <div><dt>{{ __('police.form.location') }}</dt><dd data-review="location_description">{{ __('police.form.review_empty') }}</dd></div>
                        <div><dt>{{ __('police.form.attachments') }}</dt><dd data-review="attachments" data-empty="{{ __('police.form.no_files') }}">{{ __('police.form.no_files') }}</dd></div>
                        <div><dt>{{ __('report_attachments.videos_label') }}</dt><dd data-review="videos" data-empty="{{ __('police.form.no_files') }}">{{ __('police.form.no_files') }}</dd></div>
                    </dl>
                    <div class="pc-police-confirmations">
                        <label class="pc-checkbox-row">
                            <input type="checkbox" name="confirm_accuracy" value="1" required @checked(old('confirm_accuracy'))>
                            <span>{{ __('police.form.confirm_accuracy') }} <span class="pc-required" aria-hidden="true">*</span></span>
                        </label>
                        <label class="pc-checkbox-row">
                            <input type="checkbox" name="is_anonymous" value="1" @checked(old('is_anonymous'))>
                            <span><strong>{{ __('police.form.anonymous_label') }}</strong><br>{{ __('police.form.anonymous_help') }}</span>
                        </label>
                        @guest
                            <p class="pc-helper">{{ __('police.form.guest_anonymous_notice') }}</p>
                        @endguest
                    </div>
                </fieldset>

                @if ($errors->any())
                    <x-alert type="danger" :title="__('police.form.validation_title')" class="mt-6">
                        {{ __('police.form.validation_message') }}
                        <ul class="pc-police-error-list">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                    <label class="flex items-start gap-3">
                        <input type="checkbox" name="police_translation_consent" value="1" @checked(old('police_translation_consent')) class="mt-1">
                        <span>
                            <strong>{{ __('police.form.translation_consent_title') }}</strong><br>
                            {{ __('police.form.translation_consent_notice') }}
                        </span>
                    </label>
                </div>
                <div data-upload-errors role="alert" tabindex="-1" hidden></div>
                <p class="pc-upload-progress" data-upload-progress role="status" aria-live="polite" hidden>
                    <span data-upload-progress-label>{{ __('report_attachments.uploading') }}</span>
                    <progress data-upload-progress-meter></progress>
                </p>

                <div class="pc-police-wizard-actions">
                    <x-button :href="route('police.index')" variant="ghost" data-wizard-cancel>{{ __('police.form.cancel') }}</x-button>
                    <div>
                        <x-button type="button" variant="outline" data-wizard-previous>{{ __('police.form.previous') }}</x-button>
                        <x-button type="button" variant="primary" data-wizard-next>{{ __('police.form.continue') }}</x-button>
                        <x-button type="submit" variant="primary" data-wizard-submit hidden>{{ __('police.form.submit') }}</x-button>
                    </div>
                </div>
                <p class="pc-caption mt-4">{{ __('police.form.no_outcome_promise') }}</p>
            </form>
        </div>
    </section>
</x-layouts.app>
