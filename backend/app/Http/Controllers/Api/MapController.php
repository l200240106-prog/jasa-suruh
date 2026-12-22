<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlaceResource;
use App\Models\FreelancerProfile;
use App\Models\Place;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Data untuk peta: penanda (tempat & freelancer), pencarian alamat, dan nama dari koordinat.
 * Pencarian alamat memakai OpenStreetMap Nominatim lewat server agar bisa di-cache.
 */
class MapController extends Controller
{
    /** Kotak area Solo Raya, dipakai untuk mengutamakan hasil di sekitar kampus. */
    private const VIEWBOX = '110.60,-7.40,110.95,-7.70';

    /**
     * Penanda peta: tempat umum, titik tersimpan milik sendiri, dan freelancer yang siap disuruh.
     */
    public function markers(Request $request): JsonResponse
    {
        $user = $request->user();

        $freelancers = FreelancerProfile::query()
            ->with('user:id,name,photo')
            ->where('status', FreelancerProfile::STATUS_APPROVED)
            ->where('is_available', true)
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->where('user_id', '!=', $user->id)
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->get()
            ->map(fn (FreelancerProfile $profile) => [
                'id' => $profile->id,
                'name' => $profile->user->name,
                'photo_url' => $profile->photo ? Storage::disk('public')->url($profile->photo) : null,
                'position_name' => $profile->position_name,
                'lat' => (float) $profile->lat,
                'lng' => (float) $profile->lng,
                'rating_avg' => (float) $profile->rating_avg,
                'rating_count' => (int) $profile->rating_count,
                'completed_count' => (int) $profile->completed_count,
            ]);

        return response()->json([
            'public_places' => PlaceResource::collection(Place::query()->public()->orderBy('name')->get())->resolve($request),
            'saved_places' => PlaceResource::collection($user->places()->orderBy('name')->get())->resolve($request),
            'freelancers' => $freelancers,
        ]);
    }

    /**
     * Cari alamat atau nama tempat, maksimal 5 hasil.
     */
    public function search(Request $request): JsonResponse
    {
        $query = trim($request->validate([
            'q' => ['required', 'string', 'min:3', 'max:120'],
        ])['q']);

        $key = 'map.search.'.md5(mb_strtolower($query));

        return $this->remember($key, function () use ($query) {
            $results = $this->nominatim()->get('/search', [
                'q' => $query,
                'format' => 'jsonv2',
                'limit' => 5,
                'countrycodes' => 'id',
                'viewbox' => self::VIEWBOX,
            ])->throw()->json();

            return collect($results)->map(fn (array $item) => $this->formatResult($item))->values()->all();
        }, fn (array $results) => ['data' => $results]);
    }

    /**
     * Nama tempat dan alamat dari sebuah koordinat.
     */
    public function reverse(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $lat = round((float) $data['lat'], 5);
        $lng = round((float) $data['lng'], 5);

        return $this->remember("map.reverse.{$lat},{$lng}", function () use ($lat, $lng) {
            $item = $this->nominatim()->get('/reverse', [
                'lat' => $lat,
                'lon' => $lng,
                'format' => 'jsonv2',
                'zoom' => 18,
            ])->throw()->json();

            return isset($item['lat']) ? [...$this->formatResult($item), 'lat' => $lat, 'lng' => $lng] : null;
        }, fn (?array $result) => ['data' => $result]);
    }

    private function nominatim(): PendingRequest
    {
        return Http::baseUrl(config('services.nominatim.url'))
            ->withUserAgent(config('services.nominatim.user_agent'))
            ->withHeaders(['Accept-Language' => 'id'])
            ->acceptJson()
            ->timeout(8);
    }

    /**
     * Simpan hasil sehari di cache; bila layanan peta gagal, kembalikan 503 tanpa menyimpan apa pun.
     *
     * @param  callable(): mixed  $fetch
     * @param  callable(mixed): array<string, mixed>  $wrap
     */
    private function remember(string $key, callable $fetch, callable $wrap): JsonResponse
    {
        try {
            return response()->json($wrap(Cache::remember($key, now()->addDay(), $fetch)));
        } catch (ConnectionException|RequestException) {
            return response()->json(['message' => 'Layanan peta sedang tidak bisa dihubungi. Coba lagi sebentar lagi.'], 503);
        }
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{name: string, address: string, lat: float, lng: float}
     */
    private function formatResult(array $item): array
    {
        $address = (string) ($item['display_name'] ?? '');

        return [
            'name' => (string) (($item['name'] ?? '') ?: strtok($address, ',')),
            'address' => $address,
            'lat' => (float) $item['lat'],
            'lng' => (float) $item['lon'],
        ];
    }
}
