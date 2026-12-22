<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fitur customer (memesan, titik tersimpan, ulasan, daftar freelancer) tertutup untuk
 * admin dan freelancer yang sudah disetujui: setiap akun hanya memakai fitur perannya.
 */
class EnsureCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->isAdmin() || $user->isFreelancer()) {
            return response()->json(['message' => 'Fitur ini khusus akun customer.'], 403);
        }

        return $next($request);
    }
}
