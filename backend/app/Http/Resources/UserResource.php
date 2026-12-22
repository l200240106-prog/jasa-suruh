<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin User */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'photo_url' => $this->photo ? Storage::disk('public')->url($this->photo) : null,
            'role' => $this->role,
            'is_active' => (bool) $this->is_active,
            'is_admin' => $this->isAdmin(),
            'is_freelancer' => $this->isFreelancer(),
            'freelancer' => FreelancerProfileResource::make($this->whenLoaded('freelancerProfile')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
