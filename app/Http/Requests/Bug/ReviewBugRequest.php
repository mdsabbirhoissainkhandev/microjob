<?php

namespace App\Http\Requests\Bug;

use App\Enums\BugStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class ReviewBugRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', new Enum(BugStatus::class)],
            'review_comment' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
