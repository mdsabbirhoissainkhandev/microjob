<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WithdrawalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'amount' => $this->amount,
            'payout_method' => $this->payout_method?->value ?? (string) $this->payout_method,
            'account_details' => $this->account_details,
            'status' => $this->status?->value ?? (string) $this->status,
            'txn_reference' => $this->txn_reference,
            'rejection_reason' => $this->rejection_reason,
            'user' => new UserResource($this->whenLoaded('user')),
            'processed_by' => new UserResource($this->whenLoaded('processor')),
            'processed_at' => $this->processed_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
