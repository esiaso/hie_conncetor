<?php

/*
|--------------------------------------------------------------------------
| HIE endpoint catalogue
|--------------------------------------------------------------------------
|
| Built from the "HIE TESTING AREAS" document and the published AfyaConnect
| HIE Integrations UAT Postman collection. Each endpoint drives one test
| screen in the app.
|
| Endpoint keys:
|   name, method, path       Path params are written as :name
|   base                     hie (default) | terminology | npc
|   auth                     bearer (default) | none
|   query                    [param => default]
|   body_type                none | json | multipart | form
|   body                     PHP array, sent as JSON (json) or as fields
|                            (multipart / form). Nested arrays in multipart
|                            are JSON-encoded, as the HIE expects.
|   files                    multipart file fields
|   headers                  extra headers [name => default]
|   options                  [field => [choices]] shown as hints
|   unverified               true when the path is not in the published
|                            Postman docs and must be confirmed with DHA
|
| Values may use {{variable}} placeholders, filled from the Variables page.
|
*/

$doctor = [
    'identification_number' => '{{practitioner_id_number}}',
    'identification_type' => '{{practitioner_id_type}}',
    'regulation_body' => '{{practitioner_regulator}}',
    'intervention_code' => '{{intervention_code}}',
    'is_primary' => true,
];

$preauthBase = [
    'consent_token' => '{{consent_token}}',
    'intervention_code' => '{{intervention_code}}',
    'service_start' => '2026-12-04T09:00:00+03:00',
    'service_end' => '2026-12-04T10:00:00+03:00',
    'items' => [['unit_price' => '500.00']],
    'diagnoses' => [['consent_token' => '{{consent_token}}', 'icd_code' => 'CA07.0']],
    'doctors' => [$doctor],
    'attachments' => [['document_title' => 'Lab Results', 'document_type' => 'LAB_TESTS', 'file_field_name' => 'attachments_0_file_blob']],
    'provider_notification_email' => '{{provider_email}}',
];

$idTypes = ['National ID', 'Alien ID', 'Refugee ID', 'Birth Certificate', 'Mandate Number', 'Temporary Dependant ID', 'CR ID'];
$practitionerIdTypes = ['National ID', 'registration_number', 'Alien ID', 'Refugee ID', 'PUID'];
$regulators = ['KMPDC', 'PPB', 'NCK', 'COC'];
$serviceTypes = ['OUTPATIENT', 'INPATIENT', 'EMERGENCY', 'CAPITATION'];

return [

    /*
    |----------------------------------------------------------------------
    | Testing areas (from the HIE TESTING AREAS document)
    |----------------------------------------------------------------------
    */
    'areas' => [

        'access' => [
            'title' => 'AfyaConnect IL Access',
            'description' => 'Confirm the sandbox credentials work and that a token can be issued.',
            'tests' => ['Sandbox Credentials', 'APIs and HIE Test Data Access'],
            'endpoints' => ['auth.token'],
        ],

        'registries' => [
            'title' => 'HIE Registries Consumption',
            'description' => 'Facility Registry, Health Care Worker Registry and Client Registry lookups and registration.',
            'tests' => [
                'Facility Registry (License status, SHA contracts (POMSF, MWALIMU))',
                'Health Care Worker Registry (Onboarding, Validity, Specialization, PUID)',
                'CR - New Client Registration',
                'CR Lookup Consent',
                'CR - Beneficiary Registration (Dependents)',
                'CR - Existing Client Linkage (Existing in the HMIS)',
                'CR - Multiple Identifier Support (CRID, National ID, Birth Certificate)',
            ],
            'endpoints' => [
                'fr.facility_search',
                'hwr.professional_search',
                'cr.patient_search',
                'cr.patient_contacts',
                'cr.register_client',
                'cr.register_beneficiary',
                'cr.next_of_kin',
            ],
        ],

        'consent' => [
            'title' => 'Consent Services',
            'description' => 'Visit consent through biometrics or OTP, and OTP whitelisting when biometrics fail.',
            'tests' => ['Biometrics Consent', 'OTP Consent', 'OTP Whitelisting'],
            'endpoints' => [
                'consent.send_otp',
                'consent.authorize_otp',
                'consent.authorize_biometrics',
                'consent.get_authorization',
                'consent.cancel_authorization',
                'consent.otp_discharge',
                'consent.whitelist_create',
                'consent.whitelist_get',
            ],
        ],

        'terminology' => [
            'title' => 'Terminology Services',
            'description' => 'Look up and validate clinical codes: ICD-11, health products, LOINC and ICHI.',
            'tests' => [
                'Diagnosis (ICD-11)',
                'Health Products & Pharmaceuticals (HPT)',
                'Lab Diagnostics (LOINC)',
                'Imaging Diagnostics (LOINC)',
                'Health Procedures (ICHI)',
            ],
            'endpoints' => [
                'ts.icd11_search',
                'ts.concept_mapping',
                'ts.lab_loinc',
                'ts.imaging_loinc',
                'ts.ichi',
                'ts.typeahead',
                'ts.metadata',
                'ts.catalogs',
                'ts.catalog',
                'ts.catalog_validate',
                'ts.code_systems',
                'ts.code_system',
                'ts.code_system_versions',
                'ts.value_sets',
                'ts.value_set',
                'ts.value_set_expand',
                'ts.value_set_validate',
                'ts.concepts',
                'ts.concept_roots',
                'ts.concept_children',
                'ts.lookup',
                'ts.validate_code',
                'npc.generic_concept',
                'npc.product',
                'npc.unit',
                'npc.form',
                'npc.route',
                'npc.catalog',
            ],
        ],

        'shr' => [
            'title' => 'Shared Health Records',
            'description' => 'SHR consent (self, dependant, emergency), publishing FHIR bundles and fetching records.',
            'tests' => ['Self-Consent', 'Dependant Consent', 'Emergency Consent', 'Publish Records', 'Fetch Records'],
            'endpoints' => [
                'shr.consent.request',
                'shr.consent.verify',
                'shr.consent.status',
                'shr.consent.resend',
                'shr.consent.refresh',
                'shr.consent.close',
                'shr.bundle.submit',
                'shr.records.fetch',
                'shr.labels',
            ],
        ],

        'claims' => [
            'title' => 'E-Claims (PHC Outpatient & Maternity)',
            'description' => 'Eligibility, starting a claim, interventions, billing, submission and resubmission.',
            'tests' => ['Eligibility & Coverage', 'Start Claim Process', 'Intervention Management', 'Billing', 'Claim Submission'],
            'endpoints' => [
                'elig.check',
                'elig.sub_benefits',
                'elig.interventions',
                'elig.utilization',
                'elig.pomsf_balance',
                'elig.bed_occupancy',
                'visit.outpatient',
                'visit.inpatient',
                'int.add',
                'int.switch',
                'int.retire',
                'int.restore',
                'preauth.preview',
                'preauth.normal',
                'preauth.optical',
                'preauth.cancel',
                'doctor.consent_request',
                'bill.add_line',
                'bill.add_line_combined',
                'bill.edit_line',
                'bill.remove_line',
                'bill.add_diagnosis',
                'bill.remove_diagnosis',
                'bill.add_attachment',
                'bill.remove_attachment',
                'bill.pmf_tariff',
                'bill.set_cover',
                'claim.preview',
                'claim.preview_payer',
                'claim.submit',
                'claim.discharge',
                'claim.close',
                'claim.resubmit',
                'emergency.protocols',
                'emergency.create_identified',
                'emergency.create_unidentified',
                'emergency.add_protocol',
                'emergency.add_doctor',
            ],
        ],
    ],

    /*
    |----------------------------------------------------------------------
    | Integration scenarios
    |----------------------------------------------------------------------
    | Presets for the "Integration Scenarios" testing area. Applying one sets
    | the variables listed and opens the workflow.
    */
    'scenarios' => [
        'sha-12' => [
            'title' => 'SHA-12 Outpatient Consultation',
            'description' => 'PHC outpatient consultation claim.',
            'variables' => ['intervention_code' => 'SHA-12-001', 'service_type' => 'OUTPATIENT'],
        ],
        'sha-8' => [
            'title' => 'SHA-8 Maternity',
            'description' => 'Maternity claim. Set the exact SHA-08 intervention code from Intervention Coverage before starting.',
            'variables' => ['intervention_code' => 'SHA-08-001', 'service_type' => 'OUTPATIENT'],
        ],
        'sha-5-001' => [
            'title' => 'SHA-5-001 Optical (<18 Years)',
            'description' => 'Optical services for a patient under 18. Needs an optical preauth before billing.',
            'variables' => ['intervention_code' => 'SHA-05-001', 'service_type' => 'OUTPATIENT'],
        ],
        'pmf-12-001' => [
            'title' => 'PMF-12-001 Sample Claim',
            'description' => 'POMSF (public officers) claim. Run PMF Tariff Resolution and POMSF balance first.',
            'variables' => ['intervention_code' => 'PMF-12-001', 'service_type' => 'OUTPATIENT'],
        ],
    ],

    /*
    |----------------------------------------------------------------------
    | Sample Afya Connect Claims & SHR workflow (15 steps)
    |----------------------------------------------------------------------
    */
    'workflow' => [
        ['title' => 'Patient Search', 'text' => 'Search and match the patient in the Client Registry. Get consent before saving the record to your system (the SHR consent can be reused).', 'endpoints' => ['cr.patient_search', 'cr.patient_contacts']],
        ['title' => 'SHR Consent', 'text' => 'Confirm consent before accessing SHR data. Test all three types: self, dependant or minor, and emergency.', 'endpoints' => ['shr.consent.request', 'shr.consent.verify', 'shr.consent.status']],
        ['title' => 'Eligibility Check', 'text' => 'Verify coverage, entitlement and benefits.', 'endpoints' => ['elig.check', 'elig.sub_benefits', 'elig.interventions']],
        ['title' => 'Select Intervention', 'text' => 'Choose the consultation, procedure, lab, pharmacy or other service to provide. Set intervention_code on the Variables page.', 'endpoints' => ['elig.interventions', 'elig.utilization']],
        ['title' => 'Visit Consent', 'text' => 'Capture consent for treatment with biometrics or OTP.', 'endpoints' => ['consent.send_otp', 'consent.authorize_otp', 'consent.authorize_biometrics', 'visit.outpatient']],
        ['title' => 'Fetch Existing SHR Data', 'text' => 'Retrieve previous encounters, diagnoses and medications.', 'endpoints' => ['shr.records.fetch']],
        ['title' => 'Collect SHR Clinical Data', 'text' => 'Capture encounter, observations, diagnoses, procedures and medications as FHIR resources, using terminology codes.', 'endpoints' => ['ts.icd11_search', 'ts.typeahead']],
        ['title' => 'Intervention Management', 'text' => 'Add, switch, retire or restore interventions on the claim.', 'endpoints' => ['int.add', 'int.switch', 'int.retire', 'int.restore']],
        ['title' => 'Post Bill Items', 'text' => 'Generate billable line items and diagnoses.', 'endpoints' => ['bill.add_line', 'bill.add_line_combined', 'bill.add_diagnosis']],
        ['title' => 'Add Claim Attachments', 'text' => 'Attach referrals, reports and other evidence.', 'endpoints' => ['bill.add_attachment']],
        ['title' => 'Finalize Claims', 'text' => 'Review diagnoses, lines, interventions and attachments.', 'endpoints' => ['claim.preview']],
        ['title' => 'Submit Claim', 'text' => 'Submit the finalized claim for adjudication.', 'endpoints' => ['claim.submit', 'claim.discharge']],
        ['title' => 'Submit SHR', 'text' => 'Publish the encounter to the Shared Health Record, then close the SHR visit.', 'endpoints' => ['shr.bundle.submit', 'shr.consent.close']],
        ['title' => 'Claims Monitoring', 'text' => 'Track claim progress and responses.', 'endpoints' => ['claim.preview_payer', 'consent.get_authorization'], 'link' => 'history'],
        ['title' => 'Claims Resubmission', 'text' => 'Correct and resubmit claims that were sent back or failed.', 'endpoints' => ['bill.edit_line', 'claim.resubmit']],
    ],

    /*
    |----------------------------------------------------------------------
    | Test data (from the HIE TESTING AREAS document)
    |----------------------------------------------------------------------
    */
    'test_data' => [
        'doctors' => [
            ['national_id' => '80000781', 'puid' => 'PUID-0035218-8', 'registration' => 'T-80000781', 'regulator' => 'KMPDC'],
            ['national_id' => '80000782', 'puid' => 'PUID-0035221-2', 'registration' => 'T-80000782', 'regulator' => 'KMPDC'],
            ['national_id' => '80000783', 'puid' => 'PUID-0035224-6', 'registration' => 'T-80000783', 'regulator' => 'KMPDC'],
            ['national_id' => '80000784', 'puid' => 'PUID-0035228-7', 'registration' => 'T-80000784', 'regulator' => 'KMPDC'],
            ['national_id' => '80000785', 'puid' => 'PUID-0035231-1', 'registration' => '80000785', 'regulator' => 'PPB'],
            ['national_id' => '80000786', 'puid' => 'PUID-0035234-5', 'registration' => '80000786', 'regulator' => 'PPB'],
            ['national_id' => '80000787', 'puid' => 'PUID-0035237-8', 'registration' => '80000787', 'regulator' => 'PPB'],
            ['national_id' => '80000788', 'puid' => 'PUID-0035240-2', 'registration' => '80000788', 'regulator' => 'PPB'],
        ],
        'patients' => [
            ['id_type' => 'National ID', 'id' => '1000008686', 'cr_id' => 'CR-2026-008686', 'name' => 'LILIAN', 'gender' => 'Male', 'schemes' => 'UHC, SHIF, POMSF'],
            ['id_type' => 'National ID', 'id' => '1000008851', 'cr_id' => 'CR-2026-008851', 'name' => 'KEVIN', 'gender' => 'Male', 'schemes' => 'UHC, SHIF, POMSF'],
            ['id_type' => 'National ID', 'id' => '1000009034', 'cr_id' => 'CR-2026-009034', 'name' => 'GRACE', 'gender' => 'Male', 'schemes' => 'UHC, SHIF, POMSF'],
            ['id_type' => 'National ID', 'id' => '1000009154', 'cr_id' => 'CR-2026-009154', 'name' => 'LILIAN', 'gender' => 'Female', 'schemes' => 'UHC, SHIF, POMSF'],
            ['id_type' => 'National ID', 'id' => '1000009232', 'cr_id' => 'CR-2026-009232', 'name' => 'JOYCE', 'gender' => 'Male', 'schemes' => 'UHC, SHIF, POMSF'],
            ['id_type' => 'National ID', 'id' => '1000002602', 'cr_id' => 'CR-2026-002602', 'name' => 'JOSEPH', 'gender' => 'Female', 'schemes' => 'UHC, SHIF'],
            ['id_type' => 'National ID', 'id' => '1000002608', 'cr_id' => 'CR-2026-002608', 'name' => 'JOSEPH', 'gender' => 'Female', 'schemes' => 'UHC, SHIF'],
            ['id_type' => 'National ID', 'id' => '1000002617', 'cr_id' => 'CR-2026-002617', 'name' => 'KEVIN', 'gender' => 'Male', 'schemes' => 'UHC, SHIF'],
            ['id_type' => 'National ID', 'id' => '1000002619', 'cr_id' => 'CR-2026-002619', 'name' => 'BRIAN', 'gender' => 'Female', 'schemes' => 'UHC, SHIF'],
            ['id_type' => 'National ID', 'id' => '1000002623', 'cr_id' => 'CR-2026-002623', 'name' => 'ROSE', 'gender' => 'Male', 'schemes' => 'UHC, SHIF'],
            ['id_type' => 'National ID', 'id' => '1000002626', 'cr_id' => 'CR-2026-002626', 'name' => 'ESTHER', 'gender' => 'Female', 'schemes' => 'UHC, SHIF'],
        ],
    ],

    /*
    |----------------------------------------------------------------------
    | Endpoints
    |----------------------------------------------------------------------
    */
    'endpoints' => [

        // ---------------- Access ----------------
        'auth.token' => [
            'name' => 'Get Access Token',
            'method' => 'POST',
            'path' => '/api/v1/tenants/token',
            'auth' => 'none',
            'body_type' => 'form',
            'body' => ['client_id' => '{{env:HIE_CLIENT_ID}}', 'client_secret' => '{{env:HIE_CLIENT_SECRET}}'],
            'description' => 'Exchanges HIE_CLIENT_ID and HIE_CLIENT_SECRET from .env for a bearer token. The secret is never shown or stored.',
        ],

        // ---------------- Registries ----------------
        'fr.facility_search' => [
            'name' => 'Facility Registry: Facility Search',
            'method' => 'GET',
            'path' => '/api/v1/facilities/search',
            'query' => ['identifier' => '{{facility_fr_code}}', 'identifier-type' => '{{facility_id_type}}'],
            'options' => ['identifier-type' => ['FR Code', 'Registration Number', 'KMHFL Code', 'SHA Code']],
            'description' => 'Check license status and SHA contracts (POMSF, MWALIMU) in the response.',
        ],
        'hwr.professional_search' => [
            'name' => 'Health Worker Registry: Professional Search',
            'method' => 'GET',
            'path' => '/api/v1/professionals',
            'query' => ['identification_number' => '{{practitioner_id_number}}', 'identification_type' => '{{practitioner_id_type}}', 'regulator' => '{{practitioner_regulator}}'],
            'options' => ['identification_type' => $practitionerIdTypes, 'regulator' => $regulators],
            'description' => 'Check onboarding, license validity, specialization and PUID for a test doctor.',
        ],
        'cr.patient_search' => [
            'name' => 'Client Registry: Patient Search',
            'method' => 'GET',
            'path' => '/api/v1/patients',
            'query' => ['identification_number' => '{{Patient_ID_value}}', 'identification_type' => '{{Patient_ID_type}}'],
            'options' => ['identification_type' => $idTypes],
            'description' => 'CR lookup. Repeat with each identifier type (CR ID, National ID, Birth Certificate) to test multiple identifier support, and use the result to link an existing HMIS client.',
        ],
        'cr.patient_contacts' => [
            'name' => 'Client Registry: Patient Contacts',
            'method' => 'GET',
            'path' => '/api/v1/patients/contacts',
            'query' => ['patient_id' => '{{beneficiary_cr_id}}'],
            'description' => 'Contacts the OTP can be sent to. Use an id from here as beneficiary_contact_id.',
        ],
        'cr.register_client' => [
            'name' => 'Client Registry: New Client Registration',
            'method' => 'POST',
            'path' => '/api/v1/patients',
            'unverified' => true,
            'body_type' => 'json',
            'body' => [
                'identification_type' => 'National ID',
                'identification_number' => '',
                'first_name' => '',
                'middle_name' => '',
                'last_name' => '',
                'gender' => 'Female',
                'date_of_birth' => '1990-01-01',
                'phone' => '',
                'facility_fr_code' => '{{facility_fr_code}}',
            ],
            'description' => 'Not in the published Postman docs. Confirm the path and body with DHA, then edit them here before sending.',
        ],
        'cr.register_beneficiary' => [
            'name' => 'Client Registry: Beneficiary (Dependant) Registration',
            'method' => 'POST',
            'path' => '/api/v1/patients/dependants',
            'unverified' => true,
            'body_type' => 'json',
            'body' => [
                'principal_cr_id' => '{{principal_cr_id}}',
                'relationship' => 'CHILD',
                'identification_type' => 'Birth Certificate',
                'identification_number' => '',
                'first_name' => '',
                'last_name' => '',
                'gender' => 'Female',
                'date_of_birth' => '2020-01-01',
            ],
            'description' => 'Not in the published Postman docs. Confirm the path and body with DHA, then edit them here before sending.',
        ],
        'cr.next_of_kin' => [
            'name' => 'Add Next of Kin Contact',
            'method' => 'POST',
            'path' => '/api/v1/patients/next-of-kin/contacts',
            'body_type' => 'json',
            'body' => [
                'consent_token' => '{{consent_token}}',
                'contact_value' => '',
                'next_of_kin_full_name' => '',
                'next_of_kin_id_number' => '',
                'next_of_kin_id_number_type' => 'National ID',
            ],
        ],

        // ---------------- Consent ----------------
        'consent.send_otp' => [
            'name' => 'OTP Consent: Send OTP',
            'method' => 'POST',
            'path' => '/api/v1/claims/otp',
            'body_type' => 'json',
            'body' => ['intervention_codes' => ['{{intervention_code}}'], 'patient_id' => '{{beneficiary_cr_id}}', 'beneficiary_contact_id' => '{{beneficiary_contact_id}}'],
            'description' => 'Sends an OTP to the patient. beneficiary_contact_id is optional.',
        ],
        'consent.authorize_otp' => [
            'name' => 'OTP Consent: Create Authorization',
            'method' => 'POST',
            'path' => '/api/v1/claims/authorize',
            'body_type' => 'json',
            'body' => ['patient_id' => '{{beneficiary_cr_id}}', 'service_type' => '{{service_type}}', 'otp' => '{{OTP}}', 'interventions' => ['{{intervention_code}}']],
            'options' => ['service_type' => $serviceTypes],
        ],
        'consent.authorize_biometrics' => [
            'name' => 'Biometrics Consent: Create Authorization',
            'method' => 'POST',
            'path' => '/api/v1/claims/authorize',
            'body_type' => 'json',
            'body' => [
                'agent_id' => '{{agent_national_id}}',
                'authorizing_device_os' => 'windows',
                'ekyc_provider_id' => '{{ekyc_provider_id}}',
                'factors' => ['SHA'],
                'interventions' => ['{{intervention_code}}'],
                'is_biometrics_discharge_authorization' => false,
                'is_emergency' => false,
                'is_integration' => true,
                'patient_id' => '{{beneficiary_cr_id}}',
                'provider' => '{{facility_fr_code}}',
                'service_type' => '{{service_type}}',
                'work_station_id' => '{{work_station_id}}',
            ],
            'description' => 'factors: "SHA" (eKYC through the SHA portal) or "fingerprint" (under-18 flow). Needs a biometrics agent and workstation registered on the hardware server.',
        ],
        'consent.get_authorization' => [
            'name' => 'Get Authorization',
            'method' => 'GET',
            'path' => '/api/v1/claims/authorizations',
            'query' => ['token' => '{{consent_token}}'],
        ],
        'consent.cancel_authorization' => [
            'name' => 'Cancel Pending Authorization',
            'method' => 'POST',
            'path' => '/api/v1/claims/authorizations/:consent_token/reject',
        ],
        'consent.otp_discharge' => [
            'name' => 'Send OTP for Discharge',
            'method' => 'POST',
            'path' => '/api/v1/claims/otp/discharge',
            'body_type' => 'json',
            'body' => ['consent_token' => '{{consent_token}}', 'patient_id' => '{{beneficiary_cr_id}}'],
        ],
        'consent.whitelist_create' => [
            'name' => 'OTP Whitelisting: Create Request',
            'method' => 'POST',
            'path' => '/api/v1/patients/otp-whitelists',
            'body_type' => 'multipart',
            'body' => [
                'reason_type' => 'BIOMETRIC_FAILURE',
                'reason' => 'Biometric checks failed',
                'beneficiary_cr_id' => '{{beneficiary_cr_id}}',
                'attachments' => [['document_title' => 'Support doc', 'document_type' => 'SUPPORT_DOCUMENT', 'file_field_name' => 'attachments_file_blob']],
                'biometric_attempts' => '10',
                'facility_fr_code' => '{{facility_fr_code}}',
            ],
            'files' => ['attachments_file_blob'],
            'description' => 'Asks for a patient to be allowed OTP consent after biometrics fail.',
        ],
        'consent.whitelist_get' => [
            'name' => 'OTP Whitelisting: Get Requests',
            'method' => 'GET',
            'path' => '/api/v1/patients/otp-whitelists/callback',
            'query' => ['beneficiary_cr_id' => '{{beneficiary_cr_id}}', 'facility_fr_code' => '{{facility_fr_code}}'],
        ],

        // ---------------- Terminology ----------------
        'ts.icd11_search' => [
            'name' => 'Diagnosis (ICD-11): Search Concept',
            'method' => 'GET',
            'path' => '/api/v1/clinical/concepts',
            'query' => ['owner' => 'WHO', 'source' => 'ICD-11', 'search' => 'malaria', 'limit' => '10', 'offset' => '0'],
        ],
        'ts.concept_mapping' => [
            'name' => 'Diagnosis (ICD-11): Concept Mapping',
            'method' => 'GET',
            'path' => '/api/v1/clinical/concepts/mappings',
            'query' => ['owner' => 'WHO', 'source' => 'ICD-11', 'from_concept' => 'XA8EC5', 'map_type' => 'has-child'],
        ],
        'ts.lab_loinc' => [
            'name' => 'Lab Diagnostics (LOINC): Search Concept',
            'method' => 'GET',
            'path' => '/api/v1/clinical/concepts',
            'query' => ['owner' => 'Regenstrief', 'source' => 'LOINC', 'search' => 'hemoglobin', 'limit' => '10', 'offset' => '0'],
            'description' => 'The owner and source for LOINC are not in the published docs. If this returns nothing, list code systems under TS Master Data and use the LOINC short code.',
        ],
        'ts.imaging_loinc' => [
            'name' => 'Imaging Diagnostics (LOINC): Search Concept',
            'method' => 'GET',
            'path' => '/api/v1/clinical/concepts',
            'query' => ['owner' => 'Regenstrief', 'source' => 'LOINC', 'search' => 'chest x-ray', 'limit' => '10', 'offset' => '0'],
            'description' => 'Same caveat as Lab Diagnostics about owner and source.',
        ],
        'ts.ichi' => [
            'name' => 'Health Procedures (ICHI): Search Concept',
            'method' => 'GET',
            'path' => '/api/v1/clinical/concepts',
            'query' => ['owner' => 'WHO', 'source' => 'ICHI', 'search' => 'appendectomy', 'limit' => '10', 'offset' => '0'],
        ],
        'ts.typeahead' => ['name' => 'TS: Typeahead Search', 'method' => 'GET', 'base' => 'terminology', 'path' => '/terminology/search/typeahead', 'query' => ['q' => 'malaria']],
        'ts.metadata' => ['name' => 'TS: Capability Statement', 'method' => 'GET', 'base' => 'terminology', 'auth' => 'none', 'path' => '/terminology/metadata'],
        'ts.catalogs' => ['name' => 'TS: List Catalogs', 'method' => 'GET', 'base' => 'terminology', 'auth' => 'none', 'path' => '/terminology/catalogs'],
        'ts.catalog' => ['name' => 'TS: Read One Catalog', 'method' => 'GET', 'base' => 'terminology', 'auth' => 'none', 'path' => '/terminology/catalogs/:catalog'],
        'ts.catalog_validate' => ['name' => 'TS: Validate Code Against Catalog', 'method' => 'GET', 'base' => 'terminology', 'auth' => 'none', 'path' => '/terminology/catalogs/:catalog/validate-code', 'query' => ['code' => 'National ID']],
        'ts.code_systems' => ['name' => 'TS: List Code Systems', 'method' => 'GET', 'base' => 'terminology', 'path' => '/terminology/code-systems', 'query' => ['page_size' => '20']],
        'ts.code_system' => ['name' => 'TS: Read One Code System', 'method' => 'GET', 'base' => 'terminology', 'path' => '/terminology/code-systems/:code_system'],
        'ts.code_system_versions' => ['name' => 'TS: Code System Versions', 'method' => 'GET', 'base' => 'terminology', 'path' => '/terminology/code-systems/:code_system/versions'],
        'ts.value_sets' => ['name' => 'TS: List Value Sets', 'method' => 'GET', 'base' => 'terminology', 'path' => '/terminology/value-sets', 'query' => ['page_size' => '20', 'view' => 'fhir']],
        'ts.value_set' => ['name' => 'TS: Read One Value Set', 'method' => 'GET', 'base' => 'terminology', 'path' => '/terminology/value-sets/:value_set'],
        'ts.value_set_expand' => ['name' => 'TS: Expand Value Set', 'method' => 'GET', 'base' => 'terminology', 'path' => '/terminology/value-sets/:value_set/expansion', 'query' => ['page_size' => '10', 'view' => 'fhir']],
        'ts.value_set_validate' => ['name' => 'TS: Validate Against Value Set', 'method' => 'GET', 'base' => 'terminology', 'path' => '/terminology/value-sets/:value_set/validate-code', 'query' => ['code' => '{{code}}']],
        'ts.concepts' => ['name' => 'TS: List Concepts', 'method' => 'GET', 'base' => 'terminology', 'path' => '/terminology/concepts', 'query' => ['system' => '{{code_system}}', 'version' => 'serving', 'search' => '', 'page_size' => '10', 'view' => 'fhir']],
        'ts.concept_roots' => ['name' => 'TS: Root Concepts', 'method' => 'GET', 'base' => 'terminology', 'path' => '/terminology/concepts/roots', 'query' => ['system' => '{{code_system}}', 'version' => 'serving', 'page_size' => '50']],
        'ts.concept_children' => ['name' => 'TS: Concept Children', 'method' => 'GET', 'base' => 'terminology', 'path' => '/terminology/concepts/:concept_id/children', 'query' => ['page_size' => '50', 'system' => '{{code_system}}']],
        'ts.lookup' => ['name' => 'TS: Look Up a Code', 'method' => 'GET', 'base' => 'terminology', 'path' => '/terminology/code-systems/:code_system/lookup', 'query' => ['code' => '{{code}}', 'view' => 'fhir']],
        'ts.validate_code' => ['name' => 'TS: Validate a Code', 'method' => 'GET', 'base' => 'terminology', 'path' => '/terminology/code-systems/:code_system/validate-code', 'query' => ['code' => '{{code}}', 'view' => 'fhir']],
        'npc.generic_concept' => ['name' => 'HPT (NPC): Generic Concepts', 'method' => 'GET', 'base' => 'npc', 'path' => '/terminology-service/generic-concept', 'query' => ['page' => '1', 'limit' => '50']],
        'npc.product' => ['name' => 'HPT (NPC): Products', 'method' => 'GET', 'base' => 'npc', 'path' => '/terminology-service/product', 'query' => ['generic_concept_code' => 'GE10002']],
        'npc.unit' => ['name' => 'HPT (NPC): Units of Measure', 'method' => 'GET', 'base' => 'npc', 'path' => '/terminology-service/unit', 'query' => ['search' => 'tablet']],
        'npc.form' => ['name' => 'HPT (NPC): Dosage Forms', 'method' => 'GET', 'base' => 'npc', 'path' => '/terminology-service/form', 'query' => ['search' => 'Aerosol']],
        'npc.route' => ['name' => 'HPT (NPC): Routes of Administration', 'method' => 'GET', 'base' => 'npc', 'path' => '/terminology-service/route', 'query' => ['search' => 'Dental']],
        'npc.catalog' => ['name' => 'HPT (NPC): Catalogue', 'method' => 'GET', 'base' => 'npc', 'path' => '/terminology-service/catalog', 'query' => ['page' => '1', 'limit' => '10']],

        // ---------------- Shared Health Records ----------------
        'shr.consent.request' => [
            'name' => 'SHR Consent: Request Consent',
            'method' => 'POST',
            'path' => '/api/v1/shr/consents',
            'body_type' => 'json',
            'body' => ['cr_id' => '{{beneficiary_cr_id}}', 'facility_id' => '{{facility_fr_code}}', 'requested_by' => 'Registration Clerk', 'visit_type' => 'OP'],
            'options' => ['visit_type' => ['OP', 'IP']],
            'description' => 'Self consent: use the patient\'s own CR ID. Dependant consent: use the dependant\'s CR ID (the OTP goes to the guardian). Emergency consent: test with the emergency claim flow. Returns consent_id and otp_record, which are saved automatically.',
        ],
        'shr.consent.verify' => [
            'name' => 'SHR Consent: Verify OTP',
            'method' => 'POST',
            'path' => '/api/v1/shr/consents/:shr_consent_id/verify',
            'body_type' => 'json',
            'body' => ['otp' => '{{shr_otp}}', 'otp_record' => '{{shr_otp_record}}'],
            'description' => 'Opens a visit and returns the per-visit consent token (saved as shr_consent_token).',
        ],
        'shr.consent.status' => ['name' => 'SHR Consent: Poll Status', 'method' => 'GET', 'path' => '/api/v1/shr/consents/:shr_consent_id/status'],
        'shr.consent.resend' => ['name' => 'SHR Consent: Resend OTP', 'method' => 'POST', 'path' => '/api/v1/shr/consents/:shr_consent_id/resend-otp'],
        'shr.consent.refresh' => ['name' => 'SHR Visit: Refresh Consent', 'method' => 'POST', 'path' => '/api/v1/shr/visits/:shr_visit_id/refresh'],
        'shr.consent.close' => ['name' => 'SHR Visit: Close Visit', 'method' => 'POST', 'path' => '/api/v1/shr/visits/:shr_visit_id/close'],
        'shr.bundle.submit' => [
            'name' => 'SHR Records: Publish FHIR Bundle',
            'method' => 'POST',
            'path' => '/api/v1/shr/bundles',
            'headers' => ['X-Consent-Token' => '{{shr_consent_token}}', 'X-HIE-Callback' => ''],
            'body_type' => 'json',
            'body' => [
                'resourceType' => 'Bundle',
                'type' => 'collection',
                'entry' => [
                    ['resource' => [
                        'resourceType' => 'Encounter',
                        'id' => 'enc-1',
                        'status' => 'finished',
                        'class' => ['system' => 'http://terminology.hl7.org/CodeSystem/v3-ActCode', 'code' => 'AMB'],
                        'subject' => ['reference' => 'Patient/{{beneficiary_cr_id}}'],
                        'episodeOfCare' => [['reference' => 'EpisodeOfCare/{{shr_visit_id}}']],
                    ]],
                    ['resource' => [
                        'resourceType' => 'Condition',
                        'id' => 'cond-1',
                        'code' => ['coding' => [['system' => 'http://id.who.int/icd/release/11/mms', 'code' => '1F44', 'display' => 'Malaria']]],
                        'subject' => ['reference' => 'Patient/{{beneficiary_cr_id}}'],
                        'encounter' => ['reference' => 'Encounter/enc-1'],
                    ]],
                ],
            ],
            'description' => 'The Encounter must reference the visit\'s EpisodeOfCare and every clinical resource must reference that Encounter. Content is validated upstream by DHA.',
        ],
        'shr.records.fetch' => [
            'name' => 'SHR Records: Fetch Patient Records',
            'method' => 'GET',
            'path' => '/api/v1/shr/patient-records',
            'headers' => ['X-Consent-Token' => '{{shr_consent_token}}'],
            'query' => ['cr_id' => '{{beneficiary_cr_id}}', 'practitioner_id' => '{{shr_practitioner_id}}', 'resources' => 'Observation,Condition'],
        ],
        'shr.labels' => [
            'name' => 'SHR: Resource Security Labels',
            'method' => 'GET',
            'path' => '/api/v1/shr/resource-labels',
            'query' => ['resource_name' => 'Condition', 'code' => ''],
            'description' => 'Give at least one of resource_name or code.',
        ],

        // ---------------- Eligibility ----------------
        'elig.check' => [
            'name' => 'Eligibility: SHA Eligibility Check',
            'method' => 'GET',
            'path' => '/api/v1/patients/eligibility',
            'query' => ['identification_number' => '{{Patient_ID_value}}', 'identification_type' => '{{Patient_ID_type}}'],
            'options' => ['identification_type' => $idTypes],
        ],
        'elig.sub_benefits' => ['name' => 'Eligibility: Sub-benefits Coverage', 'method' => 'GET', 'path' => '/api/v1/patients/sub-benefits', 'query' => ['patient_id' => '{{beneficiary_cr_id}}']],
        'elig.interventions' => ['name' => 'Eligibility: Intervention Coverage', 'method' => 'GET', 'path' => '/api/v1/patients/benefits/interventions', 'query' => ['patient_id' => '{{beneficiary_cr_id}}', 'sub_benefit_code' => '{{sub_benefit_code}}']],
        'elig.utilization' => ['name' => 'Eligibility: Benefit Utilization', 'method' => 'GET', 'path' => '/api/v1/patients/benefits/utilization', 'query' => ['patient_id' => '{{beneficiary_cr_id}}', 'intervention_code' => '{{intervention_code}}']],
        'elig.pomsf_balance' => ['name' => 'Eligibility: POMSF Balance', 'method' => 'GET', 'path' => '/api/v1/patients/pomsf-balances', 'query' => ['patient_id' => '{{beneficiary_cr_id}}', 'policy_year' => '2026', 'principal_member_number' => '{{principal_member_cr_id}}']],
        'elig.bed_occupancy' => ['name' => 'Facility Bed Occupancy', 'method' => 'GET', 'path' => '/api/v1/facilities/:facility_fr_code/beds/occupancy'],

        // ---------------- Start visit ----------------
        'visit.outpatient' => [
            'name' => 'Start Claim: Create Virtual Claim (Outpatient)',
            'method' => 'POST',
            'path' => '/api/v1/claims/visit',
            'body_type' => 'json',
            'body' => [
                'intervention_codes' => ['{{intervention_code}}'],
                'otp' => '{{OTP}}',
                'patient_id' => '{{beneficiary_cr_id}}',
                'service_type' => '{{service_type}}',
                'practitioner_identification_number' => '{{practitioner_id_number}}',
                'practitioner_identification_type' => '{{practitioner_id_type}}',
                'practitioner_regulation_body' => '{{practitioner_regulator}}',
            ],
            'description' => 'For a biometrics visit, replace "otp" with "auth_guid": "{{auth_guid}}". The authorization_code in the response is saved as consent_token.',
        ],
        'visit.inpatient' => [
            'name' => 'Start Claim: Create Virtual Claim (Inpatient)',
            'method' => 'POST',
            'path' => '/api/v1/claims/visit',
            'body_type' => 'json',
            'body' => ['intervention_codes' => ['{{intervention_code}}'], 'otp' => '{{OTP}}', 'patient_id' => '{{beneficiary_cr_id}}', 'service_type' => 'INPATIENT'],
        ],

        // ---------------- Interventions ----------------
        'int.add' => ['name' => 'Intervention: Add', 'method' => 'POST', 'path' => '/api/v1/claims/interventions', 'body_type' => 'json', 'body' => ['consent_token' => '{{consent_token}}', 'intervention_code' => '{{intervention_code}}']],
        'int.switch' => ['name' => 'Intervention: Switch', 'method' => 'POST', 'path' => '/api/v1/claims/interventions/switch', 'body_type' => 'json', 'body' => ['consent_token' => '{{consent_token}}', 'existing_intervention_code' => '{{intervention_code}}', 'new_intervention_code' => 'SHA-18-004', 'retain_bill_items' => false]],
        'int.retire' => ['name' => 'Intervention: Retire', 'method' => 'POST', 'path' => '/api/v1/claims/interventions/retire', 'body_type' => 'json', 'body' => ['consent_token' => '{{consent_token}}', 'intervention_code' => '{{intervention_code}}']],
        'int.restore' => ['name' => 'Intervention: Restore', 'method' => 'POST', 'path' => '/api/v1/claims/interventions/restore', 'body_type' => 'json', 'body' => ['consent_token' => '{{consent_token}}', 'intervention_code' => '{{intervention_code}}']],

        // ---------------- Preauth ----------------
        'preauth.preview' => ['name' => 'Preauth: Preview', 'method' => 'GET', 'path' => '/api/v1/preauths', 'query' => ['consent_token' => '{{consent_token}}']],
        'preauth.normal' => ['name' => 'Preauth: Create Normal Preauth', 'method' => 'POST', 'path' => '/api/v1/preauths', 'body_type' => 'multipart', 'body' => $preauthBase, 'files' => ['attachments_0_file_blob']],
        'preauth.optical' => [
            'name' => 'Preauth: Create Optical Preauth (SHA-05-001)',
            'method' => 'POST',
            'path' => '/api/v1/preauths',
            'body_type' => 'multipart',
            'body' => array_merge($preauthBase, [
                'intervention_code' => 'SHA-05-001',
                'necessity_of_service' => 'To help patient see clearly',
                'lens_prescription' => 'FRAMES_LENSES',
                'lens_amount' => '10000',
                'eye_examination_amount' => '2000',
                'frame_amount' => '10000',
                'new_or_replacement' => 'NEW',
            ]),
            'files' => ['attachments_0_file_blob'],
        ],
        'preauth.cancel' => ['name' => 'Preauth: Cancel', 'method' => 'POST', 'path' => '/api/v1/preauths/cancel', 'body_type' => 'json', 'body' => ['consent_token' => '{{consent_token}}', 'intervention_code' => '{{intervention_code}}']],
        'doctor.consent_request' => ['name' => 'Request Doctor Consent', 'method' => 'POST', 'path' => '/api/v1/claims/doctor-consent', 'body_type' => 'json', 'body' => ['identification_number' => '{{doctor_identification_number}}', 'request_type' => 'PREAUTH_DOCTOR_APPROVAL_REQUEST', 'consent_token' => '{{consent_token}}', 'intervention_code' => '{{intervention_code}}']],

        // ---------------- Billing ----------------
        'bill.add_line' => [
            'name' => 'Billing: Add Claim Line',
            'method' => 'POST',
            'path' => '/api/v1/claims/lines',
            'body_type' => 'json',
            'body' => ['consent_token' => '{{consent_token}}', 'intervention_code' => '{{intervention_code}}', 'service_name' => 'Basic consultation', 'service_identifier' => 'C/123', 'unit_price' => '200', 'quantity' => '1'],
        ],
        'bill.add_line_combined' => [
            'name' => 'Billing: Add Combined Billing Details',
            'method' => 'POST',
            'path' => '/api/v1/claims/lines',
            'body_type' => 'multipart',
            'body' => [
                'consent_token' => '{{consent_token}}',
                'intervention_code' => '{{intervention_code}}',
                'charge_date' => '2026-12-04T09:30:00+03:00',
                'service_name' => 'Basic consultation',
                'service_identifier' => 'CON/234',
                'unit_price' => '100',
                'quantity' => '1',
                'scheme_name' => 'UHC',
                'diagnoses' => ['QB95.Z'],
                'attachments' => [['document_title' => 'Final Bill', 'document_type' => 'FINAL_BILL', 'file_field_name' => 'attachments_0_file_blob']],
                'practitioner_identification_number' => '{{practitioner_id_number}}',
                'practitioner_identification_type' => '{{practitioner_id_type}}',
                'practitioner_regulation_body' => '{{practitioner_regulator}}',
            ],
            'files' => ['attachments_0_file_blob'],
            'description' => 'Line, diagnoses, doctor and attachment in one call.',
        ],
        'bill.edit_line' => ['name' => 'Billing: Edit Claim Line', 'method' => 'PATCH', 'path' => '/api/v1/claims/lines/edit', 'body_type' => 'json', 'body' => ['claim_line_id' => '{{line_guid}}', 'quantity' => 1, 'scheme_code' => '', 'unit_price' => '200']],
        'bill.remove_line' => ['name' => 'Billing: Remove Claim Line', 'method' => 'PATCH', 'path' => '/api/v1/claims/lines', 'body_type' => 'json', 'body' => ['consent_token' => '{{consent_token}}', 'line_guid' => '{{line_guid}}']],
        'bill.add_diagnosis' => ['name' => 'Billing: Add Claim Diagnosis', 'method' => 'POST', 'path' => '/api/v1/claims/diagnoses', 'body_type' => 'json', 'body' => ['consent_token' => '{{consent_token}}', 'icd_code' => '1F44', 'intervention_code' => '{{intervention_code}}']],
        'bill.remove_diagnosis' => ['name' => 'Billing: Remove Claim Diagnosis', 'method' => 'PATCH', 'path' => '/api/v1/claims/diagnoses', 'body_type' => 'json', 'body' => ['consent_token' => '{{consent_token}}', 'icd_code' => '1F44', 'intervention_code' => '{{intervention_code}}']],
        'bill.add_attachment' => [
            'name' => 'Claim Attachments: Add Attachment',
            'method' => 'POST',
            'path' => '/api/v1/claims/attachments',
            'body_type' => 'multipart',
            'body' => ['consent_token' => '{{consent_token}}', 'document_type' => 'DISCHARGE_SUMMARY', 'intervention_code' => '{{intervention_code}}'],
            'files' => ['file_blob'],
            'options' => ['document_type' => ['DISCHARGE_SUMMARY', 'LAB_TESTS', 'INVOICE', 'FINAL_BILL', 'REFERRAL', 'SUPPORT_DOCUMENT']],
        ],
        'bill.remove_attachment' => ['name' => 'Claim Attachments: Remove Attachment', 'method' => 'PATCH', 'path' => '/api/v1/claims/attachments', 'body_type' => 'json', 'body' => ['attachment_id' => '{{attachment_id}}', 'consent_token' => '{{consent_token}}', 'intervention_code' => '{{intervention_code}}']],
        'bill.pmf_tariff' => [
            'name' => 'PMF Tariff Resolution',
            'method' => 'POST',
            'path' => '/api/v1/benefits/pmf-tariffs/resolve',
            'body_type' => 'json',
            'body' => ['fr_code' => '{{facility_fr_code}}', 'intervention_codes' => ['PMF-12-001'], 'hcw_identifier_type' => '{{practitioner_id_type}}', 'hcw_identifier' => '{{practitioner_id_number}}', 'hcw_regulator' => '{{practitioner_regulator}}'],
        ],
        'bill.set_cover' => ['name' => 'Set Effective Coverage', 'method' => 'POST', 'path' => '/api/v1/authorizations/covers', 'body_type' => 'json', 'body' => ['principal_cr_id' => '{{principal_cr_id}}', 'consent_token' => '{{consent_token}}', 'policy_number' => '{{policy_number}}']],

        // ---------------- Claim dispatch ----------------
        'claim.preview' => ['name' => 'Finalize: Preview Provider Claim', 'method' => 'POST', 'path' => '/api/v1/claims/preview', 'body_type' => 'json', 'body' => ['consent_token' => '{{consent_token}}']],
        'claim.preview_payer' => ['name' => 'Monitoring: Preview Payer Claim', 'method' => 'GET', 'path' => '/api/v1/claims/preview/payer', 'query' => ['provider_claim_no' => '{{invoice_number}}']],
        'claim.submit' => [
            'name' => 'Submit Outpatient Claim',
            'method' => 'POST',
            'path' => '/api/v1/claims/submit',
            'body_type' => 'json',
            'body' => ['consent_token' => '{{consent_token}}', 'invoice_number' => '{{invoice_number}}', 'discharge_status' => 'FULL', 'discharge_reason' => 'RECOVERED', 'notes' => ''],
            'description' => 'PHC claims need no discharge OTP. For other claims add "otp": "{{discharge_otp}}".',
        ],
        'claim.discharge' => [
            'name' => 'Discharge Inpatient',
            'method' => 'POST',
            'path' => '/api/v1/claims/discharge',
            'body_type' => 'json',
            'body' => ['consent_token' => '{{consent_token}}', 'discharge_date' => '2026-12-04T17:00:00+03:00', 'discharge_status' => 'FULL', 'discharge_reason' => 'RECOVERED', 'invoice_number' => '{{invoice_number}}', 'otp' => '{{discharge_otp}}'],
        ],
        'claim.close' => [
            'name' => 'Close (Cancel) Claim',
            'method' => 'POST',
            'path' => '/api/v1/claims/close',
            'body_type' => 'json',
            'body' => ['cancel_reason_text' => 'Test claim', 'cancel_reason_type' => 'OTHER_REASONS', 'consent_token' => '{{consent_token}}'],
            'options' => ['cancel_reason_type' => ['WRONG_PATIENT', 'NO_SERVICE_GIVEN', 'WRONG_BENEFIT', 'EXPIRED_VISIT', 'EXHAUSTED_BENEFIT', 'TIME_BARRED', 'OTHER_REASONS']],
        ],
        'claim.resubmit' => ['name' => 'Resubmit Claim', 'method' => 'POST', 'path' => '/api/v1/claims/resubmit', 'body_type' => 'json', 'body' => ['consent_token' => '{{consent_token}}']],

        // ---------------- Emergency ----------------
        'emergency.protocols' => ['name' => 'Emergency: Get Protocols', 'method' => 'GET', 'path' => '/api/v1/claims/emergency/protocols', 'query' => ['active' => 'true', 'intervention_code' => 'SHA-01-007']],
        'emergency.create_identified' => [
            'name' => 'Emergency: Create Claim (Identified Patient)',
            'method' => 'POST',
            'path' => '/api/v1/claims/emergency',
            'body_type' => 'json',
            'body' => ['interventions' => ['SHA-01-007'], 'mode_of_arrival' => 'WALK-IN', 'brought_by' => 'RELATIVE', 'reference_number' => 'REF/1/2026', 'beneficiary_cr_id' => '{{beneficiary_cr_id}}', 'identification_number' => '{{practitioner_id_number}}', 'identification_type' => '{{practitioner_id_type}}', 'regulation_body' => '{{practitioner_regulator}}', 'notes' => 'Emergency consent test'],
        ],
        'emergency.create_unidentified' => [
            'name' => 'Emergency: Create Claim (Unidentified Patient)',
            'method' => 'POST',
            'path' => '/api/v1/claims/emergency',
            'body_type' => 'json',
            'body' => ['interventions' => ['SHA-01-007'], 'mode_of_arrival' => 'AMBULANCE', 'brought_by' => 'SAMARITAN', 'reference_number' => 'REF/2/2026', 'identification_number' => '{{practitioner_id_number}}', 'identification_type' => '{{practitioner_id_type}}', 'regulation_body' => '{{practitioner_regulator}}', 'notes' => 'Unidentified patient'],
        ],
        'emergency.add_protocol' => ['name' => 'Emergency: Add Protocol Line', 'method' => 'POST', 'path' => '/api/v1/claims/emergency/protocols', 'body_type' => 'json', 'body' => ['consent_token' => '{{consent_token}}', 'protocol_code' => 'P-001', 'intervention_code' => 'SHA-01-007', 'unit_price' => 50, 'quantity' => 1]],
        'emergency.add_doctor' => ['name' => 'Emergency: Add Doctor', 'method' => 'POST', 'path' => '/api/v1/claims/doctors', 'body_type' => 'json', 'body' => ['consent_token' => '{{consent_token}}', 'identification_number' => '{{practitioner_id_number}}', 'identification_type' => '{{practitioner_id_type}}', 'regulation_body' => '{{practitioner_regulator}}']],
    ],
];
