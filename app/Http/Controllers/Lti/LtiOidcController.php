<?php

namespace App\Http\Controllers\Lti;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\LtiNonce;
use App\Models\LtiTool;
use App\Models\User;
use App\Services\Lti\LtiKeyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class LtiOidcController extends Controller
{
    public function __construct(
        private readonly LtiKeyService $keyService,
    ) {}

    /**
     * Public JWKS endpoint (/.well-known/jwks.json) for external LTI 1.3 tools.
     */
    public function jwks(): JsonResponse
    {
        return response()
            ->json($this->keyService->getJwks())
            ->header('Cache-Control', 'public, max-age=3600');
    }

    /**
     * Step 1 of LTI 1.3 OIDC Third-Party Initiated Login.
     */
    public function initiateLogin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'string'],
            'login_hint' => ['required', 'string'],
            'target_link_uri' => ['required', 'url'],
            'lti_message_hint' => ['nullable', 'string'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
        ]);

        $tool = LtiTool::query()
            ->where('client_id', $validated['client_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $state = Str::random(40);
        $nonce = Str::random(40);

        LtiNonce::query()->create([
            'nonce' => $nonce,
            'state' => $state,
            'lti_tool_id' => $tool->id,
            'user_id' => auth()->id() ?? (is_numeric($validated['login_hint']) ? (int) $validated['login_hint'] : null),
            'course_id' => $validated['course_id'] ?? null,
            'expires_at' => now()->addMinutes(5),
        ]);

        $query = http_build_query([
            'iss' => config('app.url'),
            'login_hint' => $validated['login_hint'],
            'target_link_uri' => $validated['target_link_uri'],
            'client_id' => $tool->client_id,
            'lti_deployment_id' => $tool->deployment_id,
            'lti_message_hint' => $validated['lti_message_hint'] ?? null,
            'state' => $state,
            'nonce' => $nonce,
        ]);

        $separator = str_contains($tool->oidc_login_url, '?') ? '&' : '?';

        return redirect()->away($tool->oidc_login_url.$separator.$query);
    }

    /**
     * Step 2: Validate OIDC state/nonce and issue signed LTI 1.3 ResourceLink ID Token.
     */
    public function authorizeLaunch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'state' => ['required', 'string'],
            'nonce' => ['required', 'string'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
        ]);

        $nonceRecord = LtiNonce::query()
            ->where('state', $validated['state'])
            ->where('nonce', $validated['nonce'])
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->with('tool')
            ->firstOrFail();

        $nonceRecord->update(['consumed_at' => now()]);

        $tool = $nonceRecord->tool;
        $user = auth()->user() ?? ($nonceRecord->user_id ? User::query()->find($nonceRecord->user_id) : null);
        $courseId = $validated['course_id'] ?? $nonceRecord->course_id;
        $course = $courseId ? Course::query()->find($courseId) : null;

        $ltiRoles = $this->resolveLtiRoles($user);
        $now = time();

        $payload = [
            'iss' => config('app.url'),
            'sub' => (string) ($user?->id ?? 'anonymous'),
            'aud' => $tool->client_id,
            'iat' => $now,
            'exp' => $now + 300,
            'nonce' => $nonceRecord->nonce,
            'name' => $user?->name,
            'email' => $user?->email,
            'https://purl.imsglobal.org/spec/lti/claim/message_type' => 'LtiResourceLinkRequest',
            'https://purl.imsglobal.org/spec/lti/claim/version' => '1.3.0',
            'https://purl.imsglobal.org/spec/lti/claim/deployment_id' => $tool->deployment_id,
            'https://purl.imsglobal.org/spec/lti/claim/target_link_uri' => $tool->launch_url,
            'https://purl.imsglobal.org/spec/lti/claim/roles' => $ltiRoles,
            'https://purl.imsglobal.org/spec/lti/claim/resource_link' => [
                'id' => (string) ($course?->id ?? $tool->id),
                'title' => $course?->title ?? $tool->name,
            ],
        ];

        if ($course) {
            $payload['https://purl.imsglobal.org/spec/lti/claim/context'] = [
                'id' => (string) $course->id,
                'label' => $course->code,
                'title' => $course->title,
                'type' => ['http://purl.imsglobal.org/vocab/lis/v2/course#CourseOffering'],
            ];

            $payload['https://purl.imsglobal.org/spec/lti-ags/claim/endpoint'] = [
                'scope' => [
                    'https://purl.imsglobal.org/spec/lti-ags/scope/lineitem',
                    'https://purl.imsglobal.org/spec/lti-ags/scope/result.readonly',
                    'https://purl.imsglobal.org/spec/lti-ags/scope/score',
                ],
                'lineitems' => route('lti.ags.lineitems.index', ['course' => $course->id]),
            ];

            $payload['https://purl.imsglobal.org/spec/lti-nrps/claim/namesroleservice'] = [
                'context_memberships_url' => route('lti.nrps.memberships', ['course' => $course->id]),
                'service_versions' => ['2.0'],
            ];
        }

        $idToken = $this->keyService->signJwt($payload);

        return response()->json([
            'id_token' => $idToken,
            'state' => $nonceRecord->state,
            'launch_url' => $tool->launch_url,
        ]);
    }

    /**
     * OAuth 2.0 Client Credentials token endpoint for LTI Advantage Services (AGS & NRPS).
     */
    public function issueServiceToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'grant_type' => ['required', 'in:client_credentials'],
            'client_assertion_type' => ['required', 'in:urn:ietf:params:oauth:client-assertion-type:jwt-bearer'],
            'client_assertion' => ['required', 'string'],
            'scope' => ['nullable', 'string'],
        ]);

        // Decode unverified payload to identify client_id (sub/iss) before verifying signature
        $parts = explode('.', $validated['client_assertion']);
        if (count($parts) !== 3) {
            return response()->json(['error' => 'invalid_client', 'error_description' => 'Malformed assertion JWT.'], 401);
        }

        try {
            $claims = json_decode($this->keyService->base64UrlDecode($parts[1]), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return response()->json(['error' => 'invalid_client'], 401);
        }

        $clientId = $claims['sub'] ?? $claims['iss'] ?? null;
        $tool = $clientId
            ? LtiTool::query()->where('client_id', $clientId)->where('is_active', true)->first()
            : null;

        if (! $tool || ! $tool->public_key) {
            return response()->json(['error' => 'invalid_client'], 401);
        }

        try {
            $this->keyService->verifyJwt($validated['client_assertion'], $tool->public_key);
        } catch (Throwable $exception) {
            return response()->json([
                'error' => 'invalid_client',
                'error_description' => $exception->getMessage(),
            ], 401);
        }

        $requestedScopes = array_values(array_filter(explode(' ', (string) ($validated['scope'] ?? ''))));
        $allowedScopes = $tool->scopes ?? [
            'https://purl.imsglobal.org/spec/lti-ags/scope/lineitem',
            'https://purl.imsglobal.org/spec/lti-ags/scope/score',
            'https://purl.imsglobal.org/spec/lti-ags/scope/result.readonly',
            'https://purl.imsglobal.org/spec/lti-nrps/scope/contextmembership.readonly',
        ];
        $grantedScopes = $requestedScopes !== []
            ? array_values(array_intersect($requestedScopes, $allowedScopes))
            : $allowedScopes;

        $now = time();
        $accessToken = $this->keyService->signJwt([
            'iss' => config('app.url'),
            'sub' => $tool->client_id,
            'lti_tool_id' => $tool->id,
            'scope' => implode(' ', $grantedScopes),
            'iat' => $now,
            'exp' => $now + 3600,
        ]);

        return response()->json([
            'access_token' => $accessToken,
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'scope' => implode(' ', $grantedScopes),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function resolveLtiRoles(?User $user): array
    {
        if (! $user) {
            return ['http://purl.imsglobal.org/vocab/lis/v2/membership#Learner'];
        }

        if ($user->hasAnyRole([RoleName::Admin->value, RoleName::DepartmentStaff->value])) {
            return ['http://purl.imsglobal.org/vocab/lis/v2/institution/person#Administrator'];
        }

        if ($user->hasRole(RoleName::Faculty->value)) {
            return ['http://purl.imsglobal.org/vocab/lis/v2/membership#Instructor'];
        }

        return ['http://purl.imsglobal.org/vocab/lis/v2/membership#Learner'];
    }
}
