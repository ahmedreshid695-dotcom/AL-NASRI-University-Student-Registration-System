<?php
/**
 * ALNASRI - Local Secrets Configuration
 * Protected by config/.htaccess and listed in .gitignore.
 * Fill in your real SMTP and Google OAuth Client ID before enabling email/Google login.
 */
return [
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => (int)(getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'alnasri_db',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    ],
    'smtp' => [
        'host'       => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
        'port'       => (int)(getenv('SMTP_PORT') ?: 587),
        'encryption' => getenv('SMTP_ENCRYPTION') ?: 'tls',
        'username'   => getenv('SMTP_USER') ?: '',
        'password'   => getenv('SMTP_PASS') ?: '',
        'from_email' => getenv('SMTP_FROM_EMAIL') ?: '',
        'from_name'  => getenv('SMTP_FROM_NAME') ?: 'ALNASRI Student Portal',
    ],
    'google' => [
        'client_id' => getenv('GOOGLE_CLIENT_ID') ?: '',
    ],
    'app_key' => getenv('APP_KEY') ?: 'alnasri_local_key_change_in_production_2026_x9k2m',
];
