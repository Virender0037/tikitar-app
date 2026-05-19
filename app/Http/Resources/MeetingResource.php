<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class MeetingResource extends JsonResource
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
            'client' => new ClientResource($this->whenLoaded('client')),
            'user' => new UserResource($this->whenLoaded('user')),
            'contact_person_email' => $this->contact_person_email,
            'contact_person_mobile' => $this->contact_person_mobile,
            'comments' => $this->comments,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'meeting_date' => $this->meeting_date,
            'notes' => $this->notes,
            'visited' => $this->visited,
            'visiting_card' => $this->visiting_card ? [
                'storage_url' => Storage::url($this->visiting_card),
                'download_url' => URL::to('/api/meetings/' . $this->id . '/visiting-card')
            ] : null,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'battery_percentage' => $this->battery_percentage,
            'meeting_type' => $this->meeting_type,
            'with_manager_id'=> $this->with_manager_id,
            'follow_up_needed' => $this->follow_up_needed,
            'follow_up_date' => $this->follow_up_date,
            'follow_up_time' => $this->follow_up_time,
        ];
    }
} 
