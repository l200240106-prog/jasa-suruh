<?php

namespace App\Models;

use Database\Factories\PlaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Titik lokasi. user_id null berarti tempat umum yang dikelola admin.
 */
#[Fillable(['user_id', 'name', 'address', 'lat', 'lng'])]
class Place extends Model
{
    /** @use HasFactory<PlaceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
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
     * Tempat umum seperti kampus dan stasiun.
     *
     * @param  Builder<Place>  $query
     * @return Builder<Place>
     */
    public function scopePublic(Builder $query): Builder
    {
        return $query->whereNull('user_id');
    }
}
