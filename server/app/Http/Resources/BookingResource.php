<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // $this refers to the Booking model instance
            'uuid' => $this->uuid,
            'status' => $this->status,
            'amount' => $this->amount,

            'slot' => $this->whenLoaded('slot', function() {
                return [
                    'uuid' => $this->slot->uuid,
                    'start_time' => $this->slot->start_time,
                    'end_time' => $this->slot->end_time
                ];
            }),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
