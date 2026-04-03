<?php
require_once __DIR__ . '/config/database.php';

$db = getDBConnection();

$users = [
    'admin@clinicai.com' => 'Admin@1234',
    'sarah.mitchell@clinicai.com' => 'Doctor@1234',
    'james.tan@clinicai.com' => 'Doctor@1234',
    'aisha.rahman@clinicai.com' => 'Doctor@1234',
    'michael.chen@clinicai.com' => 'Doctor@1234',
    'priya.nair@clinicai.com' => 'Doctor@1234',
    'john.doe@email.com' => 'Patient@1234',
    'mary.wong@email.com' => 'Patient@1234',
    'ahmad.razali@email.com' => 'Patient@1234',
];

echo "Updating passwords to correct BCrypt hashes...\n";

foreach ($users as $email => $plain) {
    $hash = password_hash($plain, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmt->bind_param('ss', $hash, $email);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        echo "Successfully updated: $email\n";
    } else {
        echo "No change or user not found: $email\n";
    }
}

echo "Passsword update complete.\n";
