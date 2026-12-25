<?php

namespace App\Http\Requests\Dispute;

use Illuminate\Foundation\Http\FormRequest;

class StoreDisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'exists:projects,id'],
            'assignment_id' => ['nullable', 'exists:assignments,id'],
            'reason' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'freeze_reward' => ['nullable', 'boolean'],
            'evidence' => ['nullable', 'file', 'max:5120'],
        ];
    }
}
