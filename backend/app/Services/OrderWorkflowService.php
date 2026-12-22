<?php

namespace App\Services;

use App\Models\FreelancerProfile;
use App\Models\Message;
use App\Models\Negotiation;
use App\Models\Order;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWorkflowService
{
    public const DEFAULT_PLATFORM_FEE = 2000;

    public const DEFAULT_NEGO_TIMEOUT_MINUTES = 60;

    public const DEFAULT_MAX_ACTIVE_JOBS = 3;

    public const DEFAULT_TIER_1_MAX = 2;

    public const DEFAULT_TIER_2_MAX = 5;

    public function getPlatformFee(): int
    {
        return Setting::getInt('platform_fee', self::DEFAULT_PLATFORM_FEE);
    }

    public function getNegoTimeoutMinutes(): int
    {
        return Setting::getInt('nego_timeout_minutes', self::DEFAULT_NEGO_TIMEOUT_MINUTES);
    }

    public function getMaxActiveJobs(): int
    {
        return max(1, Setting::getInt('max_active_jobs', self::DEFAULT_MAX_ACTIVE_JOBS));
    }

    /**
     * Freelancer yang siap, belum penuh, dan masih sepi job bulan ini tampil lebih dulu.
     *
     * @return Collection<int, FreelancerProfile>
     */
    public function recommendedFreelancers(?int $exceptUserId = null): Collection
    {
        $maxActiveJobs = $this->getMaxActiveJobs();
        $tierOneMax = Setting::getInt('tier_1_max', self::DEFAULT_TIER_1_MAX);
        $tierTwoMax = Setting::getInt('tier_2_max', self::DEFAULT_TIER_2_MAX);

        return FreelancerProfile::query()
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
            ->with('user:id,name,email')
            ->withCount([
                'activeOrders as active_jobs_count',
                'orders as monthly_jobs_count' => fn ($query) => $query
                    ->where('status', Order::STATUS_COMPLETED)
                    ->where('completed_at', '>=', now()->startOfMonth()),
            ])
            ->where('status', FreelancerProfile::STATUS_APPROVED)
            ->when($exceptUserId, fn ($query) => $query->where('user_id', '!=', $exceptUserId))
            ->get()
            ->each(function (FreelancerProfile $profile) use ($maxActiveJobs, $tierOneMax, $tierTwoMax): void {
                $profile->setAttribute('is_full', $profile->active_jobs_count >= $maxActiveJobs);
                $profile->setAttribute('priority_tier', match (true) {
                    $profile->monthly_jobs_count <= $tierOneMax => 1,
                    $profile->monthly_jobs_count <= $tierTwoMax => 2,
                    default => 3,
                });
            })
            ->sortBy([
                ['is_available', 'desc'],
                ['is_full', 'asc'],
                ['priority_tier', 'asc'],
                ['rating_avg', 'desc'],
                ['monthly_jobs_count', 'asc'],
                ['id', 'asc'],
            ])
            ->values();
    }

    public function ensureFreelancerHasCapacity(FreelancerProfile $freelancer): void
    {
        $maxActiveJobs = $this->getMaxActiveJobs();

        if ($freelancer->activeOrders()->count() >= $maxActiveJobs) {
            throw ValidationException::withMessages([
                'freelancer_profile_id' => [
                    "Freelancer ini sudah mencapai batas {$maxActiveJobs} pekerjaan aktif.",
                ],
            ]);
        }
    }

    public function calculateDistanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));

        return round($earthRadiusKm * $c, 1);
    }

    public function expireNegotiationIfTimedOut(Negotiation $negotiation): Negotiation
    {
        $timeoutMinutes = $this->getNegoTimeoutMinutes();

        if (! $negotiation->isExpired($timeoutMinutes)) {
            return $negotiation;
        }

        return $this->closeNegotiation($negotiation, 'Negosiasi ditutup otomatis karena melewati batas waktu.');
    }

    /**
     * Tutup semua negosiasi yang melewati batas waktu, termasuk yang tidak pernah dibuka lagi.
     * Dipanggil sebelum menampilkan daftar agar status selalu akurat tanpa perlu cron.
     */
    public function expireTimedOutNegotiations(): void
    {
        $timeoutMinutes = $this->getNegoTimeoutMinutes();

        if ($timeoutMinutes <= 0) {
            return;
        }

        Negotiation::query()
            ->where('status', Negotiation::STATUS_OPEN)
            ->where('updated_at', '<', now()->subMinutes($timeoutMinutes))
            ->get()
            ->each(fn (Negotiation $negotiation) => $this->expireNegotiationIfTimedOut($negotiation));
    }

    public function closeNegotiation(Negotiation $negotiation, ?string $reason = null, ?User $actor = null): Negotiation
    {
        return DB::transaction(function () use ($negotiation, $reason, $actor): Negotiation {
            /** @var Negotiation $locked */
            $locked = Negotiation::query()->lockForUpdate()->findOrFail($negotiation->id);

            if ($locked->status !== Negotiation::STATUS_OPEN) {
                return $locked;
            }

            $locked->update([
                'status' => Negotiation::STATUS_FAILED,
                'closed_at' => now(),
            ]);

            if ($actor && $reason) {
                Message::query()->create([
                    'negotiation_id' => $locked->id,
                    'sender_id' => $actor->id,
                    'type' => Message::TYPE_REJECT,
                    'body' => $reason,
                ]);
            }

            $this->syncOrderStatusAfterNegotiationClose($locked->order_id);

            return $locked->fresh(['order', 'freelancerProfile.user', 'lastOfferBy', 'messages.sender']);
        });
    }

    public function acceptOffer(Negotiation $negotiation, User $actor): Negotiation
    {
        $negotiation = $this->expireNegotiationIfTimedOut($negotiation);

        return DB::transaction(function () use ($negotiation, $actor): Negotiation {
            /** @var Negotiation $lockedNego */
            $lockedNego = Negotiation::query()->lockForUpdate()->findOrFail($negotiation->id);
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($lockedNego->order_id);

            if ($lockedNego->status !== Negotiation::STATUS_OPEN) {
                throw ValidationException::withMessages([
                    'negotiation' => ['Negosiasi sudah ditutup atau melewati batas waktu.'],
                ]);
            }

            if (! in_array($lockedOrder->status, [Order::STATUS_OPEN, Order::STATUS_NEGOTIATING], true)) {
                throw ValidationException::withMessages([
                    'order' => ['Pesanan tidak lagi berada pada tahap negosiasi.'],
                ]);
            }

            if ($lockedNego->last_offer === null || $lockedNego->last_offer_by === null) {
                throw ValidationException::withMessages([
                    'offer' => ['Belum ada tawaran harga untuk diterima.'],
                ]);
            }

            if ((int) $lockedNego->last_offer_by === (int) $actor->id) {
                throw ValidationException::withMessages([
                    'offer' => ['Tidak dapat menerima tawaran harga sendiri.'],
                ]);
            }

            // Profil dikunci agar dua kesepakatan bersamaan tidak melewati batas pekerjaan
            $this->ensureFreelancerHasCapacity(
                FreelancerProfile::query()->lockForUpdate()->findOrFail($lockedNego->freelancer_profile_id),
            );

            $agreedPrice = (int) $lockedNego->last_offer;
            $now = now();

            $lockedNego->update([
                'status' => Negotiation::STATUS_AGREED,
                'agreed_price' => $agreedPrice,
                'closed_at' => $now,
            ]);

            Negotiation::query()
                ->where('order_id', $lockedOrder->id)
                ->where('id', '!=', $lockedNego->id)
                ->where('status', Negotiation::STATUS_OPEN)
                ->update([
                    'status' => Negotiation::STATUS_FAILED,
                    'closed_at' => $now,
                ]);

            $lockedOrder->update([
                'freelancer_profile_id' => $lockedNego->freelancer_profile_id,
                'agreed_price' => $agreedPrice,
                'status' => Order::STATUS_IN_PROGRESS,
                'started_at' => $now,
            ]);

            Message::query()->create([
                'negotiation_id' => $lockedNego->id,
                'sender_id' => $actor->id,
                'type' => Message::TYPE_ACCEPT,
                'body' => 'Tawaran disepakati pada harga Rp'.number_format($agreedPrice, 0, ',', '.').'.',
                'offer_amount' => $agreedPrice,
            ]);

            return $lockedNego->fresh([
                'order.category',
                'order.customer',
                'order.freelancerProfile.user',
                'freelancerProfile.user',
                'lastOfferBy',
                'messages.sender',
            ]);
        });
    }

    public function cancelOrder(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $now = now();

            $lockedOrder->update([
                'status' => Order::STATUS_CANCELLED,
                'cancelled_at' => $now,
            ]);

            Negotiation::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', Negotiation::STATUS_OPEN)
                ->update([
                    'status' => Negotiation::STATUS_FAILED,
                    'closed_at' => $now,
                ]);

            return $lockedOrder->fresh(['category', 'customer', 'freelancerProfile.user', 'negotiations']);
        });
    }

    public function advanceOrderStatus(Order $order, string $nextStatus): Order
    {
        return DB::transaction(function () use ($order, $nextStatus): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            $allowedTransitions = [
                Order::STATUS_IN_PROGRESS => Order::STATUS_DELIVERING,
                Order::STATUS_DELIVERING => Order::STATUS_COMPLETED,
            ];

            $expectedNext = $allowedTransitions[$lockedOrder->status] ?? null;

            if ($expectedNext !== $nextStatus) {
                throw ValidationException::withMessages([
                    'status' => [
                        "Transisi status tidak valid dari '{$lockedOrder->status}' ke '{$nextStatus}'.",
                    ],
                ]);
            }

            $payload = ['status' => $nextStatus];

            if ($nextStatus === Order::STATUS_COMPLETED && $lockedOrder->completed_at === null) {
                $payload['completed_at'] = now();

                if ($lockedOrder->freelancer_profile_id !== null) {
                    FreelancerProfile::query()
                        ->where('id', $lockedOrder->freelancer_profile_id)
                        ->increment('completed_count');
                }
            }

            $lockedOrder->update($payload);

            return $lockedOrder->fresh(['category', 'customer', 'freelancerProfile.user', 'review']);
        });
    }

    public function recalculateFreelancerRating(int $freelancerProfileId): void
    {
        $stats = Review::query()
            ->where('freelancer_profile_id', $freelancerProfileId)
            ->selectRaw('COUNT(*) as total_count, COALESCE(AVG(rating), 0) as average_rating')
            ->first();

        $ratingCount = (int) ($stats->total_count ?? 0);
        $ratingAvg = $ratingCount > 0 ? round((float) $stats->average_rating, 2) : 0.00;

        FreelancerProfile::query()
            ->where('id', $freelancerProfileId)
            ->update([
                'rating_avg' => $ratingAvg,
                'rating_count' => $ratingCount,
            ]);
    }

    private function syncOrderStatusAfterNegotiationClose(int $orderId): void
    {
        /** @var Order|null $order */
        $order = Order::query()->lockForUpdate()->find($orderId);

        if (! $order || $order->status !== Order::STATUS_NEGOTIATING) {
            return;
        }

        $hasOpenNegotiations = Negotiation::query()
            ->where('order_id', $orderId)
            ->where('status', Negotiation::STATUS_OPEN)
            ->exists();

        if (! $hasOpenNegotiations) {
            $order->update(['status' => Order::STATUS_OPEN]);
        }
    }
}
