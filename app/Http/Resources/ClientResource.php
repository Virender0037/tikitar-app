<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'category' => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ],
            'locations' => $this->whenLoaded('locations', function() {
                return $this->locations->map(function($location) {
                    return [
                        'id' => $location->id,
                        'branch_name' => $location->branch_name,
                        'address_line1' => $location->address_line1,
                        'address_line2' => $location->address_line2,
                        'city' => $location->city,
                        'state' => $location->state,
                        'country' => $location->country,
                        'contact_person' => $location->contact_person,
                        'contact_email' => $location->contact_email,
                        'contact_phone' => $location->contact_phone,
                        'created_at' => $location->created_at->format('Y-m-d H:i:s'),
                        'updated_at' => $location->updated_at->format('Y-m-d H:i:s')
                    ];
                });
            }),
            'contact_person' => $this->contact_person,
            'contact_email' => $this->contact_email,
            'contact_phone' => $this->contact_phone,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
} 