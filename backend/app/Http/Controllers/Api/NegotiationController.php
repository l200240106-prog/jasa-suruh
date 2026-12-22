<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FreelancerProfile;
use App\Models\Message;
use App\Models\Negotiation;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderWorkflowService;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NegotiationController extends Controller
{
    public function __construct(
        private readonly OrderWorkflowService $workflow,
        private readonly RecommendationService $recommendations,
    ) {}

    public function index(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        $freelancerProfileId = $user->freelancerProfile?->id;

        $isCustomer = (int) $order->customer_id === (int) $user->id;
        $isParticipant = $freelancerProfileId !== null && $order->negotiations()
            ->where('freelancer_profile_id', $freelancerProfileId)
            ->exists();

        if (! $isCustomer && ! $isParticipant && ! $user->isAdmin()) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke negosiasi pesanan ini.'], 403);
        }

        $query = $order->negotiations()
            ->with([
                'freelancerProfile:id,user_id,photo,rating_avg,rating_count,completed_count',
                'freelancerProfile.user:id,name,nim',
                'lastOfferBy:id,name',
            ])
            ->withCount('messages')
            ->latest('updated_at');

        if (! $isCustomer && ! $user->isAdmin() && $freelancerProfileId !== null) {
            $query->where('freelancer_profile_id', $freelancerProfileId);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();

        if ((int) $order->customer_id !== (int) $user->id) {
            return response()->json(['message' => 'Hanya customer pemilik pesanan yang dapat memulai negosiasi.'], 403);
        }

        if (! in_array($order->status, [Order::STATUS_OPEN, Order::STATUS_NEGOTIATING], true)) {
            return response()->json(['message' => 'Pesanan ini tidak dapat dinegosiasikan lagi.'], 422);
        }

        $validated = $request->validate([
            'freelancer_profile_id' => ['required', 'integer', 'exists:freelancer_profiles,id'],
            'body' => ['nullable', 'string', 'max:2000'],
            'offer_amount' => ['nullable', 'integer', 'min:0'],
        ]);

        $freelancer = FreelancerProfile::query()->findOrFail($validated['freelancer_profile_id']);

        if ($freelancer->status !== FreelancerProfile::STATUS_APPROVED) {
            return response()->json(['message' => 'Freelancer ini belum terverifikasi atau sedang ditangguhkan.'], 422);
        }

        if ((int) $freelancer->user_id === (int) $user->id) {
            return response()->json(['message' => 'Anda tidak dapat bernegosiasi dengan akun freelancer sendiri.'], 422);
        }

        $this->workflow->ensureFreelancerHasCapacity($freelancer);

        $existing = Negotiation::query()
            ->where('order_id', $order->id)
            ->where('freelancer_profile_id', $freelancer->id)
            ->first();

        if ($existing) {
            $existing = $this->workflow->expireNegotiationIfTimedOut($existing);

            if ($existing->status === Negotiation::STATUS_FAILED) {
                $existing->update([
                    'status' => Negotiation::STATUS_OPEN,
                    'last_offer' => null,
                    'last_offer_by' => null,
                    'agreed_price' => null,
                    'closed_at' => null,
                ]);
            }

            if ($order->status === Order::STATUS_OPEN && $existing->status === Negotiation::STATUS_OPEN) {
                $order->update(['status' => Order::STATUS_NEGOTIATING]);
            }

            $this->recommendations->markChosen($order, $freelancer->id);

            $existing->load([
                'order.category',
                'order.customer:id,name,nim',
                'freelancerProfile.user:id,name,nim',
                'lastOfferBy:id,name',
                'messages.sender:id,name',
            ]);

            return response()->json([
                'message' => 'Ruang negosiasi dibuka.',
                'data' => $existing,
            ]);
        }

        $order->loadMissing('category');

        if (isset($validated['offer_amount']) && $validated['offer_amount'] !== null) {
            if ((int) $validated['offer_amount'] < $order->category->min_price) {
                return response()->json([
                    'message' => 'Tawaran minimal untuk kategori ini adalah Rp'.number_format($order->category->min_price, 0, ',', '.').'.',
                    'errors' => [
                        'offer_amount' => ['Tawaran berada di bawah harga minimal kategori.'],
                    ],
                ], 422);
            }
        }

        $negotiation = Negotiation::query()->create([
            'order_id' => $order->id,
            'freelancer_profile_id' => $freelancer->id,
            'status' => Negotiation::STATUS_OPEN,
        ]);

        if ($order->status === Order::STATUS_OPEN) {
            $order->update(['status' => Order::STATUS_NEGOTIATING]);
        }

        $this->recommendations->markChosen($order, $freelancer->id);

        if (isset($validated['offer_amount']) && $validated['offer_amount'] !== null) {
            Message::query()->create([
                'negotiation_id' => $negotiation->id,
                'sender_id' => $user->id,
                'type' => Message::TYPE_OFFER,
                'body' => $validated['body'] ?? null,
                'offer_amount' => (int) $validated['offer_amount'],
            ]);

            $negotiation->update([
                'last_offer' => (int) $validated['offer_amount'],
                'last_offer_by' => $user->id,
            ]);
        } elseif (! empty($validated['body'])) {
            Message::query()->create([
                'negotiation_id' => $negotiation->id,
                'sender_id' => $user->id,
                'type' => Message::TYPE_TEXT,
                'body' => $validated['body'],
            ]);
        }

        $negotiation->load([
            'order.category',
            'order.customer:id,name,nim',
            'freelancerProfile.user:id,name,nim',
            'lastOfferBy:id,name',
            'messages.sender:id,name',
        ]);

        return response()->json([
            'message' => 'Negosiasi berhasil dimulai.',
            'data' => $negotiation,
        ], 201);
    }

    public function show(Request $request, Negotiation $negotiation): JsonResponse
    {
        $negotiation->loadMissing(['order.category', 'freelancerProfile']);

        if (! $this->canAccess($request->user(), $negotiation, allowAdmin: true)) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke negosiasi ini.'], 403);
        }

        $negotiation = $this->workflow->expireNegotiationIfTimedOut($negotiation);

        Message::query()
            ->where('negotiation_id', $negotiation->id)
            ->where('sender_id', '!=', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $negotiation->load([
            'order.category:id,name,min_price',
            'order.customer:id,name,nim,phone',
            'freelancerProfile:id,user_id,photo,rating_avg,rating_count,completed_count',
            'freelancerProfile.user:id,name,nim,phone',
            'lastOfferBy:id,name',
            'messages.sender:id,name',
        ]);

        return response()->json([
            'data' => $negotiation,
            'meta' => [
                'nego_timeout_minutes' => $this->workflow->getNegoTimeoutMinutes(),
            ],
        ]);
    }

    public function storeMessage(Request $request, Negotiation $negotiation): JsonResponse
    {
        $negotiation->loadMissing(['order.category', 'freelancerProfile']);

        if (! $this->canAccess($request->user(), $negotiation)) {
            return response()->json(['message' => 'Anda tidak berwenang mengirim pesan pada negosiasi ini.'], 403);
        }

        $negotiation = $this->workflow->expireNegotiationIfTimedOut($negotiation);

        if ($negotiation->status !== Negotiation::STATUS_OPEN) {
            return response()->json(['message' => 'Negosiasi sudah ditutup atau melewati batas waktu.'], 422);
        }

        $validated = $request->validate([
            'type' => ['required', Rule::in([Message::TYPE_TEXT, Message::TYPE_OFFER])],
            'body' => ['nullable', 'string', 'max:2000'],
            'offer_amount' => ['nullable', 'integer', 'min:0'],
        ]);

        if ($validated['type'] === Message::TYPE_TEXT && empty(trim((string) ($validated['body'] ?? '')))) {
            return response()->json([
                'message' => 'Isi pesan tidak boleh kosong.',
                'errors' => ['body' => ['Isi pesan tidak boleh kosong.']],
            ], 422);
        }

        if ($validated['type'] === Message::TYPE_OFFER) {
            if (! isset($validated['offer_amount']) || $validated['offer_amount'] === null) {
                return response()->json([
                    'message' => 'Nominal tawaran wajib diisi.',
                    'errors' => ['offer_amount' => ['Nominal tawaran wajib diisi.']],
                ], 422);
            }

            $minPrice = (int) $negotiation->order->category->min_price;
            if ((int) $validated['offer_amount'] < $minPrice) {
                return response()->json([
                    'message' => 'Tawaran minimal untuk kategori ini adalah Rp'.number_format($minPrice, 0, ',', '.').'.',
                    'errors' => [
                        'offer_amount' => ['Nominal tawaran berada di bawah batas harga minimal kategori.'],
                    ],
                ], 422);
            }
        }

        $message = Message::query()->create([
            'negotiation_id' => $negotiation->id,
            'sender_id' => $request->user()->id,
            'type' => $validated['type'],
            'body' => $validated['body'] ?? null,
            'offer_amount' => $validated['type'] === Message::TYPE_OFFER ? (int) $validated['offer_amount'] : null,
        ]);

        if ($validated['type'] === Message::TYPE_OFFER) {
            $negotiation->update([
                'last_offer' => (int) $validated['offer_amount'],
                'last_offer_by' => $request->user()->id,
            ]);
        } else {
            $negotiation->touch();
        }

        $message->load('sender:id,name');

        return response()->json([
            'message' => 'Pesan terkirim.',
            'data' => $message,
            'negotiation' => $negotiation->fresh(['lastOfferBy:id,name']),
        ], 201);
    }

    public function accept(Request $request, Negotiation $negotiation): JsonResponse
    {
        $negotiation->loadMissing(['order', 'freelancerProfile']);

        if (! $this->canAccess($request->user(), $negotiation)) {
            return response()->json(['message' => 'Anda tidak berwenang menyetujui tawaran ini.'], 403);
        }

        $updated = $this->workflow->acceptOffer($negotiation, $request->user());

        return response()->json([
            'message' => 'Tawaran disepakati! Harga dikunci dan pekerjaan dimulai.',
            'data' => $updated,
        ]);
    }

    public function reject(Request $request, Negotiation $negotiation): JsonResponse
    {
        $negotiation->loadMissing(['order', 'freelancerProfile']);

        if (! $this->canAccess($request->user(), $negotiation)) {
            return response()->json(['message' => 'Anda tidak berwenang menolak tawaran ini.'], 403);
        }

        $negotiation = $this->workflow->expireNegotiationIfTimedOut($negotiation);

        if ($negotiation->status !== Negotiation::STATUS_OPEN) {
            return response()->json(['message' => 'Negosiasi sudah ditutup.'], 422);
        }

        if ($negotiation->last_offer === null) {
            return response()->json(['message' => 'Belum ada tawaran harga untuk ditolak.'], 422);
        }

        if ((int) $negotiation->last_offer_by === (int) $request->user()->id) {
            return response()->json(['message' => 'Tidak dapat menolak tawaran harga sendiri.'], 422);
        }

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:2000'],
        ]);

        $message = Message::query()->create([
            'negotiation_id' => $negotiation->id,
            'sender_id' => $request->user()->id,
            'type' => Message::TYPE_REJECT,
            'body' => $validated['body'] ?? 'Tawaran belum cocok, silakan ajukan harga baru.',
            'offer_amount' => $negotiation->last_offer,
        ]);

        $negotiation->update([
            'last_offer' => null,
            'last_offer_by' => null,
        ]);

        $message->load('sender:id,name');

        return response()->json([
            'message' => 'Tawaran ditolak.',
            'data' => $message,
            'negotiation' => $negotiation->fresh(['lastOfferBy:id,name']),
        ]);
    }

    public function close(Request $request, Negotiation $negotiation): JsonResponse
    {
        $negotiation->loadMissing(['order', 'freelancerProfile']);

        if (! $this->canAccess($request->user(), $negotiation)) {
            return response()->json(['message' => 'Anda tidak berwenang menutup negosiasi ini.'], 403);
        }

        if ($negotiation->status !== Negotiation::STATUS_OPEN) {
            return response()->json(['message' => 'Negosiasi sudah ditutup sebelumnya.'], 422);
        }

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:2000'],
        ]);

        $closed = $this->workflow->closeNegotiation(
            $negotiation,
            $validated['body'] ?? 'Negosiasi ditutup tanpa kesepakatan.',
            $request->user(),
        );

        return response()->json([
            'message' => 'Negosiasi ditutup.',
            'data' => $closed,
        ]);
    }

    private function canAccess(User $user, Negotiation $negotiation, bool $allowAdmin = false): bool
    {
        if ($allowAdmin && $user->isAdmin()) {
            return true;
        }

        $isCustomer = (int) $negotiation->order->customer_id === (int) $user->id;
        $isFreelancer = (int) $negotiation->freelancerProfile->user_id === (int) $user->id;

        return $isCustomer || $isFreelancer;
    }
}
