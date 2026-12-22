<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'customer_id',
    'category_id',
    'freelancer_profile_id',
    'description',
    'pickup_name',
    'pickup_lat',
    'pickup_lng',
    'dropoff_name',
    'dropoff_lat',
    'dropoff_lng',
    'distance_km',
    'budget',
    'agreed_price',
    'platform_fee',
    'status',
    'started_at',
    'completed_at',
    'cancelled_at',
])]
class Order extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_NEGOTIATING = 'negotiating';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_DELIVERING = 'delivering';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_NEGOTIATING,
        self::STATUS_IN_PROGRESS,
        self::STATUS_DELIVERING,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pickup_lat' => 'decimal:7',
            'pickup_lng' => 'decimal:7',
            'dropoff_lat' => 'decimal:7',
            'dropoff_lng' => 'decimal:7',
            'distance_km' => 'decimal:1',
            'budget' => 'integer',
            'agreed_price' => 'integer',
            'platform_fee' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<FreelancerProfile, $this>
     */
    public function freelancerProfile(): BelongsTo
    {
        return $this->belongsTo(FreelancerProfile::class);
    }

    /**
     * @return HasMany<Negotiation, $this>
     */
    public function negotiations(): HasMany
    {
        return $this->hasMany(Negotiation::class);
    }

    /**
     * @return HasOne<Review, $this>
     */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /**
     * @return HasMany<OrderRecommendation, $this>
     */
    public function recommendations(): HasMany
    {
        return $this->hasMany(OrderRecommendation::class);
    }

    /**
     * Cari berdasarkan kode pesanan, isi, lokasi, kategori, customer, atau freelancer.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $like = "%{$term}%";

        $query->where(function (Builder $sub) use ($term, $like): void {
            $sub->where('description', 'like', $like)
                ->orWhere('pickup_name', 'like', $like)
                ->orWhere('dropoff_name', 'like', $like)
                ->orWhereHas('category', fn (Builder $q) => $q->where('name', 'like', $like))
                ->orWhereHas('customer', fn (Builder $q) => $q
                    ->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like))
                ->orWhereHas('freelancerProfile.user', fn (Builder $q) => $q->where('name', 'like', $like));

            if (preg_match('/^#?(?:TK)?0*(\d{1,18})$/i', $term, $match)) {
                $sub->orWhere('id', (int) $match[1]);
            }
        });
    }

    public function canEdit(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function canCustomerCancel(): bool
    {
        return in_array($this->status, [self::STATUS_OPEN, self::STATUS_NEGOTIATING], true);
    }

    public function canAdminCancel(): bool
    {
        return ! in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true);
    }
}
