<?php

use App\Http\Controllers\Api\AdminCategoryController;
use App\Http\Controllers\Api\AdminJobDistributionController;
use App\Http\Controllers\Api\AdminOrderController;
use App\Http\Controllers\Api\FreelancerDashboardController;
use App\Http\Controllers\Api\FreelancerPortfolioController;
use App\Http\Controllers\Api\FreelancerSkillController;
use App\Http\Controllers\Api\NegotiationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderRecommendationController;
use App\Http\Controllers\Api\PublicFreelancerController;
use App\Http\Controllers\Api\ReferenceController;
use App\Http\Controllers\Api\ReviewController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']));

Route::get('/categories', [ReferenceController::class, 'categories']);
Route::get('/freelancers/{freelancerProfile}', [PublicFreelancerController::class, 'show'])
    ->whereNumber('freelancerProfile');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user()->load('freelancerProfile');
    });

    Route::get('/freelancers', [ReferenceController::class, 'freelancers']);

    // Pemesanan Jasa (Customer CRUD)
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::put('/orders/{order}', [OrderController::class, 'update']);
    Route::delete('/orders/{order}', [OrderController::class, 'destroy']);

    // Rekomendasi Pemerataan Beban Kerja
    Route::get('/orders/{order}/recommendations', [OrderRecommendationController::class, 'index']);
    Route::post('/orders/{order}/recommendations/refresh', [OrderRecommendationController::class, 'refresh']);
    Route::patch('/orders/{order}/recommendations/{recommendation}/skip', [OrderRecommendationController::class, 'skip']);

    // Negosiasi & Chat
    Route::get('/orders/{order}/negotiations', [NegotiationController::class, 'index']);
    Route::post('/orders/{order}/negotiations', [NegotiationController::class, 'store']);
    Route::get('/negotiations/{negotiation}', [NegotiationController::class, 'show']);
    Route::post('/negotiations/{negotiation}/messages', [NegotiationController::class, 'storeMessage']);
    Route::post('/negotiations/{negotiation}/accept', [NegotiationController::class, 'accept']);
    Route::post('/negotiations/{negotiation}/reject', [NegotiationController::class, 'reject']);
    Route::post('/negotiations/{negotiation}/close', [NegotiationController::class, 'close']);

    // Dashboard Freelancer & Status Pekerjaan
    Route::get('/freelancer/dashboard', [FreelancerDashboardController::class, 'dashboard']);
    Route::get('/freelancer/orders', [FreelancerDashboardController::class, 'orders']);
    Route::patch('/freelancer/orders/{order}/status', [FreelancerDashboardController::class, 'updateStatus']);

    // Keahlian & Portofolio Freelancer (CRUD)
    Route::get('/freelancer/skills', [FreelancerSkillController::class, 'index']);
    Route::post('/freelancer/skills', [FreelancerSkillController::class, 'store']);
    Route::put('/freelancer/skills/{skill}', [FreelancerSkillController::class, 'update']);
    Route::delete('/freelancer/skills/{skill}', [FreelancerSkillController::class, 'destroy']);

    Route::get('/freelancer/portfolios', [FreelancerPortfolioController::class, 'index']);
    Route::post('/freelancer/portfolios', [FreelancerPortfolioController::class, 'store']);
    Route::put('/freelancer/portfolios/{portfolio}', [FreelancerPortfolioController::class, 'update']);
    Route::delete('/freelancer/portfolios/{portfolio}', [FreelancerPortfolioController::class, 'destroy']);

    // Ulasan & Rating (CRUD)
    Route::get('/reviews', [ReviewController::class, 'index']);
    Route::get('/reviews/{review}', [ReviewController::class, 'show']);
    Route::post('/orders/{order}/review', [ReviewController::class, 'store']);
    Route::put('/reviews/{review}', [ReviewController::class, 'update']);
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy']);

    // Pengawasan Pesanan & Kategori (Admin)
    Route::prefix('admin')->group(function () {
        Route::get('/orders', [AdminOrderController::class, 'index']);
        Route::get('/orders/{order}', [AdminOrderController::class, 'show']);
        Route::post('/orders/{order}/cancel', [AdminOrderController::class, 'cancel']);

        Route::get('/categories', [AdminCategoryController::class, 'index']);
        Route::post('/categories', [AdminCategoryController::class, 'store']);
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update']);
        Route::patch('/categories/{category}/toggle', [AdminCategoryController::class, 'toggle']);
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy']);

        Route::get('/reports/job-distribution', [AdminJobDistributionController::class, 'index']);
    });
});
