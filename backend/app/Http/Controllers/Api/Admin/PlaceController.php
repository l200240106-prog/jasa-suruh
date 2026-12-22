<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlaceResource;
use App\Models\Place;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Fitur 8 · Tempat umum (kampus, stasiun) yang dikelola admin. */
class PlaceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PlaceResource::collection(Place::query()->public()->orderBy('name')->get());
    }

    public function store(Request $request): PlaceResource
    {
        return PlaceResource::make(Place::query()->create($this->validated($request) + ['user_id' => null]));
    }

    public function update(Request $request, Place $place): PlaceResource
    {
        abort_unless($place->user_id === null, 404);
        $place->update($this->validated($request));

        return PlaceResource::make($place);
    }

    public function destroy(Place $place): Response
    {
        abort_unless($place->user_id === null, 404);
        $place->delete();

        return response()->noContent();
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
