<?php

$baseUrl = rtrim((string) env('HIE_BASE_URL', ''), '/');

return [

    /*
    |--------------------------------------------------------------------------
    | AfyaConnect HIE connection
    |--------------------------------------------------------------------------
    |
    | All values come from .env so that sandbox credentials never end up in
    | the repository. See .env.example for the full list.
    |
    */

    'base_url' => $baseUrl,

    'client_id' => env('HIE_CLIENT_ID'),

    'client_secret' => env('HIE_CLIENT_SECRET'),

    'token_path' => env('HIE_TOKEN_PATH', '/api/v1/tenants/token'),

    // Used by the Terminology "TS Master Data" endpoints ({{base_url}} in Postman).
    'terminology_base_url' => rtrim((string) env('HIE_TERMINOLOGY_BASE_URL', ''), '/')
        ?: ($baseUrl !== '' ? $baseUrl.'/api/v1' : ''),

    // National Product Catalogue (NPC) facade.
    'npc_base_url' => rtrim((string) env('HIE_NPC_BASE_URL', 'https://ilm-dev.dha.go.ke/adapter/facade/hie/api/v1'), '/'),

    'timeout' => (int) env('HIE_TIMEOUT', 60),

    'verify_ssl' => filter_var(env('HIE_VERIFY_SSL', true), FILTER_VALIDATE_BOOL),

    // Seconds to subtract from expires_in so we refresh the token early.
    'token_leeway' => 60,

    /*
    |--------------------------------------------------------------------------
    | Default test variables
    |--------------------------------------------------------------------------
    |
    | These pre-fill the {{placeholders}} used by the request templates in
    | config/hie_endpoints.php. Every value can be changed from the
    | "Variables" page; responses also update some of them automatically
    | (for example consent_token after a visit is created).
    |
    */

    'default_variables' => [
        'facility_fr_code' => env('HIE_FACILITY_FR_CODE', ''),
        'facility_id_type' => 'FR Code',
        'provider_email' => env('HIE_PROVIDER_EMAIL', ''),
        'agent_national_id' => env('HIE_BIOMETRIC_AGENT_ID', ''),
        'work_station_id' => env('HIE_BIOMETRIC_WORKSTATION_ID', ''),
        'ekyc_provider_id' => env('HIE_EKYC_PROVIDER_ID', ''),

        // Patient (from the test IDs in the testing areas document)
        'Patient_ID_type' => 'National ID',
        'Patient_ID_value' => '1000008686',
        'beneficiary_cr_id' => 'CR-2026-008686',
        'principal_member_cr_id' => 'CR-2026-008686',
        'principal_cr_id' => 'CR-2026-008686',
        'beneficiary_contact_id' => '',
        'policy_number' => '',

        // Practitioner (from the test doctors in the testing areas document)
        'practitioner_id_type' => 'National ID',
        'practitioner_id_number' => '80000781',
        'practitioner_regulator' => 'KMPDC',
        'doctor_identification_number' => '80000781',

        // Visit / claim
        'service_type' => 'OUTPATIENT',
        'intervention_code' => 'SHA-12-001',
        'sub_benefit_code' => '',
        'OTP' => '',
        'discharge_otp' => '',
        'consent_token' => '',
        'auth_guid' => '',
        'invoice_number' => '',
        'provider_claim_no' => '',
        'line_guid' => '',
        'attachment_id' => '',

        // Shared Health Records
        'shr_consent_id' => '',
        'shr_otp' => '',
        'shr_otp_record' => '',
        'shr_visit_id' => '',
        'shr_consent_token' => '',
        'shr_practitioner_id' => 'PUID-0035218-8',

        // Terminology
        'catalog' => '',
        'code_system' => 'ICD-11',
        'value_set' => '',
        'code' => '',
        'concept_id' => '',
    ],

    /*
    |--------------------------------------------------------------------------
    | Automatic capture from responses
    |--------------------------------------------------------------------------
    |
    | After a successful call, the first value found in the JSON response for
    | any of these keys (searched at any depth) is saved into the variable.
    | Keys are tried in order.
    |
    */

    'capture' => [
        'consent_token' => ['authorization_code', 'consent_token'],
        'auth_guid' => ['auth_guid'],
        'shr_consent_id' => ['consent_id'],
        'shr_otp_record' => ['otp_record'],
        'shr_visit_id' => ['visit_id'],
        'line_guid' => ['line_guid'],
        'attachment_id' => ['attachment_id'],
        'provider_claim_no' => ['provider_claim_no'],
    ],

    // Endpoints whose responses carry an SHR consent token rather than a claim one.
    'shr_token_endpoints' => ['shr.consent.verify', 'shr.consent.refresh', 'shr.consent.status'],
];
