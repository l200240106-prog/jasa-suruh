<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'negotiation_id',
    'sender_id',
    'type',
    'body',
    'offer_amount',
    'read_at',
])]
class Message extends Model
{
    public const TYPE_TEXT = 'text';
    public const TYPE_OFFER = 'offer';
    public const TYPE_ACCEPT = 'accept';
    public const TYPE_REJECT = 'reject';

    /**
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_TEXT,
        self::TYPE_OFFER,
        self::TYPE_ACCEPT,
        self::TYPE_REJECT,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'offer_amount' => 'integer',
            'read_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Negotiation, $this>
     */
    public function negotiation(): BelongsTo
    {
        return $this->belongsTo(Negotiation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
