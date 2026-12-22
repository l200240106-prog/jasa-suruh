<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FreelancerProfile;
use App\Models\Order;
use App\Services\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AdminJobDistributionController extends Controller
{
    public function __construct(
        private readonly RecommendationService $recommendations,
    ) {}

    public function index(Request $request): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Akses khusus admin.'], 403);
        }

        $timezone = (string) config('app.timezone', 'UTC');
        $monthParam = $request->query('month');

        if ($monthParam !== null && ! is_string($monthParam)) {
            return response()->json([
                'message' => 'Format bulan harus YYYY-MM (contoh: 2026-12).',
                'errors' => [
                    'month' => ['Format bulan tidak valid. Gunakan format YYYY-MM.'],
                ],
            ], 422);
        }

        $month = is_string($monthParam) && $monthParam !== ''
            ? $monthParam
            : now($timezone)->format('Y-m');

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            return response()->json([
                'message' => 'Format bulan harus YYYY-MM (contoh: 2026-12).',
                'errors' => [
                    'month' => ['Format bulan tidak valid. Gunakan format YYYY-MM.'],
                ],
            ], 422);
        }

        // Prefix '!' mereset hari ke 1 agar tidak overflow di tanggal 29-31 (mis. bulan Februari).
        $start = Carbon::createFromFormat('!Y-m', $month, $timezone)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $profiles = FreelancerProfile::query()
            ->select([
                'id',
                'user_id',
                'status',
                'is_available',
                'position_name',
                'rating_avg',
                'rating_count',
                'completed_count',
            ])
            ->with([
                'user:id,name,nim,prodi',
                'skills.category:id,name',
            ])
            ->where('status', FreelancerProfile::STATUS_APPROVED)
            ->orderBy('id')
            ->get();

        $profileIds = $profiles->pluck('id')->all();

        $ordersByFreelancer = $profileIds === []
            ? collect()
            : Order::query()
                ->select(['id', 'freelancer_profile_id', 'status'])
                ->whereIn('freelancer_profile_id', $profileIds)
                ->whereIn('status', [
                    Order::STATUS_IN_PROGRESS,
                    Order::STATUS_DELIVERING,
                    Order::STATUS_COMPLETED,
                ])
                ->whereRaw('COALESCE(completed_at, started_at, created_at) BETWEEN ? AND ?', [
                    $start->toDateTimeString(),
                    $end->toDateTimeString(),
                ])
                ->get()
                ->groupBy('freelancer_profile_id');

        $distribution = $profiles->map(function (FreelancerProfile $profile) use ($ordersByFreelancer): array {
            $orders = $ordersByFreelancer->get($profile->id, collect());
            $completedCount = $orders->where('status', Order::STATUS_COMPLETED)->count();
            $activeCount = $orders->whereIn('status', [Order::STATUS_IN_PROGRESS, Order::STATUS_DELIVERING])->count();
            $jobsCount = $completedCount + $activeCount;

            return [
                'freelancer_profile_id' => $profile->id,
                'name' => $profile->user?->name ?? 'Freelancer',
                'nim' => $profile->user?->nim,
                'prodi' => $profile->user?->prodi,
                'position_name' => $profile->position_name,
                'is_available' => (bool) $profile->is_available,
                'rating_avg' => (float) $profile->rating_avg,
                'rating_count' => (int) $profile->rating_count,
                'skills' => $profile->skills
                    ->map(fn ($skill) => $skill->category?->name)
                    ->filter()
                    ->values()
                    ->all(),
                'completed_count' => $completedCount,
                'active_count' => $activeCount,
                'jobs_count' => $jobsCount,
                'priority_tier' => $this->recommendations->calculatePriorityTier($completedCount),
            ];
        })
            ->sortBy([
                ['jobs_count', 'desc'],
                ['rating_avg', 'desc'],
                ['freelancer_profile_id', 'asc'],
            ])
            ->values();

        $unassigned = $distribution
            ->filter(fn (array $row): bool => $row['jobs_count'] === 0)
            ->values();

        $totalFreelancers = $distribution->count();
        $totalJobs = (int) $distribution->sum('jobs_count');
        $withoutJobs = $unassigned->count();
        $withJobs = $totalFreelancers - $withoutJobs;

        return response()->json([
            'data' => [
                'month' => $month,
                'summary' => [
                    'total_freelancers' => $totalFreelancers,
                    'total_jobs' => $totalJobs,
                    'freelancers_with_jobs' => $withJobs,
                    'freelancers_without_jobs' => $withoutJobs,
                    'average_jobs_per_freelancer' => $totalFreelancers > 0
                        ? round($totalJobs / $totalFreelancers, 2)
                        : 0.0,
                ],
                'distribution' => $distribution->all(),
                'unassigned_freelancers' => $unassigned->all(),
            ],
        ]);
    }
}
