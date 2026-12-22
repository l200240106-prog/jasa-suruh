<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Fitur 1 · Registrasi dan login dengan email, logout (sesi Sanctum SPA).
 */
class AuthController extends Controller
{
    /**
     * Pengguna yang sedang masuk (atau null) beserta pengaturan publik.
     */
    public function me(Request $request): JsonResponse
    {
        $user = Auth::guard('sanctum')->user()?->load('freelancerProfile');

        return response()->json([
            'user' => $user ? UserResource::make($user)->resolve($request) : null,
            'settings' => [
                'platform_fee' => (int) Setting::get('platform_fee'),
                'max_active_jobs' => (int) Setting::get('max_active_jobs'),
            ],
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $guard = Auth::guard('web');

        if (! $guard->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        if (! $guard->user()->is_active) {
            $guard->logout();

            throw ValidationException::withMessages(['email' => 'Akun Anda diblokir oleh admin.']);
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return $this->me($request);
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        Auth::guard('web')->login(User::query()->create($data));

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return $this->me($request)->setStatusCode(201);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Berhasil keluar.']);
    }
}
