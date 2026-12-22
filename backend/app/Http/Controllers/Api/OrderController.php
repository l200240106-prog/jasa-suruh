<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Services\OrderWorkflowService;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderWorkflowService $workflow,
        private readonly RecommendationService $recommendations,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->workflow->expireTimedOutNegotiations();

        $user = $request->user();
        $status = $request->query('status');
        $search = trim((string) $request->query('search', ''));

        $query = Order::query()
            ->with([
                'category:id,name,min_price',
                'freelancerProfile:id,user_id,photo,rating_avg,rating_count,completed_count',
                'freelancerProfile.user:id,name,email',
                'review:id,order_id,rating,comment,created_at',
            ])
            ->withCount(['negotiations', 'negotiations as open_negotiations_count' => function ($q) {
                $q->where('status', 'open');
            }])
            ->where('customer_id', $user->id)
            ->when($search !== '', fn ($q) => $q->search($search))
            ->latest()
            ->latest('id');

        if (is_string($status) && $status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $orders = $query->paginate((int) $request->integer('per_page', 15));

        return response()->json($orders);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'pickup_name' => ['required', 'string', 'max:255'],
            'pickup_lat' => ['required', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['required', 'numeric', 'between:-180,180'],
            'dropoff_name' => ['required', 'string', 'max:255'],
            'dropoff_lat' => ['required', 'numeric', 'between:-90,90'],
            'dropoff_lng' => ['required', 'numeric', 'between:-180,180'],
            'budget' => ['nullable', 'integer', 'min:0'],
        ]);

        $category = Category::query()->findOrFail($validated['category_id']);

        if (! $category->is_active) {
            throw ValidationException::withMessages([
                'category_id' => ['Kategori jasa yang dipilih sedang tidak aktif.'],
            ]);
        }

        if (array_key_exists('budget', $validated) && $validated['budget'] !== null && (int) $validated['budget'] < $category->min_price) {
            throw ValidationException::withMessages([
                'budget' => ['Anggaran minimal untuk kategori ini adalah Rp'.number_format($category->min_price, 0, ',', '.').'.'],
            ]);
        }

        $distanceKm = $this->workflow->calculateDistanceKm(
            (float) $validated['pickup_lat'],
            (float) $validated['pickup_lng'],
            (float) $validated['dropoff_lat'],
            (float) $validated['dropoff_lng'],
        );

        $order = Order::query()->create([
            'customer_id' => $request->user()->id,
            'category_id' => $category->id,
            'description' => $validated['description'],
            'pickup_name' => $validated['pickup_name'],
            'pickup_lat' => $validated['pickup_lat'],
            'pickup_lng' => $validated['pickup_lng'],
            'dropoff_name' => $validated['dropoff_name'],
            'dropoff_lat' => $validated['dropoff_lat'],
            'dropoff_lng' => $validated['dropoff_lng'],
            'distance_km' => $distanceKm,
            'budget' => $validated['budget'] ?? null,
            'platform_fee' => $this->workflow->getPlatformFee(),
            'status' => Order::STATUS_OPEN,
        ]);

        $this->recommendations->generateForOrder($order);

        $order->load(['category:id,name,min_price', 'customer:id,name,email,phone']);

        return response()->json([
            'message' => 'Pesanan berhasil dibuat.',
            'data' => $order,
        ], 201);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->workflow->expireTimedOutNegotiations();
        $order->refresh();

        $user = $request->user();
        $freelancerProfileId = $user->freelancerProfile?->id;

        $isCustomer = (int) $order->customer_id === (int) $user->id;
        $isAssignedFreelancer = $freelancerProfileId !== null && (int) $order->freelancer_profile_id === (int) $freelancerProfileId;
        $isNegotiatingFreelancer = $freelancerProfileId !== null && $order->negotiations()
            ->where('freelancer_profile_id', $freelancerProfileId)
            ->exists();

        if (! $isCustomer && ! $isAssignedFreelancer && ! $isNegotiatingFreelancer && ! $user->isAdmin()) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke pesanan ini.'], 403);
        }

        $order->load([
            'category:id,name,min_price',
            'customer:id,name,email,phone',
            'freelancerProfile:id,user_id,bio,photo,position_name,rating_avg,rating_count,completed_count',
            'freelancerProfile.user:id,name,email,phone',
            'review:id,order_id,freelancer_profile_id,customer_id,rating,comment,created_at,updated_at',
        ]);

        $negotiationsQuery = $order->negotiations()
            ->with([
                'freelancerProfile:id,user_id,photo,rating_avg,rating_count,completed_count',
                'freelancerProfile.user:id,name,email',
                'lastOfferBy:id,name',
            ])
            ->withCount('messages')
            ->latest('updated_at');

        if (! $isCustomer && ! $user->isAdmin() && $freelancerProfileId !== null) {
            $negotiationsQuery->where('freelancer_profile_id', $freelancerProfileId);
        }

        $order->setRelation('negotiations', $negotiationsQuery->get());

        return response()->json(['data' => $order]);
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        if ((int) $order->customer_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Anda tidak berwenang mengubah pesanan ini.'], 403);
        }

        if (! $order->canEdit()) {
            return response()->json([
                'message' => 'Pesanan hanya dapat diubah selama berstatus open.',
            ], 422);
        }

        $validated = $request->validate([
            'category_id' => ['sometimes', 'integer', Rule::exists('categories', 'id')],
            'description' => ['sometimes', 'string', 'min:5', 'max:2000'],
            'pickup_name' => ['sometimes', 'string', 'max:255'],
            'pickup_lat' => ['sometimes', 'numeric', 'between:-90,90'],
            'pickup_lng' => ['sometimes', 'numeric', 'between:-180,180'],
            'dropoff_name' => ['sometimes', 'string', 'max:255'],
            'dropoff_lat' => ['sometimes', 'numeric', 'between:-90,90'],
            'dropoff_lng' => ['sometimes', 'numeric', 'between:-180,180'],
            'budget' => ['nullable', 'integer', 'min:0'],
        ]);

        $categoryId = (int) ($validated['category_id'] ?? $order->category_id);
        $category = Category::query()->findOrFail($categoryId);

        if (! $category->is_active) {
            throw ValidationException::withMessages([
                'category_id' => ['Kategori jasa yang dipilih sedang tidak aktif.'],
            ]);
        }

        $effectiveBudget = array_key_exists('budget', $validated) ? $validated['budget'] : $order->budget;
        if ($effectiveBudget !== null && (int) $effectiveBudget < $category->min_price) {
            throw ValidationException::withMessages([
                'budget' => ['Anggaran minimal untuk kategori ini adalah Rp'.number_format($category->min_price, 0, ',', '.').'.'],
            ]);
        }

        $pickupLat = (float) ($validated['pickup_lat'] ?? $order->pickup_lat);
        $pickupLng = (float) ($validated['pickup_lng'] ?? $order->pickup_lng);
        $dropoffLat = (float) ($validated['dropoff_lat'] ?? $order->dropoff_lat);
        $dropoffLng = (float) ($validated['dropoff_lng'] ?? $order->dropoff_lng);

        $validated['distance_km'] = $this->workflow->calculateDistanceKm(
            $pickupLat,
            $pickupLng,
            $dropoffLat,
            $dropoffLng,
        );

        $categoryChanged = (int) $order->category_id !== $categoryId;

        $order->update($validated);

        if ($categoryChanged) {
            $this->recommendations->regenerateForOrder($order);
        }

        $order->load(['category:id,name,min_price', 'customer:id,name,email,phone']);

        return response()->json([
            'message' => 'Pesanan berhasil diperbarui.',
            'data' => $order,
        ]);
    }

    public function destroy(Request $request, Order $order): JsonResponse
    {
        if ((int) $order->customer_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Anda tidak berwenang membatalkan pesanan ini.'], 403);
        }

        if (! $order->canCustomerCancel()) {
            return response()->json([
                'message' => 'Pesanan yang sedang dikerjakan atau sudah selesai tidak dapat dibatalkan.',
            ], 422);
        }

        $cancelled = $this->workflow->cancelOrder($order);

        return response()->json([
            'message' => 'Pesanan berhasil dibatalkan.',
            'data' => $cancelled,
        ]);
    }
}
