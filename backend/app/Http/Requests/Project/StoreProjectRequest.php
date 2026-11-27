<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'string', 'max:100'],
            'requirements' => ['nullable', 'string', 'max:3000'],
            'reward_per_tester' => ['required', 'integer', 'min:1000'], // min 10.00 BDT in poisha
            'max_testers' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }
}
