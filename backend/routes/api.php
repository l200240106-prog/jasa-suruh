<?php

use App\Http\Controllers\Api;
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

// Autentikasi (Tasya · fitur 1)
Route::get('/me', [Api\AuthController::class, 'me']);
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/login', [Api\AuthController::class, 'login']);
    Route::post('/register', [Api\AuthController::class, 'register']);
});

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user()->load('freelancerProfile');
    });

    // Akun, profil & lokasi (Tasya · fitur 1–4, 7)
    Route::post('/logout', [Api\AuthController::class, 'logout']);
    Route::post('/profile', [Api\ProfileController::class, 'update']);
    Route::put('/profile/password', [Api\ProfileController::class, 'updatePassword']);
    Route::get('/places/public', [Api\PlaceController::class, 'publicIndex']);
    Route::apiResource('places', Api\PlaceController::class)->except('show')->middleware('customer');
    Route::post('/freelancer/profile', [Api\FreelancerProfileController::class, 'store'])->middleware('customer');
    Route::put('/freelancer/availability', [Api\FreelancerProfileController::class, 'updateStatus'])->middleware('freelancer');

    // Peta: penanda, pencarian alamat, dan nama dari koordinat
    Route::get('/map/markers', [Api\MapController::class, 'markers']);
    Route::middleware('throttle:30,1')->group(function () {
        Route::get('/map/search', [Api\MapController::class, 'search']);
        Route::get('/map/reverse', [Api\MapController::class, 'reverse']);
    });

    Route::get('/freelancers', [ReferenceController::class, 'freelancers']);

    // Pemesanan Jasa (Customer CRUD)
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store'])->middleware('customer');
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::put('/orders/{order}', [OrderController::class, 'update'])->middleware('customer');
    Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->middleware('customer');

    // Rekomendasi Pemerataan Beban Kerja (Atnan)
    Route::get('/orders/{order}/recommendations', [OrderRecommendationController::class, 'index']);
    Route::post('/orders/{order}/recommendations/refresh', [OrderRecommendationController::class, 'refresh'])->middleware('customer');
    Route::patch('/orders/{order}/recommendations/{recommendation}/skip', [OrderRecommendationController::class, 'skip'])->middleware('customer');

    // Negosiasi & Chat
    Route::get('/orders/{order}/negotiations', [NegotiationController::class, 'index']);
    Route::post('/orders/{order}/negotiations', [NegotiationController::class, 'store'])->middleware('customer');
    Route::get('/negotiations/{negotiation}', [NegotiationController::class, 'show']);
    Route::post('/negotiations/{negotiation}/messages', [NegotiationController::class, 'storeMessage']);
    Route::post('/negotiations/{negotiation}/accept', [NegotiationController::class, 'accept']);
    Route::post('/negotiations/{negotiation}/reject', [NegotiationController::class, 'reject']);
    Route::post('/negotiations/{negotiation}/close', [NegotiationController::class, 'close']);

    // Dashboard Freelancer, Keahlian, Portofolio & Status Pekerjaan
    Route::middleware('freelancer')->group(function () {
        Route::get('/freelancer/dashboard', [FreelancerDashboardController::class, 'dashboard']);
        Route::get('/freelancer/orders', [FreelancerDashboardController::class, 'orders']);
        Route::patch('/freelancer/orders/{order}/status', [FreelancerDashboardController::class, 'updateStatus']);

        // Keahlian & Portofolio Freelancer (Atnan)
        Route::get('/freelancer/skills', [FreelancerSkillController::class, 'index']);
        Route::post('/freelancer/skills', [FreelancerSkillController::class, 'store']);
        Route::put('/freelancer/skills/{skill}', [FreelancerSkillController::class, 'update']);
        Route::delete('/freelancer/skills/{skill}', [FreelancerSkillController::class, 'destroy']);

        Route::get('/freelancer/portfolios', [FreelancerPortfolioController::class, 'index']);
        Route::post('/freelancer/portfolios', [FreelancerPortfolioController::class, 'store']);
        Route::put('/freelancer/portfolios/{portfolio}', [FreelancerPortfolioController::class, 'update']);
        Route::delete('/freelancer/portfolios/{portfolio}', [FreelancerPortfolioController::class, 'destroy']);
    });

    // Ulasan & Rating (CRUD)
    Route::get('/reviews', [ReviewController::class, 'index']);
    Route::get('/reviews/{review}', [ReviewController::class, 'show']);
    Route::middleware('customer')->group(function () {
        Route::post('/orders/{order}/review', [ReviewController::class, 'store']);
        Route::put('/reviews/{review}', [ReviewController::class, 'update']);
        Route::delete('/reviews/{review}', [ReviewController::class, 'destroy']);
    });

    Route::prefix('admin')->middleware('admin')->group(function () {
        // Pengawasan Pesanan (Rifky)
        Route::get('/orders', [AdminOrderController::class, 'index']);
        Route::get('/orders/{order}', [AdminOrderController::class, 'show']);
        Route::post('/orders/{order}/cancel', [AdminOrderController::class, 'cancel']);

        // Manajemen pengguna, verifikasi, tempat umum, pengaturan (Tasya · fitur 5, 6, 8, 9)
        Route::get('/stats', Api\Admin\StatsController::class);
        Route::get('/users', [Api\Admin\UserController::class, 'index']);
        Route::patch('/users/{user}', [Api\Admin\UserController::class, 'update']);
        Route::patch('/users/{user}/active', [Api\Admin\UserController::class, 'toggleActive']);
        Route::delete('/users/{user}', [Api\Admin\UserController::class, 'destroy']);
        Route::get('/verifications', [Api\Admin\VerificationController::class, 'index']);
        Route::get('/verifications/counts', [Api\Admin\VerificationController::class, 'counts']);
        Route::patch('/verifications/{profile}', [Api\Admin\VerificationController::class, 'update']);
        Route::delete('/verifications/{profile}', [Api\Admin\VerificationController::class, 'destroy']);
        Route::apiResource('places', Api\Admin\PlaceController::class)->except('show')->names('admin.places');
        Route::get('/settings', [Api\Admin\SettingController::class, 'show']);
        Route::put('/settings', [Api\Admin\SettingController::class, 'update']);

        // Kategori Jasa & Laporan Sebaran Job (Atnan)
        Route::get('/categories', [AdminCategoryController::class, 'index']);
        Route::post('/categories', [AdminCategoryController::class, 'store']);
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update']);
        Route::patch('/categories/{category}/toggle', [AdminCategoryController::class, 'toggle']);
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy']);
        Route::get('/reports/job-distribution', [AdminJobDistributionController::class, 'index']);
    });
});
