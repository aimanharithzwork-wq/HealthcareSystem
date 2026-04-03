<?php
require_once __DIR__ . '/../../helpers/jwt.php';

cors();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Debugging: log the request details
file_put_contents(__DIR__ . '/debug.txt', date('[Y-m-d H:i:s] ') . "Method: $method, Action: $action, Query: " . $_SERVER['QUERY_STRING'] . "\n", FILE_APPEND);

match (true) {
    $method === 'POST' && $action === 'register' => handleRegister(),
    $method === 'POST' && $action === 'login'    => handleLogin(),
    $method === 'POST' && $action === 'logout'   => handleLogout(),
    $method === 'GET'  && $action === 'me'       => handleMe(),
    $method === 'PUT'  && $action === 'profile'  => handleUpdateProfile(),
    default => jsonResponse(['error' => 'Endpoint not found'], 404)
};

function handleRegister(): void {
    $data = getRequestBody();
    $errors = validateRequired($data, ['name', 'email', 'password', 'role']);
    if ($errors) jsonResponse(['errors' => $errors], 422);

    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['error' => 'Invalid email format'], 422);
    }
    if (!in_array($data['role'], ['patient', 'doctor'])) {
        jsonResponse(['error' => 'Invalid role. Must be patient or doctor'], 422);
    }
    if (strlen($data['password']) < 8) {
        jsonResponse(['error' => 'Password must be at least 8 characters'], 422);
    }

    $db = getDBConnection();
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param('s', $data['email']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        jsonResponse(['error' => 'Email already registered'], 409);
    }

    $hash = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $db->prepare("INSERT INTO users (name, email, password, role, phone, gender, date_of_birth) VALUES (?,?,?,?,?,?,?)");
    $phone = $data['phone'] ?? null;
    $gender = $data['gender'] ?? null;
    $dob = $data['date_of_birth'] ?? null;
    $stmt->bind_param('sssssss', $data['name'], $data['email'], $hash, $data['role'], $phone, $gender, $dob);
    $stmt->execute();
    $userId = $db->insert_id;

    if ($data['role'] === 'doctor') {
        $spec = $data['specialization'] ?? 'General Practitioner';
        $fee = $data['consultation_fee'] ?? 80.00;
        $stmt2 = $db->prepare("INSERT INTO doctor_profiles (user_id, specialization, consultation_fee) VALUES (?,?,?)");
        $stmt2->bind_param('isd', $userId, $spec, $fee);
        $stmt2->execute();
    }

    $token = JWT::encode(['sub' => $userId, 'email' => $data['email'], 'role' => $data['role'], 'name' => $data['name']]);
    jsonResponse(['message' => 'Registration successful', 'token' => $token, 'user' => ['id' => $userId, 'name' => $data['name'], 'email' => $data['email'], 'role' => $data['role']]], 201);
}

function handleLogin(): void {
    $data = getRequestBody();
    $errors = validateRequired($data, ['email', 'password']);
    if ($errors) jsonResponse(['errors' => $errors], 422);

    $db = getDBConnection();
    $stmt = $db->prepare("SELECT id, name, email, password, role, avatar, is_active FROM users WHERE email = ?");
    $stmt->bind_param('s', $data['email']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user || !password_verify($data['password'], $user['password'])) {
        jsonResponse(['error' => 'Invalid email or password'], 401);
    }
    if (!$user['is_active']) {
        jsonResponse(['error' => 'Account is deactivated. Contact support.'], 403);
    }

    $token = JWT::encode(['sub' => $user['id'], 'email' => $user['email'], 'role' => $user['role'], 'name' => $user['name']]);

    unset($user['password']);
    jsonResponse(['message' => 'Login successful', 'token' => $token, 'user' => $user]);
}

function handleLogout(): void {
    $payload = requireAuth();
    jsonResponse(['message' => 'Logged out successfully']);
}

function handleMe(): void {
    $payload = requireAuth();
    $db = getDBConnection();

    $stmt = $db->prepare("
        SELECT u.id, u.name, u.email, u.role, u.phone, u.avatar, u.gender, u.date_of_birth, u.address, u.blood_type,
               dp.specialization, dp.bio, dp.consultation_fee, dp.years_experience, dp.rating, dp.available_days,
               dp.start_time, dp.end_time, dp.slot_duration
        FROM users u
        LEFT JOIN doctor_profiles dp ON u.id = dp.user_id
        WHERE u.id = ?
    ");
    $stmt->bind_param('i', $payload['sub']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user) jsonResponse(['error' => 'User not found'], 404);

    jsonResponse(['user' => $user]);
}

function handleUpdateProfile(): void {
    $payload = requireAuth();
    $data = getRequestBody();
    $db = getDBConnection();

    $allowed = ['name', 'phone', 'gender', 'date_of_birth', 'address', 'blood_type'];
    $updates = [];
    $types = '';
    $values = [];

    foreach ($allowed as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            $types .= 's';
            $values[] = $data[$field];
        }
    }

    if (empty($updates)) jsonResponse(['error' => 'No fields to update'], 422);

    $updates[] = "updated_at = NOW()";
    $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
    $types .= 'i';
    $values[] = $payload['sub'];

    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$values);
    $stmt->execute();

    if ($payload['role'] === 'doctor' && isset($data['bio'])) {
        $stmt2 = $db->prepare("UPDATE doctor_profiles SET bio=?, consultation_fee=?, specialization=? WHERE user_id=?");
        $fee = $data['consultation_fee'] ?? 80.00;
        $spec = $data['specialization'] ?? 'General Practitioner';
        $stmt2->bind_param('sdsi', $data['bio'], $fee, $spec, $payload['sub']);
        $stmt2->execute();
    }

    jsonResponse(['message' => 'Profile updated successfully']);
}
