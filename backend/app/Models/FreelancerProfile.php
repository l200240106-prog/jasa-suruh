<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'bio',
    'photo',
    'status',
    'is_available',
    'lat',
    'lng',
    'position_name',
    'rating_avg',
    'rating_count',
    'completed_count',
])]
class FreelancerProfile extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_SUSPENDED = 'suspended';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_SUSPENDED];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'rating_avg' => 'decimal:2',
            'rating_count' => 'integer',
            'completed_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Pekerjaan yang sudah disepakati tetapi belum selesai.
     *
     * @return HasMany<Order, $this>
     */
    public function activeOrders(): HasMany
    {
        return $this->orders()->whereIn('status', [Order::STATUS_IN_PROGRESS, Order::STATUS_DELIVERING]);
    }

    /**
     * @return HasMany<Negotiation, $this>
     */
    public function negotiations(): HasMany
    {
        return $this->hasMany(Negotiation::class);
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * @return HasMany<FreelancerCategory, $this>
     */
    public function skills(): HasMany
    {
        return $this->hasMany(FreelancerCategory::class);
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'freelancer_categories')
            ->withPivot(['id', 'start_price', 'experience'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<Portfolio, $this>
     */
    public function portfolios(): HasMany
    {
        return $this->hasMany(Portfolio::class);
    }

    /**
     * @return HasMany<OrderRecommendation, $this>
     */
    public function recommendations(): HasMany
    {
        return $this->hasMany(OrderRecommendation::class);
    }
}
