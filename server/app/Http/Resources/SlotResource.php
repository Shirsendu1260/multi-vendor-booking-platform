<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SlotResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $service = null;
        if($this->relationLoaded('service') && $this->service !== null) {
            $service = [
                'uuid' => $this->service->uuid,
                'title' => $this->service->title
            ];
        }

        return [
            // $this refers to the Slot model instance
            'uuid' => $this->uuid,

            // Only included when the caller loaded the relation (for example vendor slot endpoints).
            'service' => $this->when($service !== null, $service),

            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
