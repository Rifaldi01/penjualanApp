<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerifyRentalIntegrationKey
{
    public function handle(Request $request, Closure $next)
    {
        $expected = (string) config('services.rental_integration.shared_secret');
        $provided = (string) $request->header('X-Integration-Key');

        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            return response()->json(['message' => 'Unauthorized integration request.'], 401);
        }

        return $next($request);
    }
}
