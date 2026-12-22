<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\FreelancerCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FreelancerSkillController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->freelancerProfile;

        if (! $profile) {
            return response()->json(['message' => 'Akun Anda belum terdaftar sebagai freelancer.'], 403);
        }

        $skills = $profile->skills()
            ->with('category:id,name,min_price,is_active')
            ->latest()
            ->get();

        return response()->json(['data' => $skills]);
    }

    public function store(Request $request): JsonResponse
    {
        $profile = $request->user()->freelancerProfile;

        if (! $profile) {
            return response()->json(['message' => 'Akun Anda belum terdaftar sebagai freelancer.'], 403);
        }

        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'start_price' => ['nullable', 'integer', 'min:0'],
            'experience' => ['nullable', 'string', 'max:255'],
        ]);

        $category = Category::query()->findOrFail($validated['category_id']);

        if (! $category->is_active) {
            throw ValidationException::withMessages([
                'category_id' => ['Kategori jasa yang dipilih sedang tidak aktif.'],
            ]);
        }

        $exists = FreelancerCategory::query()
            ->where('freelancer_profile_id', $profile->id)
            ->where('category_id', $category->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'category_id' => ['Keahlian untuk kategori ini sudah Anda tambahkan.'],
            ]);
        }

        if (isset($validated['start_price']) && (int) $validated['start_price'] < $category->min_price) {
            throw ValidationException::withMessages([
                'start_price' => ['Harga mulai minimal Rp'.number_format($category->min_price, 0, ',', '.').' sesuai batas kategori.'],
            ]);
        }

        $skill = FreelancerCategory::query()->create([
            'freelancer_profile_id' => $profile->id,
            'category_id' => $category->id,
            'start_price' => $validated['start_price'] ?? null,
            'experience' => isset($validated['experience']) ? trim($validated['experience']) : null,
        ]);

        $skill->load('category:id,name,min_price,is_active');

        return response()->json([
            'message' => 'Keahlian berhasil ditambahkan.',
            'data' => $skill,
        ], 201);
    }

    public function update(Request $request, FreelancerCategory $skill): JsonResponse
    {
        $profile = $request->user()->freelancerProfile;

        if (! $profile || (int) $skill->freelancer_profile_id !== (int) $profile->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk mengubah keahlian ini.'], 403);
        }

        $validated = $request->validate([
            'start_price' => ['nullable', 'integer', 'min:0'],
            'experience' => ['nullable', 'string', 'max:255'],
        ]);

        $skill->loadMissing('category:id,name,min_price,is_active');

        if (isset($validated['start_price']) && $skill->category && (int) $validated['start_price'] < $skill->category->min_price) {
            throw ValidationException::withMessages([
                'start_price' => ['Harga mulai minimal Rp'.number_format($skill->category->min_price, 0, ',', '.').' sesuai batas kategori.'],
            ]);
        }

        $skill->update([
            'start_price' => array_key_exists('start_price', $validated) ? $validated['start_price'] : $skill->start_price,
            'experience' => array_key_exists('experience', $validated)
                ? ($validated['experience'] !== null ? trim($validated['experience']) : null)
                : $skill->experience,
        ]);

        $skill->load('category:id,name,min_price,is_active');

        return response()->json([
            'message' => 'Keahlian berhasil diperbarui.',
            'data' => $skill,
        ]);
    }

    public function destroy(Request $request, FreelancerCategory $skill): JsonResponse
    {
        $profile = $request->user()->freelancerProfile;

        if (! $profile || (int) $skill->freelancer_profile_id !== (int) $profile->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk menghapus keahlian ini.'], 403);
        }

        $skill->delete();

        return response()->json(['message' => 'Keahlian berhasil dihapus.']);
    }
}
