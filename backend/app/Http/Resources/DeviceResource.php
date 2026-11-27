<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'model' => $this->model,
            'os_version' => $this->os_version,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
