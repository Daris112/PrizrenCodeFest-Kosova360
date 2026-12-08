<?php

namespace App\Http\Requests;

use App\Models\CommunityCategory;
use App\Support\CommunityReportCategories;
use App\Support\SupportedLocale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCommunityReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $reportLanguage = SupportedLocale::normalize($this->input('report_language'));
        if ($reportLanguage !== null) {
            $this->merge(['report_language' => $reportLanguage]);
        }
    }

    public function rules(): array
    {
        return [
            'community_category_id' => ['required', 'integer', Rule::exists('community_categories', 'id')->where('is_active', true)],
            'community_subcategory' => ['required', 'string', 'max:80'],
            'category_details' => ['nullable', 'array:affected_road_users,road_blocked,detail_observations,affected_lights_count,area_affected,problem_duration,waste_type,affected_area_size,nearby_public_places,water_problem_type,problem_ongoing,nearby_properties_affected,facility_type,area_accessible,safety_concern,service_type,animal_safety_concern,animal_location_context'],
            'category_details.affected_road_users' => ['nullable', 'string', 'max:160'],
            'category_details.road_blocked' => ['nullable', 'boolean'],
            'category_details.detail_observations' => ['nullable', 'string', 'max:3000'],
            'category_details.affected_lights_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'category_details.area_affected' => ['nullable', 'string', 'max:160'],
            'category_details.problem_duration' => ['nullable', 'string', 'max:160'],
            'category_details.waste_type' => ['nullable', 'string', 'max:160'],
            'category_details.affected_area_size' => ['nullable', 'string', 'max:160'],
            'category_details.nearby_public_places' => ['nullable', 'string', 'max:255'],
            'category_details.water_problem_type' => ['nullable', 'string', 'max:160'],
            'category_details.problem_ongoing' => ['nullable', 'boolean'],
            'category_details.nearby_properties_affected' => ['nullable', 'boolean'],
            'category_details.facility_type' => ['nullable', 'string', 'max:160'],
            'category_details.area_accessible' => ['nullable', 'boolean'],
            'category_details.safety_concern' => ['nullable', 'boolean'],
            'category_details.service_type' => ['nullable', 'string', 'max:160'],
            'category_details.animal_safety_concern' => ['nullable', 'string', 'max:1000'],
            'category_details.animal_location_context' => ['nullable', 'string', 'max:500'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:20', 'max:10000'],
            'report_language' => ['nullable', Rule::in(SupportedLocale::CODES)],
            'incident_date' => ['nullable', 'date', 'before_or_equal:today'],
            'incident_time' => ['nullable', 'date_format:H:i'],
            'municipality_id' => ['required', 'integer', Rule::exists('municipalities', 'id')->where('is_active', true)],
            'locality_text' => ['nullable', 'string', 'max:160'],
            'street_name' => ['nullable', 'string', 'max:160'],
            'municipality_locality_id' => [
                'nullable',
                'integer',
                Rule::exists('municipality_localities', 'id')
                    ->where('municipality_id', $this->input('municipality_id'))
                    ->where('is_active', true),
            ],
            'location_description' => ['nullable', 'string', 'max:255'],
            'additional_context' => ['nullable', 'string', 'max:5000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'location_confirmed' => ['required', 'accepted', 'boolean'],
            'ai_processing_consent' => ['required', 'accepted'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'videos' => ['nullable', 'array', 'max:2'],
            'videos.*' => ['file', 'mimes:mp4,mov', 'extensions:mp4,mov', 'max:51200'],
            'confirm_accuracy' => ['accepted'],
            'submission_key' => ['required', 'uuid'],
            'duplicate_check_token' => ['required', 'string', 'max:10000'],
            'duplicate_warning_acknowledged' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'municipality_id.required' => __('report_moderation.municipality_required'),
            'municipality_id.exists' => __('report_moderation.municipality_required'),
            'latitude.required' => __('report_moderation.pin_required'),
            'longitude.required' => __('report_moderation.pin_required'),
            'location_confirmed.required' => __('report_moderation.pin_required'),
            'location_confirmed.accepted' => __('report_moderation.pin_required'),
            'videos.max' => __('report_attachments.video_limit'),
            'videos.*.mimes' => __('report_attachments.invalid_video'),
            'videos.*.extensions' => __('report_attachments.invalid_video'),
            'videos.*.max' => __('report_attachments.video_too_large'),
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $videos = $this->file('videos', []);
            foreach (is_array($videos) ? $videos : [] as $index => $video) {
                if (! $video instanceof UploadedFile || ! $video->isValid()) {
                    continue;
                }

                $realPath = $video->getRealPath();
                $actualMimeType = $realPath === false
                    ? false
                    : (new \finfo(FILEINFO_MIME_TYPE))->file($realPath);
                $extension = strtolower($video->getClientOriginalExtension());
                $expectedMimeType = ['mp4' => 'video/mp4', 'mov' => 'video/quicktime'][$extension] ?? null;

                if ($expectedMimeType === null || $actualMimeType !== $expectedMimeType) {
                    $validator->errors()->add("videos.{$index}", __('community_report.form.invalid_video'));
                }
            }

            if ($validator->errors()->hasAny(['community_category_id', 'community_subcategory'])) {
                return;
            }

            $category = CommunityCategory::query()->find($this->integer('community_category_id'));
            if (! $category || ! array_key_exists($this->input('community_subcategory'), CommunityReportCategories::subcategories($category->slug))) {
                $validator->errors()->add('community_subcategory', __('community_report.form.invalid_subcategory'));

                return;
            }

            $details = $this->input('category_details', []);
            if (is_array($details) && array_diff(array_keys($details), CommunityReportCategories::detailFields($category->slug))) {
                $validator->errors()->add('category_details', __('community_report.form.invalid_details'));
            }
        }];
    }
}
