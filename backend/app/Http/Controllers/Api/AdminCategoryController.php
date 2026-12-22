<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminCategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Akses khusus admin.'], 403);
        }

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');

        $query = Category::query()
            ->withCount(['orders', 'freelancerCategories as skills_count'])
            ->orderBy('name');

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($search !== '') {
            $query->where('name', 'like', "%{$search}%");
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Akses khusus admin.'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', 'unique:categories,name'],
            'min_price' => ['required', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $category = Category::query()->create([
            'name' => trim($validated['name']),
            'min_price' => (int) $validated['min_price'],
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        $category->loadCount(['orders', 'freelancerCategories as skills_count']);

        return response()->json([
            'message' => 'Kategori jasa berhasil ditambahkan.',
            'data' => $category,
        ], 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Akses khusus admin.'], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', Rule::unique('categories', 'name')->ignore($category->id)],
            'min_price' => ['required', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'min_price' => (int) $validated['min_price'],
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : $category->is_active,
        ]);

        $category->loadCount(['orders', 'freelancerCategories as skills_count']);

        return response()->json([
            'message' => 'Kategori jasa berhasil diperbarui.',
            'data' => $category,
        ]);
    }

    public function toggle(Request $request, Category $category): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Akses khusus admin.'], 403);
        }

        $category->update(['is_active' => ! $category->is_active]);
        $category->loadCount(['orders', 'freelancerCategories as skills_count']);

        return response()->json([
            'message' => $category->is_active ? 'Kategori diaktifkan.' : 'Kategori dinonaktifkan.',
            'data' => $category,
        ]);
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Akses khusus admin.'], 403);
        }

        if ($category->orders()->exists()) {
            return response()->json([
                'message' => 'Kategori tidak dapat dihapus karena sudah digunakan pada pesanan. Nonaktifkan kategori jika tidak ingin dipakai lagi.',
            ], 422);
        }

        $category->delete();

        return response()->json(['message' => 'Kategori jasa berhasil dihapus.']);
    }
}
