<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'publish_at' => ['required', 'string', 'date_format:Y-m-d\TH:i'],
            'slug' => ['nullable', 'string', 'max:191'],
            'featured_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'cover_image' => ['nullable', 'string', 'max:2048', 'regex:/^(https?:\/\/|\/(?!\/)).+$/i'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', 'exists:categories,id'],
            'primary_category' => ['nullable', 'integer', 'exists:categories,id'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['integer', 'exists:tags,id'],
            'series_id' => ['nullable', 'integer', 'exists:series,id'],
            'series_position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'comments_enabled' => ['nullable', 'boolean'],
            'visibility' => ['nullable', 'in:public,unlisted,password,private'],
            'access_password' => ['nullable', 'string', 'min:6', 'max:72'],
            'clear_password' => ['nullable', 'boolean'],
            'base_revision' => ['required', 'integer', 'min:1'],
            'title' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:200'],
            'body_markdown' => ['nullable', 'string', 'max:200000'],
        ];
    }
}