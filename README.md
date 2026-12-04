# HIE Endpoint Tester (Laravel)

A Laravel app with web screens for testing the AfyaConnect Health Information Exchange (HIE) sandbox, organised by the testing areas in the *HIE TESTING AREAS* document. Endpoint paths and sample bodies follow the published [AfyaConnect HIE Integrations UAT Postman docs](https://documenter.getpostman.com/view/2437751/2sBYHPzh7t).

## What it covers

| Testing area | Screens |
|---|---|
| AfyaConnect IL Access | Token request to check the sandbox credentials |
| HIE Registries Consumption | Facility Registry search, Health Worker Registry search, Client Registry patient search (any identifier type), patient contacts, new client and dependant registration, next of kin |
| Consent Services | Send OTP, OTP authorization, biometrics authorization, get or cancel authorization, discharge OTP, OTP whitelisting |
| Terminology Services | ICD-11 search and mappings, LOINC (lab and imaging), ICHI, TS master data (catalogs, code systems, value sets, concepts, lookup, validate, typeahead), National Product Catalogue (HPT) |
| Shared Health Records | SHR consent request, verify, status, resend OTP, refresh and close visit, publish a FHIR bundle, fetch records, security labels |
| E-Claims (PHC Outpatient & Maternity) | Eligibility and coverage, POMSF balance, start visit, interventions, preauths, billing lines, diagnoses, attachments, PMF tariffs, preview, submit, discharge, close, resubmit, emergency claims |
| Integration Scenarios | SHA-12 Outpatient, SHA-8 Maternity, SHA-5-001 Optical (<18), PMF-12-001, applied as presets on the 15-step workflow page |

Other screens:

- **Claims & SHR workflow**: the 15 steps from the document, each linking to its tests with its last result.
- **Test patients & doctors**: the test IDs from the document. Click *Use* to make one active for every test.
- **Variables**: values for the `{{placeholders}}` in request templates. Values such as `consent_token` (from `authorization_code`), `shr_consent_id`, `shr_otp_record`, `shr_visit_id` and the SHR consent token are captured from responses automatically.
- **Custom request**: send any method and path, for endpoints not yet in the catalogue.
- **Test history**: every call with its request, response, status and PASS/FAIL, filterable and exportable as CSV.

Every test screen shows the request it will send, lets you edit the path, query, headers and body, upload files for multipart endpoints, and shows the full request and response after sending.

## Setup

Requirements: PHP 8.3+, Composer, and the `pdo_sqlite` extension.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

Then open http://localhost:8000.

## Sandbox credentials

Credentials are read only from `.env`, which is git-ignored. Fill in:

```dotenv
HIE_BASE_URL=https://<sandbox host>      # no trailing slash; /api/v1/... is appended
HIE_CLIENT_ID=
HIE_CLIENT_SECRET=
HIE_FACILITY_FR_CODE=                    # your facility's FR code, used to pre-fill forms
```

Optional settings (see `.env.example`): `HIE_TOKEN_PATH`, `HIE_TERMINOLOGY_BASE_URL`, `HIE_NPC_BASE_URL`, `HIE_TIMEOUT`, `HIE_VERIFY_SSL`, `HIE_PROVIDER_EMAIL`, and the biometrics agent and workstation IDs.

The token comes from `POST /api/v1/tenants/token` with a form body, is cached until shortly before it expires, and is refreshed once automatically if the HIE answers 401. The client secret is never stored or shown, and tokens are masked in the logged requests.

## Notes

- **CR New Client Registration** and **CR Beneficiary Registration** are not in the published Postman docs. Their screens are marked *confirm path*: check the path and body with DHA and edit them before sending.
- The LOINC owner and source used for Lab and Imaging searches are a best guess. If they return nothing, list code systems under TS Master Data and use the LOINC short code.
- This is a local testing tool with no login. Do not deploy it on a public server with real credentials.

## Adding or changing endpoints

Endpoints, testing areas, workflow steps, scenarios and test data live in `config/hie_endpoints.php`. Each endpoint is a small array (method, path with `:params`, query defaults, body type and template, files, extra headers), and the screen is generated from it. Default variable values and response capture rules are in `config/hie.php`.

## Tests

```bash
php artisan test
```

The tests fake the HIE with `Http::fake()` and cover token handling and masking, query, path, JSON and multipart requests, response capture, failure logging, test data, scenarios, the custom request page, and that every screen renders.
