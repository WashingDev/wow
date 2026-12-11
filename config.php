<?php
// Production values are injected as environment variables. Local defaults are XAMPP-only.
$databaseUrl = getenv('DATABASE_URL');
$database = [];
if (is_string($databaseUrl) && $databaseUrl !== '') {
    $parts = parse_url($databaseUrl);
    if (!is_array($parts) || empty($parts['host']) || empty($parts['user']) || empty($parts['path'])) {
        throw new RuntimeException('DATABASE_URL is invalid.');
    }
    $database = [
        'db_host' => $parts['host'],
        'db_port' => (int)($parts['port'] ?? 3306),
        'db_name' => ltrim(rawurldecode($parts['path']), '/'),
        'db_user' => rawurldecode($parts['user']),
        'db_password' => rawurldecode($parts['pass'] ?? ''),
    ];
} else {
    $database = [
        'db_host' => getenv('DB_HOST') !== false ? getenv('DB_HOST') : '127.0.0.1',
        'db_port' => (int)(getenv('DB_PORT') !== false ? getenv('DB_PORT') : 3306),
        'db_name' => getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'shop',
        'db_user' => getenv('DB_USER') !== false ? getenv('DB_USER') : 'root',
        'db_password' => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '',
    ];
}
return $database + [
    'paystack_secret' => getenv('PAYSTACK_SECRET_KEY') ?: '',
    'base_url' => rtrim(getenv('APP_BASE_URL') ?: 'http://localhost/wow', '/'),
    'cloudinary_cloud_name' => getenv('CLOUDINARY_CLOUD_NAME') ?: '',
    'cloudinary_api_key' => getenv('CLOUDINARY_API_KEY') ?: '',
    'cloudinary_api_secret' => getenv('CLOUDINARY_API_SECRET') ?: '',
];
