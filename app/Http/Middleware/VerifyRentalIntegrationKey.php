<?php

namespace App\Http\Middleware;

use App\Models\IntegrationPartner;
use Closure;
use Illuminate\Http\Request;

class VerifyRentalIntegrationKey
{
    public function handle(Request $request, Closure $next)
    {
        $provided = trim((string) $request->header('X-Integration-Key'));

        if ($provided === '') {
            return response()->json(['message' => 'Unauthorized integration request.'], 401);
        }

        $partner = IntegrationPartner::query()
            ->where('api_key_hash', hash('sha256', $provided))
            ->where('is_active', true)
            ->first();

        // Temporary compatibility for existing installations using the shared .env key.
        if (!$partner) {
            $legacy = (string) config('services.rental_integration.shared_secret');
            if ($legacy === '' || !hash_equals($legacy, $provided)) {
                return response()->json(['message' => 'Unauthorized integration request.'], 401);
            }
        } else {
            $request->attributes->set('integration_partner', $partner);
            $partner->forceFill(['last_connected_at' => now()])->save();
        }

        return $next($request);
    }
}
