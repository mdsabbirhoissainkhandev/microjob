<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string', 'max:5000'],
            'category' => ['sometimes', 'string', 'max:100'],
            'requirements' => ['nullable', 'string', 'max:3000'],
            'reward_per_tester' => ['sometimes', 'integer', 'min:1000'],
            'max_testers' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
