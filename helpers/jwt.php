<?php
require_once __DIR__ . '/../config/database.php';

class JWT {
    public static function encode(array $payload): string {
        $header = base64_encode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $payload['iat'] = time();
        $payload['exp'] = time() + JWT_EXPIRY;
        $payloadEncoded = base64_encode(json_encode($payload));
        $signature = hash_hmac('sha256', "$header.$payloadEncoded", JWT_SECRET, true);
        $signatureEncoded = base64_encode($signature);
        return "$header.$payloadEncoded.$signatureEncoded";
    }

    public static function decode(string $token): ?array {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return null;

        [$header, $payload, $signature] = $parts;
        $expectedSig = base64_encode(hash_hmac('sha256', "$header.$payload", JWT_SECRET, true));

        if (!hash_equals($expectedSig, $signature)) return null;

        $decoded = json_decode(base64_decode($payload), true);
        if (!$decoded || $decoded['exp'] < time()) return null;

        return $decoded;
    }

    public static function fromRequest(): ?array {
        $headers = getallheaders();
        $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        if (!str_starts_with($auth, 'Bearer ')) return null;
        return self::decode(substr($auth, 7));
    }
}

function requireAuth(string ...$roles): array {
    $payload = JWT::fromRequest();
    if (!$payload) {
        http_response_code(401);
        die(json_encode(['error' => 'Unauthorized. Please log in.']));
    }
    if (!empty($roles) && !in_array($payload['role'], $roles)) {
        http_response_code(403);
        die(json_encode(['error' => 'Forbidden. Insufficient permissions.']));
    }
    return $payload;
}

function jsonResponse(mixed $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit;
}

function validateRequired(array $data, array $fields): array {
    $errors = [];
    foreach ($fields as $field) {
        if (!isset($data[$field]) || $data[$field] === '') {
            $errors[] = "$field is required";
        }
    }
    return $errors;
}

function getRequestBody(): array {
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE) return $json ?? [];
    parse_str($raw, $post);
    return array_merge($_POST, $post);
}

function cors(): void {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('Content-Type: application/json; charset=UTF-8');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }
}
