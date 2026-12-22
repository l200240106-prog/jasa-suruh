<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FreelancerProfileResource;
use App\Models\FreelancerProfile;
use Illuminate\Http\Request;

/**
 * Fitur 3 & 4 · Pendaftaran freelancer dan status "Siap Disuruh".
 */
class FreelancerProfileController extends Controller
{
    public function store(Request $request): FreelancerProfileResource
    {
        $user = $request->user();

        abort_if($user->freelancerProfile()->exists(), 422, 'Anda sudah pernah mendaftar sebagai freelancer.');

        $data = $request->validate([
            'bio' => ['required', 'string', 'min:20', 'max:1000'],
            'photo' => ['required', 'image', 'max:2048'],
        ]);

        $profile = $user->freelancerProfile()->create([
            'bio' => $data['bio'],
            'photo' => $request->file('photo')->store('freelancer', 'public'),
            'status' => FreelancerProfile::STATUS_PENDING,
        ]);

        return FreelancerProfileResource::make($profile->refresh());
    }

    public function updateStatus(Request $request): FreelancerProfileResource
    {
        $data = $request->validate([
            'is_available' => ['required', 'boolean'],
            'position_name' => ['nullable', 'string', 'max:255', 'required_if_accepted:is_available'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_if_accepted:is_available'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_if_accepted:is_available'],
        ], [
            'required_if_accepted' => 'Pilih posisi Anda sebelum menyalakan status Siap Disuruh.',
        ]);

        $profile = $request->user()->freelancerProfile;
        $profile->update($data);

        return FreelancerProfileResource::make($profile);
    }
}
