<?php

namespace App\Http\Requests\Assignment;

use App\Enums\AssignmentDayStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class ReviewDayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', new Enum(AssignmentDayStatus::class)],
            'review_feedback' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
