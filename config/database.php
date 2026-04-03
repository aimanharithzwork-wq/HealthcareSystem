<?php
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'healthcare_system');
define('DB_PORT', 3306);

define('JWT_SECRET', 'HealthcareSystem_SuperSecret_2026_JWT_Key!@#');
define('JWT_EXPIRY', 86400); // 24 hours

define('OPENAI_API_KEY', 'YOUR_OPENAI_API_KEY_HERE'); // Replace with your key
define('OPENAI_MODEL', 'gpt-4o-mini');

define('APP_NAME', 'ClinicAI');
define('APP_URL', 'http://localhost/HealthcareSystem');
define('APP_ENV', 'development');

function getDBConnection() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        if ($conn->connect_error) {
            http_response_code(500);
            die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}
