<?php

namespace Tests\Feature;

use App\Models\TestRun;
use App\Services\Hie\VariableStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HieTesterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'hie.base_url' => 'https://hie.test',
            'hie.terminology_base_url' => 'https://hie.test/api/v1',
            'hie.client_id' => 'test-client',
            'hie.client_secret' => 'super-secret-value',
            'cache.default' => 'array',
        ]);
    }

    private function fakeToken(): void
    {
        Http::fake([
            'hie.test/api/v1/tenants/token' => Http::response(['access_token' => 'tok_abcdefghijklmnop', 'expires_in' => 1800, 'token_type' => 'Bearer']),
        ]);
    }

    public function test_every_page_renders(): void
    {
        $this->get('/')->assertOk()->assertSee('HIE testing dashboard');
        $this->get('/workflow')->assertOk()->assertSee('Patient Search')->assertSee('SHA-12 Outpatient Consultation');
        $this->get('/variables')->assertOk();
        $this->get('/test-data')->assertOk()->assertSee('CR-2026-008686')->assertSee('PUID-0035218-8');
        $this->get('/custom')->assertOk();
        $this->get('/history')->assertOk();

        foreach (array_keys(config('hie_endpoints.areas')) as $area) {
            $this->get("/areas/$area")->assertOk();
        }
        foreach (array_keys(config('hie_endpoints.endpoints')) as $key) {
            $this->get("/endpoints/$key")->assertOk();
        }
    }

    public function test_every_catalogued_area_endpoint_exists(): void
    {
        $endpoints = config('hie_endpoints.endpoints');
        foreach (config('hie_endpoints.areas') as $area) {
            foreach ($area['endpoints'] as $key) {
                $this->assertArrayHasKey($key, $endpoints, "Area endpoint $key is missing");
            }
        }
        foreach (config('hie_endpoints.workflow') as $step) {
            foreach ($step['endpoints'] as $key) {
                $this->assertArrayHasKey($key, $endpoints, "Workflow endpoint $key is missing");
            }
        }
    }

    public function test_dashboard_reports_missing_credentials(): void
    {
        config(['hie.client_secret' => null]);

        $this->get('/')->assertOk()->assertSee('HIE_CLIENT_SECRET');
    }

    public function test_token_request_masks_secret_and_token(): void
    {
        $this->fakeToken();

        $this->post('/endpoints/auth.token')->assertRedirect();

        $run = TestRun::sole();
        $this->assertTrue($run->ok);
        $this->assertStringNotContainsString('super-secret-value', json_encode($run->request));
        $this->assertStringNotContainsString('tok_abcdefghijklmnop', $run->response_body);

        Http::assertSent(fn (Request $r) => $r->url() === 'https://hie.test/api/v1/tenants/token'
            && $r['client_id'] === 'test-client' && $r['client_secret'] === 'super-secret-value');
    }

    public function test_patient_search_sends_bearer_token_and_query(): void
    {
        $this->fakeToken();
        Http::fake(['hie.test/api/v1/patients*' => Http::response(['id' => 'CR-2026-008686'])]);

        $this->post('/endpoints/cr.patient_search', [
            'path' => '/api/v1/patients',
            'query' => ['identification_number' => '{{Patient_ID_value}}', 'identification_type' => 'National ID'],
        ])->assertRedirect();

        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'https://hie.test/api/v1/patients?')
            && str_contains($r->url(), 'identification_number=1000008686')
            && str_contains($r->url(), 'identification_type=National%20ID')
            && $r->hasHeader('Authorization', 'Bearer tok_abcdefghijklmnop'));

        $this->assertTrue(TestRun::where('endpoint_key', 'cr.patient_search')->sole()->ok);
    }

    public function test_create_visit_captures_consent_token(): void
    {
        $this->fakeToken();
        Http::fake(['hie.test/api/v1/claims/visit' => Http::response(['data' => ['authorization_code' => 'ZLXNV8CUJR']], 201)]);

        $this->post('/endpoints/visit.outpatient', [
            'path' => '/api/v1/claims/visit',
            'body' => json_encode(['patient_id' => '{{beneficiary_cr_id}}', 'otp' => '1234', 'intervention_codes' => ['{{intervention_code}}']]),
        ])->assertRedirect();

        Http::assertSent(fn (Request $r) => $r->url() === 'https://hie.test/api/v1/claims/visit'
            && $r['patient_id'] === 'CR-2026-008686' && $r['intervention_codes'] === ['SHA-12-001']);

        $this->assertSame('ZLXNV8CUJR', app(VariableStore::class)->get('consent_token'));
    }

    public function test_path_params_are_filled(): void
    {
        $this->fakeToken();
        Http::fake(['hie.test/api/v1/shr/consents/*' => Http::response(['status' => 'APPROVED', 'visit_id' => 'V-9'])]);

        $this->post('/endpoints/shr.consent.status', [
            'path' => '/api/v1/shr/consents/:shr_consent_id/status',
            'path_params' => ['shr_consent_id' => 'C-77'],
        ])->assertRedirect();

        Http::assertSent(fn (Request $r) => $r->url() === 'https://hie.test/api/v1/shr/consents/C-77/status');
        $this->assertSame('V-9', app(VariableStore::class)->get('shr_visit_id'));
    }

    public function test_multipart_sends_nested_fields_as_json_and_files(): void
    {
        $this->fakeToken();
        Http::fake(['hie.test/api/v1/claims/attachments' => Http::response(['attachment_id' => 'A-1'])]);

        $this->post('/endpoints/bill.add_attachment', [
            'path' => '/api/v1/claims/attachments',
            'body' => json_encode(['consent_token' => 'T1', 'document_type' => 'DISCHARGE_SUMMARY', 'meta' => ['a' => 1]]),
            'files' => ['file_blob' => UploadedFile::fake()->create('summary.pdf', 10, 'application/pdf')],
        ])->assertRedirect();

        Http::assertSent(function (Request $r) {
            $parts = collect($r->data())->keyBy('name');

            return $r->isMultipart()
                && $parts['consent_token']['contents'] === 'T1'
                && $parts['meta']['contents'] === '{"a":1}'
                && $parts->has('file_blob');
        });
    }

    public function test_invalid_json_body_is_rejected(): void
    {
        $this->post('/endpoints/claim.preview', ['path' => '/api/v1/claims/preview', 'body' => '{bad'])
            ->assertSessionHasErrors('body');
        $this->assertSame(0, TestRun::count());
    }

    public function test_failed_call_is_logged_as_fail(): void
    {
        $this->fakeToken();
        Http::fake(['hie.test/api/v1/patients/eligibility*' => Http::response(['message' => 'Not found'], 404)]);

        $this->post('/endpoints/elig.check', ['path' => '/api/v1/patients/eligibility', 'query' => ['identification_number' => '1']])
            ->assertRedirect();

        $run = TestRun::sole();
        $this->assertFalse($run->ok);
        $this->assertSame(404, $run->status);
        $this->get(route('endpoints.show', ['key' => 'elig.check', 'run' => $run->id]))->assertSee('FAIL')->assertSee('Not found');
    }

    public function test_using_a_test_patient_sets_variables(): void
    {
        $this->post('/test-data/use', ['type' => 'patient', 'index' => 1])->assertRedirect();

        $vars = app(VariableStore::class);
        $this->assertSame('CR-2026-008851', $vars->get('beneficiary_cr_id'));
        $this->assertSame('1000008851', $vars->get('Patient_ID_value'));
    }

    public function test_applying_a_scenario_sets_intervention(): void
    {
        $this->post('/scenarios/pmf-12-001')->assertRedirect('/workflow');
        $this->assertSame('PMF-12-001', app(VariableStore::class)->get('intervention_code'));
    }

    public function test_custom_request(): void
    {
        $this->fakeToken();
        Http::fake(['hie.test/api/v1/anything*' => Http::response(['ok' => true])]);

        $this->post('/custom', [
            'method' => 'GET', 'base' => 'hie', 'auth' => 'bearer', 'path' => '/api/v1/anything',
            'body_type' => 'none', 'extra_query' => "a=1\nb={{beneficiary_cr_id}}",
        ])->assertRedirect();

        Http::assertSent(fn (Request $r) => $r->url() === 'https://hie.test/api/v1/anything?a=1&b=CR-2026-008686');
    }

    public function test_history_export(): void
    {
        TestRun::create(['endpoint_key' => 'x', 'name' => 'X', 'method' => 'GET', 'url' => 'u', 'ok' => true, 'status' => 200]);

        $this->get('/history/export')->assertOk()->assertHeader('content-type', 'text/csv; charset=utf-8');
    }
}
