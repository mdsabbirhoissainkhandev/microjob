<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LedgerEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'wallet_id' => $this->wallet_id,
            'type' => $this->type?->value ?? (string) $this->type,
            'amount' => $this->amount,
            'direction' => $this->direction?->value ?? (string) $this->direction,
            'idempotency_key' => $this->idempotency_key,
            'balance_after' => $this->balance_after,
            'description' => $this->description,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
