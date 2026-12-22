<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FreelancerProfile;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicFreelancerController extends Controller
{
    public function __construct(
        private readonly RecommendationService $recommendations,
    ) {}

    public function show(Request $request, FreelancerProfile $freelancerProfile): JsonResponse
    {
        $viewer = $request->user('sanctum');
        $isOwner = $viewer !== null && (int) $viewer->id === (int) $freelancerProfile->user_id;
        $isAdmin = $viewer !== null && $viewer->isAdmin();

        if ($freelancerProfile->status !== FreelancerProfile::STATUS_APPROVED && ! $isOwner && ! $isAdmin) {
            return response()->json(['message' => 'Profil freelancer tidak ditemukan.'], 404);
        }

        $freelancerProfile->load([
            'user:id,name,prodi',
            'skills' => fn ($query) => $query
                ->with('category:id,name,min_price,is_active')
                ->orderBy('id'),
            'portfolios' => fn ($query) => $query
                ->with('category:id,name')
                ->latest('id'),
            'reviews' => fn ($query) => $query
                ->with('customer:id,name,prodi')
                ->latest('id')
                ->limit(20),
        ])->loadCount('activeOrders');

        $maxActiveJobs = $this->recommendations->getMaxActiveJobs();
        $activeJobsCount = (int) $freelancerProfile->active_orders_count;

        return response()->json([
            'data' => [
                'id' => $freelancerProfile->id,
                'user_id' => $freelancerProfile->user_id,
                'bio' => $freelancerProfile->bio,
                'photo' => $freelancerProfile->photo,
                'status' => $freelancerProfile->status,
                'is_available' => (bool) $freelancerProfile->is_available,
                'position_name' => $freelancerProfile->position_name,
                'rating_avg' => (float) $freelancerProfile->rating_avg,
                'rating_count' => (int) $freelancerProfile->rating_count,
                'completed_count' => (int) $freelancerProfile->completed_count,
                'active_jobs_count' => $activeJobsCount,
                'max_active_jobs' => $maxActiveJobs,
                'is_full' => $activeJobsCount >= $maxActiveJobs,
                'user' => $freelancerProfile->user ? [
                    'id' => $freelancerProfile->user->id,
                    'name' => $freelancerProfile->user->name,
                    'prodi' => $freelancerProfile->user->prodi,
                ] : null,
                'skills' => $freelancerProfile->skills->map(fn ($skill) => [
                    'id' => $skill->id,
                    'category_id' => $skill->category_id,
                    'start_price' => $skill->start_price !== null ? (int) $skill->start_price : null,
                    'experience' => $skill->experience,
                    'category' => $skill->category,
                ])->values(),
                'portfolios' => $freelancerProfile->portfolios->map(fn ($portfolio) => [
                    'id' => $portfolio->id,
                    'category_id' => $portfolio->category_id,
                    'title' => $portfolio->title,
                    'description' => $portfolio->description,
                    'image_path' => $portfolio->image_path,
                    'image_url' => $portfolio->image_url,
                    'link_url' => $portfolio->link_url,
                    'created_at' => $portfolio->created_at,
                    'category' => $portfolio->category,
                ])->values(),
                'reviews' => $freelancerProfile->reviews->map(fn ($review) => [
                    'id' => $review->id,
                    'rating' => (int) $review->rating,
                    'comment' => $review->comment,
                    'created_at' => $review->created_at,
                    'customer' => $review->customer ? [
                        'id' => $review->customer->id,
                        'name' => $review->customer->name,
                        'prodi' => $review->customer->prodi,
                    ] : null,
                ])->values(),
            ],
        ]);
    }
}
