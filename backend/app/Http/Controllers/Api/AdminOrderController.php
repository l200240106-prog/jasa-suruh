<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminOrderController extends Controller
{
    public function __construct(
        private readonly OrderWorkflowService $workflow,
    ) {}

    public function index(Request $request): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Akses khusus admin.'], 403);
        }

        $status = $request->query('status');
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id');

        $query = Order::query()
            ->with([
                'category:id,name,min_price',
                'customer:id,name,nim,email',
                'freelancerProfile:id,user_id,rating_avg,completed_count',
                'freelancerProfile.user:id,name,nim',
                'review:id,order_id,rating',
            ])
            ->withCount('negotiations')
            ->latest();

        if (is_string($status) && $status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if (is_numeric($categoryId)) {
            $query->where('category_id', (int) $categoryId);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('description', 'like', "%{$search}%")
                    ->orWhere('pickup_name', 'like', "%{$search}%")
                    ->orWhere('dropoff_name', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($customerQuery) use ($search) {
                        $customerQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('nim', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $query->paginate((int) $request->integer('per_page', 20));

        $rawCounts = Order::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [];
        foreach (Order::STATUSES as $statusKey) {
            $counts[$statusKey] = (int) ($rawCounts[$statusKey] ?? 0);
        }
        $counts['all'] = array_sum($counts);

        return response()->json([
            ...$orders->toArray(),
            'summary' => $counts,
        ]);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Akses khusus admin.'], 403);
        }

        $order->load([
            'category:id,name,min_price',
            'customer:id,name,nim,email,prodi,phone',
            'freelancerProfile:id,user_id,bio,photo,rating_avg,rating_count,completed_count',
            'freelancerProfile.user:id,name,nim,email,phone',
            'negotiations.freelancerProfile.user:id,name,nim',
            'negotiations.lastOfferBy:id,name',
            'negotiations.messages.sender:id,name,role',
            'review.customer:id,name,nim',
        ]);

        return response()->json(['data' => $order]);
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Akses khusus admin.'], 403);
        }

        if (! $order->canAdminCancel()) {
            return response()->json([
                'message' => 'Pesanan yang sudah selesai atau dibatalkan tidak dapat dibatalkan ulang.',
            ], 422);
        }

        $cancelled = $this->workflow->cancelOrder($order);

        return response()->json([
            'message' => 'Pesanan berhasil dibatalkan oleh admin.',
            'data' => $cancelled,
        ]);
    }
}
