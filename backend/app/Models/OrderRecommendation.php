<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'freelancer_profile_id', 'priority_tier', 'rank', 'load_count', 'status'])]
class OrderRecommendation extends Model
{
    public const STATUS_SHOWN = 'shown';
    public const STATUS_CHOSEN = 'chosen';
    public const STATUS_SKIPPED = 'skipped';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority_tier' => 'integer',
            'rank' => 'integer',
            'load_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<FreelancerProfile, $this>
     */
    public function freelancerProfile(): BelongsTo
    {
        return $this->belongsTo(FreelancerProfile::class);
    }
}
