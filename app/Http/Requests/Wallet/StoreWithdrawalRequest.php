<?php

namespace App\Http\Requests\Wallet;

use App\Enums\WithdrawalMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreWithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:50000'], // min 500.00 BDT in poisha
            'payout_method' => ['required', new Enum(WithdrawalMethod::class)],
            'account_details' => ['required', 'array'],
            'account_details.account_number' => ['required', 'string', 'max:50'],
            'account_details.account_name' => ['nullable', 'string', 'max:100'],
            'account_details.bank_name' => ['nullable', 'string', 'max:100'],
            'account_details.branch_name' => ['nullable', 'string', 'max:100'],
        ];
    }
}
