<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\OrderWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferenceController extends Controller
{
    public function categories(): JsonResponse
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'min_price', 'is_active']);

        return response()->json(['data' => $categories]);
    }

    public function freelancers(Request $request, OrderWorkflowService $workflow): JsonResponse
    {
        return response()->json([
            'data' => $workflow->recommendedFreelancers($request->user()?->id),
        ]);
    }
}
