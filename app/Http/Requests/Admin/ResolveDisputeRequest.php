<?php

namespace App\Http\Requests\Admin;

use App\Enums\DisputeResolution;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class ResolveDisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'resolution' => ['required', new Enum(DisputeResolution::class)],
            'resolution_notes' => ['required', 'string', 'max:2000'],
        ];
    }
}
