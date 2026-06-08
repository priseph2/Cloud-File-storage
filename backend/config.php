<?php

return [
    'database' => [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'name' => getenv('DB_NAME') ?: 'cloud_file_storage',
        'user' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASSWORD') ?: '',
    ],
    'jwt_secret' => getenv('JWT_SECRET') ?: 'your-secret-key-change-in-production',
    'google_drive' => [
        'service_account_json' => getenv('GOOGLE_SERVICE_ACCOUNT_JSON'),
        'root_folder_id' => getenv('GOOGLE_ROOT_FOLDER_ID'),
    ],
    'app_url' => getenv('APP_URL') ?: 'http://localhost:8000',
    'cors_origins' => explode(',', getenv('CORS_ORIGINS') ?: 'http://localhost:3000'),
];
