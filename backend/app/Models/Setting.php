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

    public static function getInt(string $key, int $default): int
    {
        $setting = static::query()->find($key);

        if (! $setting || ! is_numeric($setting->value)) {
            return $default;
        }

        return (int) $setting->value;
    }
}
