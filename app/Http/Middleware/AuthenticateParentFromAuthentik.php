<?php

namespace App\Http\Middleware;

use App\Models\HouseholdParent;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs in the Parent that Authentik names in the request headers.
 *
 * Trusting a request header is only safe because `web` listens on the
 * internal Docker network alone and every request reaches it through Traefik's
 * Authentik forward-auth, which overwrites these headers (ADR 0002). Anything
 * that can reach `web` around Traefik can claim to be any parent.
 */
class AuthenticateParentFromAuthentik
{
    public function handle(Request $request, Closure $next): Response
    {
        $username = $request->header(config('auth.trusted_header'));

        if (blank($username) && app()->isLocal()) {
            $username = config('auth.dev_parent');
        }

        abort_if(blank($username), Response::HTTP_UNAUTHORIZED);

        $parent = HouseholdParent::firstOrCreate(
            ['username' => $username],
            [
                'name' => $request->header('X-authentik-name') ?: $username,
                'email' => $request->header('X-authentik-email') ?: null,
            ],
        );

        Auth::setUser($parent);

        return $next($request);
    }
}
