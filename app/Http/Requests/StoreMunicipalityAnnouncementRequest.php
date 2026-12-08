<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMunicipalityAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['municipal_staff', 'municipal_admin', 'super_admin'], true)
            && ($this->user()?->role === 'super_admin' || $this->user()?->municipality_id !== null);
    }

    public function rules(): array
    {
        $municipalityId = $this->user()?->municipality_id;
        $municipalityRule = Rule::exists('municipalities', 'id')->where('is_active', true);
        if ($this->user()?->role !== 'super_admin') {
            $municipalityRule->where('id', $municipalityId);
        }

        return [
            'municipality_id' => ['required', 'integer', $municipalityRule],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'min:10', 'max:10000'],
            'category' => ['required', 'string', Rule::in(['service', 'works', 'safety', 'environment', 'other'])],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'is_published' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->filled('expires_at') || $validator->errors()->has('published_at') || $validator->errors()->has('expires_at')) {
                    return;
                }

                $publishedAt = $this->filled('published_at')
                    ? Carbon::parse($this->input('published_at'))
                    : now();

                if (! Carbon::parse($this->input('expires_at'))->greaterThan($publishedAt)) {
                    $validator->errors()->add('expires_at', __('validation.after', [
                        'attribute' => __('community.announcements.expires_at'),
                        'date' => __('community.announcements.publish_at'),
                    ]));
                }
            },
        ];
    }
}
