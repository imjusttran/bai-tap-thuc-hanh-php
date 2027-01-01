<?php
declare(strict_types=1);

// Sao chép thành config/database.php khi chạy local và không commit mật khẩu thật.
return [
    'dsn'  => getenv('DB_DSN')  ?: 'mysql:host=127.0.0.1;dbname=mini_library;charset=utf8mb4',
    'user' => getenv('DB_USER') ?: 'root',
    'pass' => getenv('DB_PASS') ?: '',
];
