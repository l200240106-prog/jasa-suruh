<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Fitur 9 · Pengaturan sistem. */
class SettingController extends Controller
{
    public function show(): JsonResponse
    {
        $values = Setting::query()->pluck('value', 'key');

        return response()->json(collect(Setting::DEFAULTS)->map(fn ($setting, $key) => [
            'key' => $key,
            'label' => $setting['label'],
            'default' => (int) $setting['value'],
            'value' => (int) ($values[$key] ?? $setting['value']),
        ])->values());
    }

    public function update(Request $request): JsonResponse
    {
        $rules = collect(Setting::DEFAULTS)->mapWithKeys(fn ($v, $key) => [$key => ['required', 'integer', 'min:0']])->all();
        $rules['tier_2_max'][] = 'gte:tier_1_max';
        $rules['max_active_jobs'][] = 'min:1';
        $rules['nego_timeout_minutes'][] = 'min:1';

        $data = $request->validate($rules, [
            'tier_2_max.gte' => 'Batas prioritas 2 harus lebih besar atau sama dengan batas prioritas 1.',
        ]);

        foreach ($data as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        return $this->show();
    }
}
