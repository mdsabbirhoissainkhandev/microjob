<?php

namespace App\Http\Requests\Device;

use Illuminate\Foundation\Http\FormRequest;

class StoreDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'max:50'], // android, ios, desktop, tablet
            'model' => ['required', 'string', 'max:100'],
            'os_version' => ['required', 'string', 'max:50'],
        ];
    }
}
