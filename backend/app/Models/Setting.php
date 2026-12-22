<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * Nilai bawaan dan label setiap pengaturan sistem.
     *
     * @var array<string, array{value: string, label: string}>
     */
    public const DEFAULTS = [
        'platform_fee' => ['value' => '2000', 'label' => 'Biaya layanan (Rp)'],
        'max_active_jobs' => ['value' => '3', 'label' => 'Batas job aktif per freelancer'],
        'tier_1_max' => ['value' => '2', 'label' => 'Batas job 30 hari untuk prioritas 1'],
        'tier_2_max' => ['value' => '5', 'label' => 'Batas job 30 hari untuk prioritas 2'],
        'nego_timeout_minutes' => ['value' => '60', 'label' => 'Batas waktu negosiasi (menit)'],
    ];

    public static function getInt(string $key, int $default): int
    {
        $setting = static::query()->find($key);

        if (! $setting || ! is_numeric($setting->value)) {
            return $default;
        }

        return (int) $setting->value;
    }

    /**
     * Nilai pengaturan, atau nilai bawaannya jika belum diatur admin.
     */
    public static function get(string $key): ?string
    {
        return static::query()->find($key)?->value ?? (static::DEFAULTS[$key]['value'] ?? null);
    }
}
