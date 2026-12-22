<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FreelancerPortfolioController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->freelancerProfile;

        if (! $profile) {
            return response()->json(['message' => 'Akun Anda belum terdaftar sebagai freelancer.'], 403);
        }

        $portfolios = $profile->portfolios()
            ->with('category:id,name')
            ->latest()
            ->get();

        return response()->json(['data' => $portfolios]);
    }

    public function store(Request $request): JsonResponse
    {
        $profile = $request->user()->freelancerProfile;

        if (! $profile) {
            return response()->json(['message' => 'Akun Anda belum terdaftar sebagai freelancer.'], 403);
        }

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'link_url' => ['nullable', 'url:http,https', 'max:500'],
        ]);

        $imagePath = $request->file('image')->store('portfolios', 'public');

        $portfolio = Portfolio::query()->create([
            'freelancer_profile_id' => $profile->id,
            'category_id' => $validated['category_id'] ?? null,
            'title' => trim($validated['title']),
            'description' => trim($validated['description']),
            'image_path' => $imagePath,
            'link_url' => isset($validated['link_url']) ? trim($validated['link_url']) : null,
        ]);

        $portfolio->load('category:id,name');

        return response()->json([
            'message' => 'Portofolio berhasil ditambahkan.',
            'data' => $portfolio,
        ], 201);
    }

    public function update(Request $request, Portfolio $portfolio): JsonResponse
    {
        $profile = $request->user()->freelancerProfile;

        if (! $profile || (int) $portfolio->freelancer_profile_id !== (int) $profile->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk mengubah portofolio ini.'], 403);
        }

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'link_url' => ['nullable', 'url:http,https', 'max:500'],
        ]);

        $oldImagePath = $portfolio->image_path;
        $newImagePath = $oldImagePath;

        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')->store('portfolios', 'public');
        }

        $portfolio->update([
            'category_id' => array_key_exists('category_id', $validated) ? $validated['category_id'] : $portfolio->category_id,
            'title' => trim($validated['title']),
            'description' => trim($validated['description']),
            'image_path' => $newImagePath,
            'link_url' => array_key_exists('link_url', $validated)
                ? ($validated['link_url'] !== null ? trim($validated['link_url']) : null)
                : $portfolio->link_url,
        ]);

        if ($newImagePath !== $oldImagePath && $oldImagePath && ! str_starts_with($oldImagePath, 'http')) {
            Storage::disk('public')->delete($oldImagePath);
        }

        $portfolio->load('category:id,name');

        return response()->json([
            'message' => 'Portofolio berhasil diperbarui.',
            'data' => $portfolio,
        ]);
    }

    public function destroy(Request $request, Portfolio $portfolio): JsonResponse
    {
        $profile = $request->user()->freelancerProfile;

        if (! $profile || (int) $portfolio->freelancer_profile_id !== (int) $profile->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menghapus portofolio ini.'], 403);
        }

        $imagePath = $portfolio->image_path;
        $portfolio->delete();

        if ($imagePath && ! str_starts_with($imagePath, 'http')) {
            Storage::disk('public')->delete($imagePath);
        }

        return response()->json(['message' => 'Portofolio berhasil dihapus.']);
    }
}
