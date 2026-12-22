<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\FreelancerProfile;
use App\Models\Place;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/** Ringkasan angka untuk beranda admin. */
class StatsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'users' => User::query()->count(),
            'blocked' => User::query()->where('is_active', false)->count(),
            'freelancers' => FreelancerProfile::query()->where('status', 'approved')->count(),
            'pending' => FreelancerProfile::query()->where('status', 'pending')->count(),
            'available' => FreelancerProfile::query()->where('status', 'approved')->where('is_available', true)->count(),
            'places' => Place::query()->public()->count(),
        ]);
    }
}
