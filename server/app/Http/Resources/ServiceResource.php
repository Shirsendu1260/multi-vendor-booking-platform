<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // $this refers to the Service model instance
            'uuid' => $this->uuid,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'location' => $this->location,
            'price_per_slot' => $this->price_per_slot,
            'is_active' => $this->is_active,

            // $this->when(condition, value) includes this field only when true, otherwise leaves it out.
            'available_slots_count' => $this->when($this->available_slots_count !== null, (int) $this->available_slots_count),

            // Only included when the caller loaded the relation.
            // $this->whenLoaded('slots'):
            // If $service->load('slots') (or with('slots')) was already called -> gives the loaded slots collection.
            // If it was not loaded -> returns Laravel’s special MissingValue marker. That marker is removed from the 
            // response, so the 'slots' key simply does not appear.
            // SlotResource::collection(...) wraps each Slot model with SlotResource, so each slot is shaped 
            // with uuid, start_time, end_time, status, etc.
            'slots' => SlotResource::collection($this->whenLoaded('slots')),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
