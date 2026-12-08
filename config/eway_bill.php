<?php

return [
    /*
    |--------------------------------------------------------------------------
    | E-Way Bill gateway
    |--------------------------------------------------------------------------
    |
    | NIC's current API requires onboarding plus encrypted authentication and
    | payload exchange. Configure an authorised GSP/ASP gateway here; the
    | gateway must accept the decoded v1.03 payload and return decoded JSON.
    | Credentials remain in environment variables and are never stored with a
    | challan.
    |
    */
    'enabled' => env('EWAY_BILL_ENABLED', false),
    'base_url' => env('EWAY_BILL_BASE_URL'),
    'generate_path' => env('EWAY_BILL_GENERATE_PATH', '/eway-bills'),
    'api_key' => env('EWAY_BILL_API_KEY'),
    'client_id' => env('EWAY_BILL_CLIENT_ID'),
    'client_secret' => env('EWAY_BILL_CLIENT_SECRET'),
    'gstin' => env('EWAY_BILL_GSTIN'),
    'auth_token' => env('EWAY_BILL_AUTH_TOKEN'),
    'from_state_code' => env('EWAY_BILL_FROM_STATE_CODE'),
    'from_pincode' => env('EWAY_BILL_FROM_PINCODE'),
    'timeout' => (int) env('EWAY_BILL_TIMEOUT', 30),
];
