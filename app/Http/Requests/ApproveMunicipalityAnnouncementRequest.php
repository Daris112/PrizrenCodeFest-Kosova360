<?php

namespace App\Http\Requests;

use App\Models\MunicipalityAnnouncement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class ApproveMunicipalityAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $announcement = $this->route('announcement');

        return $announcement instanceof MunicipalityAnnouncement
            && in_array($this->user()?->role, ['municipal_admin', 'super_admin'], true)
            && ($this->user()?->role === 'super_admin'
                || $this->user()?->municipality_id === $announcement->municipality_id);
    }

    public function rules(): array
    {
        return [
            'is_published' => ['required', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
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
