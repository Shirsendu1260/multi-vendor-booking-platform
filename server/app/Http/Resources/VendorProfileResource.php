<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VendorProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // $this refers to VendorProfile model instance
            
            'uuid' => $this->uuid,
            'business_name' => $this->business_name,
            'reviewed_by' => $this->reviewed_by,
            'reviewed_at' => $this->reviewed_at,
            'review_reason' => $this->review_reason,
            'approval_status' => $this->approval_status,

            // Expose whether the document exists, but never expose the private Cloudinary URL.
            'has_government_id_document' => $this->governmentIdDocument !== null,

            // Only included when the caller loaded the relation (for admin endpoints).
            'vendor' => new UserResource($this->whenLoaded('vendor')),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
