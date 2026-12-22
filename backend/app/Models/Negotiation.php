<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_id',
    'freelancer_profile_id',
    'status',
    'last_offer',
    'last_offer_by',
    'agreed_price',
    'closed_at',
])]
class Negotiation extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_AGREED = 'agreed';
    public const STATUS_FAILED = 'failed';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_offer' => 'integer',
            'agreed_price' => 'integer',
            'closed_at' => 'datetime',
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

    /**
     * @return BelongsTo<User, $this>
     */
    public function lastOfferBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_offer_by');
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at')->orderBy('id');
    }

    public function isExpired(int $timeoutMinutes): bool
    {
        if ($this->status !== self::STATUS_OPEN || $timeoutMinutes <= 0) {
            return false;
        }

        $reference = $this->updated_at ?? $this->created_at;

        if (! $reference) {
            return false;
        }

        return $reference->copy()->addMinutes($timeoutMinutes)->isPast();
    }
}
