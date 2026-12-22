<?php

namespace App\Services;

use App\Models\FreelancerProfile;
use App\Models\Negotiation;
use App\Models\Order;
use App\Models\OrderRecommendation;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RecommendationService
{
    public const MAX_RECOMMENDATIONS = 5;
    public const LOAD_WINDOW_DAYS = 30;
    public const DEFAULT_MAX_ACTIVE_JOBS = 3;
    public const DEFAULT_TIER_1_MAX = 2;
    public const DEFAULT_TIER_2_MAX = 5;

    public function getMaxActiveJobs(): int
    {
        return max(1, Setting::getInt('max_active_jobs', self::DEFAULT_MAX_ACTIVE_JOBS));
    }

    public function getTierOneMax(): int
    {
        return max(1, Setting::getInt('tier_1_max', self::DEFAULT_TIER_1_MAX));
    }

    public function getTierTwoMax(): int
    {
        return max($this->getTierOneMax(), Setting::getInt('tier_2_max', self::DEFAULT_TIER_2_MAX));
    }

    public function calculatePriorityTier(int $completedCount): int
    {
        if ($completedCount <= 0) {
            return 0;
        }

        if ($completedCount <= $this->getTierOneMax()) {
            return 1;
        }

        if ($completedCount <= $this->getTierTwoMax()) {
            return 2;
        }

        return 3;
    }

    /**
     * @return Collection<int, FreelancerProfile>
     */
    public function eligibleCandidates(Order $order): Collection
    {
        $maxActiveJobs = $this->getMaxActiveJobs();
        $windowStart = now()->subDays(self::LOAD_WINDOW_DAYS);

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
            ->where('status', FreelancerProfile::STATUS_APPROVED)
            ->where('is_available', true)
            ->where('user_id', '!=', $order->customer_id)
            ->whereHas('skills', fn ($query) => $query->where('category_id', $order->category_id))
            ->whereDoesntHave('negotiations', fn ($query) => $query
                ->where('order_id', $order->id)
                ->where('status', Negotiation::STATUS_FAILED))
            ->withCount([
                'activeOrders as active_jobs_count',
                'orders as load_count' => fn ($query) => $query
                    ->where('status', Order::STATUS_COMPLETED)
                    ->where('completed_at', '>=', $windowStart),
            ])
            ->get()
            ->filter(fn (FreelancerProfile $profile): bool => (int) $profile->active_jobs_count < $maxActiveJobs)
            ->each(function (FreelancerProfile $profile): void {
                $profile->setAttribute('priority_tier', $this->calculatePriorityTier((int) $profile->load_count));
            })
            ->values();
    }

    /**
     * @param  list<int>  $deprioritizeIds
     * @return Collection<int, OrderRecommendation>
     */
    public function generateForOrder(Order $order, array $deprioritizeIds = []): Collection
    {
        $candidates = $this->eligibleCandidates($order);

        [$fallback, $preferred] = $candidates->partition(
            fn (FreelancerProfile $profile): bool => in_array((int) $profile->id, $deprioritizeIds, true),
        );

        $ordered = $this->orderByTierAndShuffle($preferred)
            ->concat($this->orderByTierAndShuffle($fallback))
            ->take(self::MAX_RECOMMENDATIONS)
            ->values();

        return DB::transaction(function () use ($order, $ordered): Collection {
            OrderRecommendation::query()->where('order_id', $order->id)->delete();

            $created = collect();
            foreach ($ordered as $index => $profile) {
                $created->push(OrderRecommendation::query()->create([
                    'order_id' => $order->id,
                    'freelancer_profile_id' => $profile->id,
                    'priority_tier' => (int) $profile->priority_tier,
                    'rank' => $index + 1,
                    'load_count' => (int) $profile->load_count,
                    'status' => OrderRecommendation::STATUS_SHOWN,
                ]));
            }

            return $created;
        });
    }

    /**
     * @param  list<int>  $deprioritizeIds
     * @return Collection<int, OrderRecommendation>
     */
    public function regenerateForOrder(Order $order, array $deprioritizeIds = []): Collection
    {
        return $this->generateForOrder($order, $deprioritizeIds);
    }

    public function ensureGeneratedForOrder(Order $order): void
    {
        if (! in_array($order->status, [Order::STATUS_OPEN, Order::STATUS_NEGOTIATING], true)) {
            return;
        }

        if ($order->recommendations()->doesntExist()) {
            $this->generateForOrder($order);
        }
    }

    public function markChosen(Order $order, int $freelancerProfileId): void
    {
        OrderRecommendation::query()
            ->where('order_id', $order->id)
            ->where('freelancer_profile_id', $freelancerProfileId)
            ->update(['status' => OrderRecommendation::STATUS_CHOSEN]);
    }

    /**
     * @param  list<int>  $excludeProfileIds
     * @return Collection<int, FreelancerProfile>
     */
    public function otherEligibleFreelancers(Order $order, array $excludeProfileIds): Collection
    {
        $maxActiveJobs = $this->getMaxActiveJobs();
        $windowStart = now()->subDays(self::LOAD_WINDOW_DAYS);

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
            ->with([
                'user:id,name,prodi',
                'skills' => fn ($query) => $query
                    ->where('category_id', $order->category_id)
                    ->select(['id', 'freelancer_profile_id', 'category_id', 'start_price', 'experience']),
            ])
            ->withCount([
                'activeOrders as active_jobs_count',
                'orders as load_count' => fn ($query) => $query
                    ->where('status', Order::STATUS_COMPLETED)
                    ->where('completed_at', '>=', $windowStart),
            ])
            ->where('status', FreelancerProfile::STATUS_APPROVED)
            ->where('is_available', true)
            ->where('user_id', '!=', $order->customer_id)
            ->whereHas('skills', fn ($query) => $query->where('category_id', $order->category_id))
            ->whereDoesntHave('negotiations', fn ($query) => $query
                ->where('order_id', $order->id)
                ->where('status', Negotiation::STATUS_FAILED))
            ->when($excludeProfileIds !== [], fn ($query) => $query->whereNotIn('id', $excludeProfileIds))
            ->get()
            ->filter(fn (FreelancerProfile $profile): bool => (int) $profile->active_jobs_count < $maxActiveJobs)
            ->each(function (FreelancerProfile $profile) use ($maxActiveJobs): void {
                $profile->setAttribute('is_full', (int) $profile->active_jobs_count >= $maxActiveJobs);
                $profile->setAttribute('priority_tier', $this->calculatePriorityTier((int) $profile->load_count));
            })
            ->sortBy([
                ['priority_tier', 'asc'],
                ['load_count', 'asc'],
                ['rating_avg', 'desc'],
                ['id', 'asc'],
            ])
            ->values();
    }

    /**
     * @param  Collection<int, FreelancerProfile>  $items
     * @return Collection<int, FreelancerProfile>
     */
    private function orderByTierAndShuffle(Collection $items): Collection
    {
        return $items
            ->groupBy('priority_tier')
            ->sortKeys()
            ->flatMap(fn (Collection $group) => $group->shuffle())
            ->values();
    }
}
