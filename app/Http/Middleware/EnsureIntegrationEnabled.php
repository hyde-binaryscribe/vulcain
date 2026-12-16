<?php

namespace App\Http\Middleware;

use App\Support\Integrations;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Répond 404 si aucune des intégrations demandées n'est active.
 * Usage : ->middleware('integration:telematics') ou 'integration:itineris,intra_chatel'
 * (la route est ouverte dès qu'une des intégrations listées est active).
 */
class EnsureIntegrationEnabled
{
    public function handle(Request $request, Closure $next, string ...$names): Response
    {
        foreach ($names as $name) {
            if (Integrations::enabled($name)) {
                return $next($request);
            }
        }

        abort(404);
    }
}
