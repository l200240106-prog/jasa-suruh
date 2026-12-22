<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hanya freelancer yang sudah diverifikasi admin yang boleh lewat.
 */
class EnsureFreelancer
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isFreelancer()) {
            return response()->json(['message' => 'Akses khusus freelancer yang sudah diverifikasi.'], 403);
        }

        return $next($request);
    }
}
