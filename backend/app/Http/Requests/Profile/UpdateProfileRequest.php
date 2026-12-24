<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_type' => ['prohibited'],
            'role' => ['prohibited'],
            'status' => ['prohibited'],
            'onboarding_status' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
            'password' => ['prohibited'],
            'name' => ['sometimes', 'string', 'max:255'],
            'country' => ['sometimes', 'nullable', 'string', 'max:100'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'skills' => ['sometimes', 'nullable', 'array'],
            'skills.*' => ['string', 'max:50'],
            'experience' => ['sometimes', 'nullable', 'string', 'max:100'],
            'avatar' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'professional_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'experience_level' => ['sometimes', 'nullable', 'string', 'max:100'],
            'portfolio_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'profile_photo' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'company_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'company_website' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'company_description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'industry' => ['sometimes', 'nullable', 'string', 'max:255'],
            'company_logo' => ['sometimes', 'nullable', 'string', 'max:2048'],
        ];
    }
}
