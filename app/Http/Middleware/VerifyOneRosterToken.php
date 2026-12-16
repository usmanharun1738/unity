<?php

namespace App\Http\Middleware;

use App\Enums\RoleName;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyOneRosterToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredToken = (string) config('services.oneroster.token', '');
        $bearer = (string) ($request->bearerToken() ?? '');

        if ($configuredToken !== '' && hash_equals($configuredToken, $bearer)) {
            return $next($request);
        }

        if ($request->user()?->hasAnyRole([RoleName::Admin->value, RoleName::DepartmentStaff->value])) {
            return $next($request);
        }

        return response()->json([
            'imsx_codeMajor' => 'failure',
            'imsx_severity' => 'error',
            'imsx_description' => 'Unauthorized OneRoster API request.',
        ], 401);
    }
}
