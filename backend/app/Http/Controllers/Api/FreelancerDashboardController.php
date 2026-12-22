<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Negotiation;
use App\Models\Order;
use App\Services\OrderWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FreelancerDashboardController extends Controller
{
    public function __construct(
        private readonly OrderWorkflowService $workflow,
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        $profile = $request->user()->freelancerProfile;

        if (! $profile) {
            return response()->json([
                'message' => 'Akun Anda belum terdaftar sebagai freelancer.',
            ], 403);
        }

        $incomingNegotiations = Negotiation::query()
            ->with([
                'order.category:id,name,min_price',
                'order.customer:id,name,email',
                'lastOfferBy:id,name',
            ])
            ->withCount('messages')
            ->where('freelancer_profile_id', $profile->id)
            ->where('status', Negotiation::STATUS_OPEN)
            ->latest('updated_at')
            ->get();

        $activeOrders = Order::query()
            ->with([
                'category:id,name,min_price',
                'customer:id,name,email,phone',
            ])
            ->where('freelancer_profile_id', $profile->id)
            ->whereIn('status', [Order::STATUS_IN_PROGRESS, Order::STATUS_DELIVERING])
            ->latest('started_at')
            ->get();

        $recentCompletedOrders = Order::query()
            ->with([
                'category:id,name,min_price',
                'customer:id,name,email',
                'review:id,order_id,rating,comment',
            ])
            ->where('freelancer_profile_id', $profile->id)
            ->where('status', Order::STATUS_COMPLETED)
            ->latest('completed_at')
            ->limit(10)
            ->get();

        $earningsSummary = Order::query()
            ->where('freelancer_profile_id', $profile->id)
            ->where('status', Order::STATUS_COMPLETED)
            ->selectRaw('COALESCE(SUM(agreed_price), 0) as gross_earnings, COALESCE(SUM(platform_fee), 0) as total_fees, COUNT(*) as completed_jobs')
            ->first();

        $grossEarnings = (int) ($earningsSummary->gross_earnings ?? 0);
        $totalFees = (int) ($earningsSummary->total_fees ?? 0);

        return response()->json([
            'data' => [
                'profile' => $profile,
                'stats' => [
                    'open_negotiations_count' => $incomingNegotiations->count(),
                    'active_jobs_count' => $activeOrders->count(),
                    'completed_jobs_count' => (int) ($earningsSummary->completed_jobs ?? $profile->completed_count),
                    'total_earnings' => $grossEarnings,
                    'net_earnings' => max(0, $grossEarnings - $totalFees),
                    'rating_avg' => (float) $profile->rating_avg,
                    'rating_count' => (int) $profile->rating_count,
                ],
                'incoming_negotiations' => $incomingNegotiations,
                'active_orders' => $activeOrders,
                'recent_completed_orders' => $recentCompletedOrders,
            ],
        ]);
    }

    public function orders(Request $request): JsonResponse
    {
        $profile = $request->user()->freelancerProfile;

        if (! $profile) {
            return response()->json([
                'message' => 'Akun Anda belum terdaftar sebagai freelancer.',
            ], 403);
        }

        $status = $request->query('status');

        $query = Order::query()
            ->with([
                'category:id,name,min_price',
                'customer:id,name,email,phone',
                'review:id,order_id,rating,comment,created_at',
            ])
            ->where('freelancer_profile_id', $profile->id)
            ->latest();

        if (is_string($status) && $status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $orders = $query->paginate((int) $request->integer('per_page', 15));

        return response()->json($orders);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $profile = $request->user()->freelancerProfile;

        if (! $profile || (int) $order->freelancer_profile_id !== (int) $profile->id) {
            return response()->json([
                'message' => 'Anda tidak berwenang memperbarui status pesanan ini.',
            ], 403);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in([Order::STATUS_DELIVERING, Order::STATUS_COMPLETED])],
        ]);

        $updated = $this->workflow->advanceOrderStatus($order, $validated['status']);

        $message = $updated->status === Order::STATUS_DELIVERING
            ? 'Status pesanan diperbarui ke sedang diantar.'
            : 'Pesanan ditandai selesai. Terima kasih!';

        return response()->json([
            'message' => $message,
            'data' => $updated,
        ]);
    }
}
