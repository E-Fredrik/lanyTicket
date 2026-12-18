<?php

namespace App\Http\Middleware;

use App\Services\Supabase;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SupabaseAuth
{
    public function __construct(private Supabase $supabase) {}

    /**
     * Only let through users who are logged in.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->supabase->accessToken() === null) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->guest(route('login'));
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
