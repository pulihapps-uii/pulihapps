<?php

return [

    'facility' => [
        'name' => env('PULIH_FACILITY_NAME', 'UPTD Puskesmas Sukamaju'),
        'address' => env('PULIH_FACILITY_ADDRESS', 'Jl. Kesehatan Raya No. 10, Sukamaju'),
        'phone' => env('PULIH_FACILITY_PHONE', '(021) 555-1234'),
        'phone_tel' => env('PULIH_FACILITY_PHONE_TEL', '0215551234'),
        'hours' => env('PULIH_FACILITY_HOURS', 'Senin–Sabtu, 07.30–14.00 WIB'),
    ],

    'portal_url' => env('PULIH_PORTAL_URL'),

    /*
    |--------------------------------------------------------------------------
    | Kebijakan Validasi Email Google Layanan Kesehatan (BR-01)
    |--------------------------------------------------------------------------
    | Email umum/pribadi (@gmail.com, @yahoo.com, dll.) WAJIB ditolak.
    */
    'blocked_public_domains' => [
        'gmail.com',
        'googlemail.com',
        'yahoo.com',
        'yahoo.co.id',
        'ymail.com',
        'hotmail.com',
        'outlook.com',
        'live.com',
        'msn.com',
        'icloud.com',
        'me.com',
        'aol.com',
        'mail.com',
        'proton.me',
        'protonmail.com',
        'zoho.com',
    ],

    'allowed_admin_emails' => array_values(array_filter(array_map(
        fn (string $email): string => mb_strtolower(trim($email)),
        explode(',', (string) env('ADMIN_ALLOWED_EMAILS', 'pulihapps@gmail.com'))
    ))),

    'allowed_admin_domains' => array_values(array_filter(array_map(
        'trim',
        explode(',', env(
            'ADMIN_ALLOWED_EMAIL_DOMAINS',
            'puskesmassukamaju.go.id,dinkes-sukamaju.go.id,dinkes.go.id,kemkes.go.id,rsud-sukamaju.go.id,faskes-sukamaju.id'
        ))
    ))),

    'allow_local_oauth_simulator' => filter_var(
        env('PULIH_LOCAL_OAUTH_SIMULATOR', true),
        FILTER_VALIDATE_BOOL
    ),

];
