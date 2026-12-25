<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProcessWithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin() || $this->user()->isFinance();
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'string', 'in:approve,reject,complete'],
            'txn_reference' => ['required_if:action,complete', 'nullable', 'string', 'max:100'],
            'rejection_reason' => ['required_if:action,reject', 'nullable', 'string', 'max:500'],
        ];
    }
}
