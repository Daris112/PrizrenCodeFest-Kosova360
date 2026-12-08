<?php

namespace App\Http\Requests;

use App\Models\PoliceReport;
use App\Support\PoliceReportCategories;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Throwable;

class StorePoliceReportRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $consent = $this->input('police_translation_consent');

        if (in_array($consent, [true, 1, '1', 'true', 'on', 'yes'], true)) {
            $this->merge(['police_translation_consent' => true]);
        } elseif (in_array($consent, [false, 0, '0', 'false', 'off', 'no'], true)) {
            $this->merge(['police_translation_consent' => false]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'is_anonymous' => $this->user() ? ['nullable', 'boolean'] : ['accepted'],
            'category' => ['required', 'string', Rule::in(PoliceReport::CATEGORIES)],
            'subcategory' => [
                Rule::requiredIf(in_array($this->input('category'), ['traffic_violations', 'theft_property', 'public_disturbance', 'suspicious_activity', 'threats_harassment'], true)),
                'nullable', 'string', Rule::in(array_keys(PoliceReportCategories::for((string) $this->input('category')))),
            ],
            'category_details' => ['nullable', 'array:vehicle_plate,vehicle_make,vehicle_model,vehicle_colour,vehicle_type,vehicle_description,parking_violation_type,parking_location,blocks_sidewalk,blocks_crossing,blocks_driveway,blocks_emergency,observed_behaviours,direction,property_type,property_description,estimated_value,incident_ongoing,immediate_danger,activity_description,safety_concern,extra_details'],
            'category_details.vehicle_plate' => ['nullable', 'string', 'max:24', 'regex:/^[\pL\pN\s-]+$/u'],
            'category_details.vehicle_make' => ['nullable', 'string', 'max:80'],
            'category_details.vehicle_model' => ['nullable', 'string', 'max:80'],
            'category_details.vehicle_colour' => ['nullable', 'string', 'max:50'],
            'category_details.vehicle_type' => ['nullable', 'string', 'max:80'],
            'category_details.vehicle_description' => ['nullable', 'string', 'max:1000'],
            'category_details.parking_violation_type' => ['nullable', 'string', 'max:100'],
            'category_details.parking_location' => ['nullable', 'string', 'max:255'],
            'category_details.blocks_sidewalk' => ['nullable', 'boolean'],
            'category_details.blocks_crossing' => ['nullable', 'boolean'],
            'category_details.blocks_driveway' => ['nullable', 'boolean'],
            'category_details.blocks_emergency' => ['nullable', 'boolean'],
            'category_details.observed_behaviours' => ['nullable', 'array', 'max:10'],
            'category_details.observed_behaviours.*' => ['string', Rule::in(['unsafe_speed', 'dangerous_overtaking', 'ignored_signals', 'unsafe_driving', 'dangerous_lane_changes', 'other'])],
            'category_details.direction' => ['nullable', 'string', 'max:255'],
            'category_details.property_type' => ['nullable', 'string', 'max:120'],
            'category_details.property_description' => ['nullable', 'string', 'max:2000'],
            'category_details.estimated_value' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'category_details.incident_ongoing' => ['nullable', 'boolean'],
            'category_details.immediate_danger' => ['nullable', 'boolean'],
            'category_details.activity_description' => ['nullable', 'string', 'max:3000'],
            'category_details.safety_concern' => ['nullable', 'string', 'max:2000'],
            'category_details.extra_details' => ['nullable', 'string', 'max:3000'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:20', 'max:10000'],
            'source_locale' => ['required', 'string', Rule::in(config('police_translation.supported_locales', []))],
            'incident_date' => ['nullable', 'date'],
            'incident_time' => ['nullable', 'date_format:H:i'],
            'municipality' => ['nullable', 'string', 'max:100'],
            'municipality_id' => ['required', 'integer', Rule::exists('municipalities', 'id')->where('is_active', true)],
            'location_description' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'location_confirmed' => ['required', 'accepted', 'boolean'],
            'additional_context' => ['nullable', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'extensions:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'videos' => ['nullable', 'array', 'max:2'],
            'videos.*' => ['file', 'mimes:mp4,mov', 'extensions:mp4,mov', 'max:51200'],
            'confirm_accuracy' => ['accepted'],
            'police_translation_consent' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'attachments.max' => __('police_upload.too_many_files'),
            'attachments.*.file' => __('police_upload.invalid_file_type'),
            'attachments.*.mimes' => __('police_upload.invalid_file_type'),
            'attachments.*.extensions' => __('police_upload.invalid_file_type'),
            'attachments.*.max' => __('police_upload.file_too_large'),
            'videos.max' => __('report_attachments.video_limit'),
            'videos.*.file' => __('report_attachments.invalid_video'),
            'videos.*.mimes' => __('report_attachments.invalid_video'),
            'videos.*.extensions' => __('report_attachments.invalid_video'),
            'videos.*.max' => __('report_attachments.video_too_large'),
            'municipality_id.required' => __('report_moderation.municipality_required'),
            'municipality_id.exists' => __('report_moderation.municipality_required'),
            'latitude.required' => __('report_moderation.pin_required'),
            'longitude.required' => __('report_moderation.pin_required'),
            'location_confirmed.required' => __('report_moderation.pin_required'),
            'location_confirmed.accepted' => __('report_moderation.pin_required'),
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $attachments = $this->file('attachments', []);
            $attachments = is_array($attachments) ? $attachments : [];
            $hasPhoto = false;
            $allowedMimeTypesByExtension = [
                'pdf' => ['application/pdf'],
                'jpg' => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'png' => ['image/png'],
                'webp' => ['image/webp'],
            ];

            foreach ($attachments as $index => $attachment) {
                if (! $attachment instanceof UploadedFile || ! $attachment->isValid()) {
                    continue;
                }

                $realPath = $attachment->getRealPath();
                $actualMimeType = $realPath === false
                    ? false
                    : (new \finfo(FILEINFO_MIME_TYPE))->file($realPath);
                $extension = strtolower($attachment->getClientOriginalExtension());

                if (! in_array($actualMimeType, $allowedMimeTypesByExtension[$extension] ?? [], true)) {
                    $message = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)
                        ? __('police_upload.invalid_image')
                        : __('police_upload.invalid_file_type');
                    $validator->errors()->add("attachments.{$index}", $message);

                    continue;
                }

                if (! in_array($actualMimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    continue;
                }

                try {
                    $image = @getimagesize($attachment->getRealPath());
                } catch (Throwable) {
                    $image = false;
                }

                $validImageTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

                if ($image === false || ! in_array($image[2] ?? null, $validImageTypes, true)) {
                    $validator->errors()->add("attachments.{$index}", __('police_upload.invalid_image'));

                    continue;
                }

                $hasPhoto = true;
            }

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
                    $validator->errors()->add("videos.{$index}", __('police_upload.invalid_video'));
                }
            }

            $hasAttachmentErrors = collect(array_keys($attachments))
                ->contains(fn (int|string $index): bool => $validator->errors()->has("attachments.{$index}"));

            if (! $hasPhoto && ! $hasAttachmentErrors && ! $validator->errors()->has('attachments')) {
                $validator->errors()->add('attachments', __('police_upload.photo_required'));
            }

            $details = $this->input('category_details', []);
            if (! is_array($details) || $validator->errors()->has('category') || $validator->errors()->has('subcategory') || $validator->errors()->has('category_details')) {
                return;
            }

            $allowedKeys = match ($this->input('category')) {
                'traffic_violations' => match ($this->input('subcategory')) {
                    'illegal_parking' => ['vehicle_plate', 'vehicle_make', 'vehicle_model', 'vehicle_colour', 'vehicle_type', 'vehicle_description', 'parking_violation_type', 'parking_location', 'blocks_sidewalk', 'blocks_crossing', 'blocks_driveway', 'blocks_emergency', 'extra_details'],
                    'reckless_driving', 'dangerous_driving' => ['vehicle_plate', 'vehicle_make', 'vehicle_model', 'vehicle_colour', 'vehicle_type', 'vehicle_description', 'observed_behaviours', 'direction', 'extra_details'],
                    default => ['extra_details'],
                },
                'theft_property' => ['property_type', 'property_description', 'estimated_value', 'incident_ongoing', 'extra_details'],
                'theft', 'vandalism' => ['property_type', 'property_description', 'estimated_value', 'incident_ongoing', 'extra_details'],
                default => ['activity_description', 'safety_concern', 'incident_ongoing', 'immediate_danger', 'extra_details'],
            };

            foreach (array_diff(array_keys($details), $allowedKeys) as $unexpectedKey) {
                $validator->errors()->add('category_details', __('police.form.invalid_details'));
                break;
            }
        }];
    }
}
