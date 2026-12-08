<?php

namespace App\Http\Requests;

use App\Models\CommunityCategory;
use App\Support\CommunityReportCategories;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AssistantDraftHandoffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'citizen';
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'community_category_id' => ['required', 'integer', Rule::exists('community_categories', 'id')->where('is_active', true)],
            'community_subcategory' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:20', 'max:10000'],
            'municipality_id' => ['required', 'integer', Rule::exists('municipalities', 'id')->where('is_active', true)],
            'locality_text' => ['nullable', 'string', 'max:160'],
            'category_details' => ['nullable', 'array'],
            'category_details.*' => ['nullable', 'string', 'max:3000'],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['community_category_id', 'community_subcategory'])) {
                return;
            }

            $category = CommunityCategory::query()->find($this->integer('community_category_id'));
            if (! $category || ! array_key_exists($this->string('community_subcategory')->toString(), CommunityReportCategories::subcategories($category->slug))) {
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
