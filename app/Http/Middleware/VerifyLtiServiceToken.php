<?php

namespace App\Http\Middleware;

use App\Models\LtiTool;
use App\Services\Lti\LtiKeyService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class VerifyLtiServiceToken
{
    public function __construct(
        private readonly LtiKeyService $keyService,
    ) {}

    public function handle(Request $request, Closure $next, ?string $requiredScope = null): Response
    {
        $token = $request->bearerToken();
        if (! $token) {
            return response()->json(['error' => 'unauthorized'], 401);
        }

        $key = $this->keyService->ensureActiveKey();

        try {
            $payload = $this->keyService->verifyJwt($token, $key->public_key);
        } catch (Throwable) {
            return response()->json(['error' => 'invalid_token'], 401);
        }

        $toolId = $payload['lti_tool_id'] ?? null;
        $tool = $toolId ? LtiTool::query()->whereKey($toolId)->where('is_active', true)->first() : null;

        if (! $tool) {
            return response()->json(['error' => 'invalid_token'], 401);
        }

        if ($requiredScope !== null) {
            $scopes = explode(' ', (string) ($payload['scope'] ?? ''));
            if (! in_array($requiredScope, $scopes, true)) {
                return response()->json(['error' => 'insufficient_scope'], 403);
            }
        }

        $request->attributes->set('lti_tool', $tool);

        return $next($request);
    }
}
