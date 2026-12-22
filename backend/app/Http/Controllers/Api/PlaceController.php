<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlaceResource;
use App\Models\Place;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Fitur 7 · Titik tersimpan milik pengguna, plus daftar tempat umum untuk dipilih.
 */
class PlaceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return PlaceResource::collection($request->user()->places()->latest()->get());
    }

    public function publicIndex(): AnonymousResourceCollection
    {
        return PlaceResource::collection(Place::query()->public()->orderBy('name')->get());
    }

    public function store(Request $request): PlaceResource
    {
        return PlaceResource::make($request->user()->places()->create($this->validated($request)));
    }

    public function update(Request $request, Place $place): PlaceResource
    {
        $this->ensureOwner($request, $place);
        $place->update($this->validated($request));

        return PlaceResource::make($place);
    }

    public function destroy(Request $request, Place $place): Response
    {
        $this->ensureOwner($request, $place);
        $place->delete();

        return response()->noContent();
    }

    private function ensureOwner(Request $request, Place $place): void
    {
        abort_unless((int) $place->user_id === (int) $request->user()->id, 403, 'Titik ini bukan milik Anda.');
    }

    /**
     * @return array{name: string, address: ?string, lat: float, lng: float}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);
    }
}
