<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Negotiation;
use App\Models\Order;
use App\Models\OrderRecommendation;
use App\Models\User;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderRecommendationController extends Controller
{
    public function __construct(
        private readonly RecommendationService $recommendations,
    ) {}

    public function index(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if ((int) $order->customer_id !== (int) $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke rekomendasi pesanan ini.'], 403);
        }

        $this->recommendations->ensureGeneratedForOrder($order);

        return $this->buildResponse($order, $user);
    }

    public function refresh(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();

        if ((int) $order->customer_id !== (int) $user->id) {
            return response()->json(['message' => 'Hanya customer pemilik pesanan yang dapat memuat ulang rekomendasi.'], 403);
        }

        if (! in_array($order->status, [Order::STATUS_OPEN, Order::STATUS_NEGOTIATING], true)) {
            return response()->json([
                'message' => 'Rekomendasi hanya dapat dimuat ulang saat pesanan berstatus open atau negotiating.',
            ], 422);
        }

        if ($this->hasActiveChosenRecommendation($order)) {
            return response()->json([
                'message' => 'Rekomendasi sudah dipilih untuk negosiasi aktif sehingga tidak dapat dimuat ulang.',
            ], 422);
        }

        $skippedIds = $order->recommendations()
            ->where('status', OrderRecommendation::STATUS_SKIPPED)
            ->pluck('freelancer_profile_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $this->recommendations->regenerateForOrder($order, $skippedIds);

        return $this->buildResponse($order, $user, 'Daftar rekomendasi berhasil diperbarui.');
    }

    public function skip(Request $request, Order $order, OrderRecommendation $recommendation): JsonResponse
    {
        if ((int) $order->customer_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Hanya customer pemilik pesanan yang dapat melewati rekomendasi.'], 403);
        }

        if ((int) $recommendation->order_id !== (int) $order->id) {
            return response()->json(['message' => 'Rekomendasi tidak ditemukan pada pesanan ini.'], 404);
        }

        if (! in_array($order->status, [Order::STATUS_OPEN, Order::STATUS_NEGOTIATING], true)) {
            return response()->json([
                'message' => 'Rekomendasi hanya dapat dilewati saat pesanan berstatus open atau negotiating.',
            ], 422);
        }

        if ($recommendation->status === OrderRecommendation::STATUS_CHOSEN) {
            return response()->json([
                'message' => 'Rekomendasi yang sudah dipilih tidak dapat dilewati.',
            ], 422);
        }

        $recommendation->update(['status' => OrderRecommendation::STATUS_SKIPPED]);

        return response()->json([
            'message' => 'Rekomendasi ditandai dilewati.',
            'data' => $recommendation->fresh(),
        ]);
    }

    private function hasActiveChosenRecommendation(Order $order): bool
    {
        $chosenProfileIds = $order->recommendations()
            ->where('status', OrderRecommendation::STATUS_CHOSEN)
            ->pluck('freelancer_profile_id');

        if ($chosenProfileIds->isEmpty()) {
            return false;
        }

        return $order->negotiations()
            ->whereIn('freelancer_profile_id', $chosenProfileIds)
            ->whereIn('status', [Negotiation::STATUS_OPEN, Negotiation::STATUS_AGREED])
            ->exists();
    }

    private function buildResponse(Order $order, User $viewer, ?string $message = null): JsonResponse
    {
        $order->loadMissing('category:id,name,min_price');

        $recs = $order->recommendations()
            ->with([
                'freelancerProfile' => fn ($query) => $query
                    ->select([
                        'id',
                        'user_id',
                        'bio',
                        'photo',
                        'status',
                        'is_available',
                        'position_name',
                        'rating_avg',
                        'rating_count',
                        'completed_count',
                    ])
                    ->with([
                        'user:id,name,prodi',
                        'skills' => fn ($sq) => $sq
                            ->where('category_id', $order->category_id)
                            ->select(['id', 'freelancer_profile_id', 'category_id', 'start_price', 'experience']),
                    ])
                    ->withCount('activeOrders as active_jobs_count'),
            ])
            ->orderBy('rank')
            ->get();

        $negotiationByFreelancer = $order->negotiations()
            ->whereIn('status', [Negotiation::STATUS_OPEN, Negotiation::STATUS_AGREED])
            ->pluck('id', 'freelancer_profile_id');

        $excludeIds = $recs->pluck('freelancer_profile_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $others = $this->recommendations->otherEligibleFreelancers($order, $excludeIds);
        $maxActiveJobs = $this->recommendations->getMaxActiveJobs();
        $isOwner = (int) $order->customer_id === (int) $viewer->id;
        $isEditableStatus = in_array($order->status, [Order::STATUS_OPEN, Order::STATUS_NEGOTIATING], true);
        $canInteract = $isOwner && $isEditableStatus;
        $canRefresh = $canInteract && ! $this->hasActiveChosenRecommendation($order);

        $payload = [
            'data' => [
                'order' => [
                    'id' => $order->id,
                    'category_id' => $order->category_id,
                    'category' => $order->category,
                    'description' => $order->description,
                    'pickup_name' => $order->pickup_name,
                    'dropoff_name' => $order->dropoff_name,
                    'distance_km' => (float) $order->distance_km,
                    'budget' => $order->budget,
                    'status' => $order->status,
                ],
                'can_interact' => $canInteract,
                'can_refresh' => $canRefresh,
                'max_active_jobs' => $maxActiveJobs,
                'recommendations' => $recs->map(function (OrderRecommendation $rec) use ($negotiationByFreelancer, $maxActiveJobs): array {
                    $profile = $rec->freelancerProfile;
                    $skill = $profile?->skills?->first();
                    $activeJobsCount = (int) ($profile?->active_jobs_count ?? 0);

                    return [
                        'id' => $rec->id,
                        'order_id' => $rec->order_id,
                        'freelancer_profile_id' => $rec->freelancer_profile_id,
                        'priority_tier' => (int) $rec->priority_tier,
                        'rank' => (int) $rec->rank,
                        'load_count' => (int) $rec->load_count,
                        'status' => $rec->status,
                        'negotiation_id' => $negotiationByFreelancer->get($rec->freelancer_profile_id),
                        'skill' => $skill ? [
                            'start_price' => $skill->start_price !== null ? (int) $skill->start_price : null,
                            'experience' => $skill->experience,
                        ] : null,
                        'freelancer_profile' => $profile ? [
                            'id' => $profile->id,
                            'user_id' => $profile->user_id,
                            'bio' => $profile->bio,
                            'photo' => $profile->photo,
                            'is_available' => (bool) $profile->is_available,
                            'position_name' => $profile->position_name,
                            'rating_avg' => (float) $profile->rating_avg,
                            'rating_count' => (int) $profile->rating_count,
                            'completed_count' => (int) $profile->completed_count,
                            'active_jobs_count' => $activeJobsCount,
                            'is_full' => $activeJobsCount >= $maxActiveJobs,
                            'user' => $profile->user ? [
                                'id' => $profile->user->id,
                                'name' => $profile->user->name,
                                'prodi' => $profile->user->prodi,
                            ] : null,
                        ] : null,
                    ];
                })->values(),
                'other_freelancers' => $others->map(function ($profile) use ($negotiationByFreelancer): array {
                    $skill = $profile->skills->first();

                    return [
                        'id' => $profile->id,
                        'freelancer_profile_id' => $profile->id,
                        'bio' => $profile->bio,
                        'photo' => $profile->photo,
                        'is_available' => (bool) $profile->is_available,
                        'position_name' => $profile->position_name,
                        'rating_avg' => (float) $profile->rating_avg,
                        'rating_count' => (int) $profile->rating_count,
                        'completed_count' => (int) $profile->completed_count,
                        'active_jobs_count' => (int) $profile->active_jobs_count,
                        'load_count' => (int) $profile->load_count,
                        'priority_tier' => (int) $profile->priority_tier,
                        'is_full' => (bool) $profile->is_full,
                        'negotiation_id' => $negotiationByFreelancer->get($profile->id),
                        'skill' => $skill ? [
                            'start_price' => $skill->start_price !== null ? (int) $skill->start_price : null,
                            'experience' => $skill->experience,
                        ] : null,
                        'user' => $profile->user ? [
                            'id' => $profile->user->id,
                            'name' => $profile->user->name,
                            'prodi' => $profile->user->prodi,
                        ] : null,
                    ];
                })->values(),
            ],
        ];

        if ($message !== null) {
            $payload['message'] = $message;
        }

        return response()->json($payload);
    }
}
