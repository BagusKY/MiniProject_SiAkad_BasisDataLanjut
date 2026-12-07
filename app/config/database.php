<?php
// Sesuaikan dengan konfigurasi MySQL lokal (XAMPP umumnya user root tanpa password).
return [
    'host' => getenv('SIAKAD_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('SIAKAD_DB_PORT') ?: '3306',
    'database' => getenv('SIAKAD_DB_NAME') ?: 'db_akademik',
    'username' => getenv('SIAKAD_DB_USER') ?: 'root',
    'password' => getenv('SIAKAD_DB_PASS') !== false ? getenv('SIAKAD_DB_PASS') : '',
    'charset' => 'utf8mb4',
];
