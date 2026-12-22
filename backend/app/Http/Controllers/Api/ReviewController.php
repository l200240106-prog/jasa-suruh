<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use App\Services\OrderWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(
        private readonly OrderWorkflowService $workflow,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Review::query()
            ->with([
                'order:id,category_id,description,completed_at',
                'order.category:id,name',
                'customer:id,name,email',
                'freelancerProfile:id,user_id,rating_avg,rating_count',
                'freelancerProfile.user:id,name',
            ])
            ->latest();

        if ($request->filled('freelancer_profile_id')) {
            $query->where('freelancer_profile_id', (int) $request->integer('freelancer_profile_id'));
        }

        if ($request->boolean('mine')) {
            $query->where('customer_id', $request->user()->id);
        }

        return response()->json($query->paginate((int) $request->integer('per_page', 15)));
    }

    public function show(Review $review): JsonResponse
    {
        $review->load([
            'order:id,category_id,description,completed_at',
            'order.category:id,name',
            'customer:id,name,email',
            'freelancerProfile:id,user_id,rating_avg,rating_count',
            'freelancerProfile.user:id,name',
        ]);

        return response()->json(['data' => $review]);
    }

    public function store(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();

        if ((int) $order->customer_id !== (int) $user->id) {
            return response()->json(['message' => 'Hanya customer pemilik pesanan yang dapat memberi ulasan.'], 403);
        }

        if ($order->status !== Order::STATUS_COMPLETED) {
            return response()->json(['message' => 'Ulasan hanya dapat diberikan setelah pesanan selesai.'], 422);
        }

        if ($order->freelancer_profile_id === null) {
            return response()->json(['message' => 'Pesanan tidak memiliki freelancer terkait.'], 422);
        }

        if ($order->review()->exists()) {
            return response()->json(['message' => 'Pesanan ini sudah pernah diberi ulasan.'], 422);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $review = Review::query()->create([
            'order_id' => $order->id,
            'freelancer_profile_id' => $order->freelancer_profile_id,
            'customer_id' => $user->id,
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        $this->workflow->recalculateFreelancerRating((int) $order->freelancer_profile_id);

        $review->load([
            'customer:id,name,email',
            'freelancerProfile:id,user_id,rating_avg,rating_count,completed_count',
            'freelancerProfile.user:id,name',
        ]);

        return response()->json([
            'message' => 'Ulasan berhasil disimpan.',
            'data' => $review,
        ], 201);
    }

    public function update(Request $request, Review $review): JsonResponse
    {
        if ((int) $review->customer_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Anda tidak berwenang mengubah ulasan ini.'], 403);
        }

        $validated = $request->validate([
            'rating' => ['sometimes', 'required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $review->update($validated);

        $this->workflow->recalculateFreelancerRating((int) $review->freelancer_profile_id);

        $review->load([
            'customer:id,name,email',
            'freelancerProfile:id,user_id,rating_avg,rating_count,completed_count',
            'freelancerProfile.user:id,name',
        ]);

        return response()->json([
            'message' => 'Ulasan berhasil diperbarui.',
            'data' => $review,
        ]);
    }

    public function destroy(Request $request, Review $review): JsonResponse
    {
        $user = $request->user();

        if ((int) $review->customer_id !== (int) $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Anda tidak berwenang menghapus ulasan ini.'], 403);
        }

        $freelancerProfileId = (int) $review->freelancer_profile_id;
        $review->delete();

        $this->workflow->recalculateFreelancerRating($freelancerProfileId);

        return response()->json([
            'message' => 'Ulasan berhasil dihapus.',
        ]);
    }
}
