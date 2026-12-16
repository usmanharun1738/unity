<?php

namespace Tests\Feature\Interoperability;

use App\Enums\RoleName;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\FacultyProfile;
use App\Models\Grade;
use App\Models\LtiPlatformKey;
use App\Models\LtiTool;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\User;
use App\Services\Lti\LtiKeyService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class SprintBlockCTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
    }

    /**
     * @return array{tool: LtiTool, private_key: string}
     */
    private function createRegisteredLtiTool(): array
    {
        $res = openssl_pkey_new([
            'digest_alg' => 'sha256',
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        openssl_pkey_export($res, $privateKey);
        $details = openssl_pkey_get_details($res);

        $tool = LtiTool::query()->create([
            'name' => 'Turnitin External Grader',
            'client_id' => 'turnitin-client-001',
            'deployment_id' => 'deploy-1',
            'oidc_login_url' => 'https://tool.example.com/oidc',
            'launch_url' => 'https://tool.example.com/launch',
            'public_key' => $details['key'],
            'scopes' => [
                'https://purl.imsglobal.org/spec/lti-ags/scope/lineitem',
                'https://purl.imsglobal.org/spec/lti-ags/scope/score',
                'https://purl.imsglobal.org/spec/lti-ags/scope/result.readonly',
                'https://purl.imsglobal.org/spec/lti-nrps/scope/contextmembership.readonly',
            ],
            'is_active' => true,
        ]);

        return ['tool' => $tool, 'private_key' => $privateKey];
    }

    private function signToolAssertion(LtiTool $tool, string $privateKey): string
    {
        $keyService = app(LtiKeyService::class);
        $header = $keyService->base64UrlEncode((string) json_encode(['typ' => 'JWT', 'alg' => 'RS256']));
        $payload = $keyService->base64UrlEncode((string) json_encode([
            'iss' => $tool->client_id,
            'sub' => $tool->client_id,
            'aud' => route('lti.oauth.token'),
            'iat' => time(),
            'exp' => time() + 60,
            'jti' => uniqid('jti_', true),
        ]));

        openssl_sign("{$header}.{$payload}", $sig, openssl_pkey_get_private($privateKey), OPENSSL_ALGO_SHA256);

        return "{$header}.{$payload}.".$keyService->base64UrlEncode($sig);
    }

    private function obtainLtiAccessToken(LtiTool $tool, string $privateKey): string
    {
        $response = $this->postJson(route('lti.oauth.token'), [
            'grant_type' => 'client_credentials',
            'client_assertion_type' => 'urn:ietf:params:oauth:client-assertion-type:jwt-bearer',
            'client_assertion' => $this->signToolAssertion($tool, $privateKey),
        ]);

        $response->assertOk()->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'scope']);

        return (string) $response->json('access_token');
    }

    public function test_c1_jwks_endpoint_and_oidc_login_launch_flow(): void
    {
        ['tool' => $tool] = $this->createRegisteredLtiTool();
        $course = Course::factory()->create(['code' => 'CS101']);
        $student = User::factory()->create();
        $student->assignRole(RoleName::Student->value);

        // 1. JWKS endpoint returns RS256 JWK
        $this->getJson(route('lti.jwks'))
            ->assertOk()
            ->assertJsonStructure([
                'keys' => [
                    ['kty', 'alg', 'use', 'kid', 'n', 'e'],
                ],
            ]);

        // 2. OIDC login initiation redirects to tool OIDC endpoint with state & nonce
        $loginResponse = $this->actingAs($student)->get(route('lti.oidc.login', [
            'client_id' => $tool->client_id,
            'login_hint' => (string) $student->id,
            'target_link_uri' => $tool->launch_url,
            'course_id' => $course->id,
        ]));

        $loginResponse->assertRedirect();
        $location = (string) $loginResponse->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertArrayHasKey('state', $query);
        $this->assertArrayHasKey('nonce', $query);

        // 3. Authorize launch returns signed RS256 ID token
        $launchResponse = $this->actingAs($student)->postJson(route('lti.launch'), [
            'state' => $query['state'],
            'nonce' => $query['nonce'],
            'course_id' => $course->id,
        ]);

        $launchResponse->assertOk()->assertJsonStructure(['id_token', 'state', 'launch_url']);

        $platformKey = LtiPlatformKey::query()->where('is_active', true)->firstOrFail();
        $claims = app(LtiKeyService::class)->verifyJwt(
            (string) $launchResponse->json('id_token'),
            $platformKey->public_key,
        );

        $this->assertSame('1.3.0', $claims['https://purl.imsglobal.org/spec/lti/claim/version']);
        $this->assertSame($tool->client_id, $claims['aud']);
        $this->assertSame((string) $course->id, $claims['https://purl.imsglobal.org/spec/lti/claim/context']['id']);

        // 4. Replay of same nonce/state is rejected
        $this->actingAs($student)->postJson(route('lti.launch'), [
            'state' => $query['state'],
            'nonce' => $query['nonce'],
        ])->assertNotFound();
    }

    public function test_c2_lti_ags_v2_lineitems_score_sync_and_results(): void
    {
        ['tool' => $tool, 'private_key' => $privateKey] = $this->createRegisteredLtiTool();
        $token = $this->obtainLtiAccessToken($tool, $privateKey);

        $course = Course::factory()->create();
        $assignment = Assignment::factory()->create(['course_id' => $course->id, 'max_score' => 100]);
        $student = User::factory()->create();
        $student->assignRole(RoleName::Student->value);
        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'enrolled',
        ]);

        // 1. Create line item
        $createResponse = $this->withToken($token)->postJson(route('lti.ags.lineitems.store', $course), [
            'label' => 'External Lab 1',
            'scoreMaximum' => 50,
            'resourceId' => 'lab-01',
            'assignmentId' => $assignment->id,
        ]);

        $createResponse->assertCreated()->assertJsonFragment(['label' => 'External Lab 1']);
        $lineItemId = (int) basename((string) $createResponse->json('id'));

        // 2. List line items
        $this->withToken($token)
            ->getJson(route('lti.ags.lineitems.index', $course))
            ->assertOk()
            ->assertJsonCount(1);

        // 3. Sync score (45 / 50 => 90.0%)
        $this->withToken($token)->postJson(
            route('lti.ags.scores.store', ['course' => $course->id, 'lineItem' => $lineItemId]),
            [
                'userId' => (string) $student->id,
                'scoreGiven' => 45,
                'scoreMaximum' => 50,
                'activityProgress' => 'Completed',
                'gradingProgress' => 'FullyGraded',
                'comment' => 'Auto-graded by external lab',
            ],
        )->assertOk()->assertJsonFragment(['normalizedScore' => 90]);

        $grade = Grade::query()->where('course_id', $course->id)->where('user_id', $student->id)->firstOrFail();
        $this->assertSame('90.00', (string) $grade->assignment_score);

        // 4. Fetch results
        $this->withToken($token)
            ->getJson(route('lti.ags.results.index', ['course' => $course->id, 'lineItem' => $lineItemId]))
            ->assertOk()
            ->assertJsonFragment(['userId' => (string) $student->id, 'resultScore' => 45]);
    }

    public function test_c3_lti_nrps_v2_memberships_sync(): void
    {
        ['tool' => $tool, 'private_key' => $privateKey] = $this->createRegisteredLtiTool();
        $token = $this->obtainLtiAccessToken($tool, $privateKey);

        $department = Department::factory()->create();
        $instructor = User::factory()->create(['name' => 'Prof. Ada']);
        $instructor->assignRole(RoleName::Faculty->value);
        $facultyProfile = FacultyProfile::factory()->create([
            'user_id' => $instructor->id,
            'department_id' => $department->id,
        ]);

        $course = Course::factory()->create([
            'department_id' => $department->id,
            'faculty_profile_id' => $facultyProfile->id,
            'code' => 'CS301',
        ]);

        $student = User::factory()->create(['name' => 'Learner Bob']);
        $student->assignRole(RoleName::Student->value);
        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'enrolled',
        ]);

        $this->withToken($token)
            ->getJson(route('lti.nrps.memberships', $course))
            ->assertOk()
            ->assertJsonPath('context.label', 'CS301')
            ->assertJsonCount(2, 'members');

        // Filter by Learner role
        $this->withToken($token)
            ->getJson(route('lti.nrps.memberships', [
                'course' => $course->id,
                'role' => 'http://purl.imsglobal.org/vocab/lis/v2/membership#Learner',
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'members')
            ->assertJsonPath('members.0.name', 'Learner Bob');
    }

    public function test_c4_oneroster_v1p2_rest_endpoints(): void
    {
        Config::set('services.oneroster.token', 'oneroster-secret-token');

        $department = Department::factory()->create(['code' => 'CS', 'name' => 'Computer Science']);
        $subject = Subject::factory()->create(['department_id' => $department->id, 'code' => 'CS101']);
        $course = Course::factory()->create(['department_id' => $department->id, 'subject_id' => $subject->id, 'code' => 'CS101']);
        $student = User::factory()->create();
        $student->assignRole(RoleName::Student->value);
        StudentProfile::factory()->create(['user_id' => $student->id, 'department_id' => $department->id]);
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id, 'status' => 'enrolled']);

        // Unauthenticated fails
        $this->getJson(route('oneroster.orgs'))->assertUnauthorized();

        // Authenticated OneRoster endpoints succeed
        $this->withToken('oneroster-secret-token')
            ->getJson(route('oneroster.orgs'))
            ->assertOk()
            ->assertJsonPath('orgs.0.identifier', 'CS');

        $this->withToken('oneroster-secret-token')
            ->getJson(route('oneroster.courses'))
            ->assertOk()
            ->assertJsonPath('courses.0.courseCode', 'CS101');

        $this->withToken('oneroster-secret-token')
            ->getJson(route('oneroster.classes'))
            ->assertOk()
            ->assertJsonCount(1, 'classes');

        $this->withToken('oneroster-secret-token')
            ->getJson(route('oneroster.users'))
            ->assertOk()
            ->assertJsonCount(2, 'users');

        $this->withToken('oneroster-secret-token')
            ->getJson(route('oneroster.enrollments'))
            ->assertOk()
            ->assertJsonCount(1, 'enrollments');
    }
}
