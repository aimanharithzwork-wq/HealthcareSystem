<?php
require_once __DIR__ . '/../../helpers/jwt.php';

cors();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

match (true) {
    $method === 'GET' && $action === 'patient' => patientDashboard(),
    $method === 'GET' && $action === 'doctor'  => doctorDashboard(),
    $method === 'GET' && $action === 'admin'   => adminDashboard(),
    $method === 'GET' && $action === 'notifications'  => getNotifications(),
    $method === 'PUT' && $action === 'read-notification' => markNotificationRead(),
    default => jsonResponse(['error' => 'Endpoint not found'], 404)
};

function patientDashboard(): void {
    $payload = requireAuth('patient');
    $db = getDBConnection();
    $uid = $payload['sub'];

    // Upcoming appointments
    $stmt = $db->prepare("
        SELECT a.id, a.appointment_date, a.appointment_time, a.status, a.type, a.reason,
               d.name AS doctor_name, d.avatar AS doctor_avatar, dp.specialization
        FROM appointments a
        JOIN users d ON a.doctor_id = d.id
        LEFT JOIN doctor_profiles dp ON d.id = dp.user_id
        WHERE a.patient_id=? AND a.appointment_date >= CURDATE() AND a.status IN ('pending','confirmed')
        ORDER BY a.appointment_date ASC, a.appointment_time ASC
        LIMIT 5
    ");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $upcoming = [];
    while ($r = $stmt->get_result()->fetch_assoc()) $upcoming[] = $r;

    // Stats
    $stats = [];
    $queries = [
        'total_appointments'     => "SELECT COUNT(*) FROM appointments WHERE patient_id=?",
        'completed_appointments' => "SELECT COUNT(*) FROM appointments WHERE patient_id=? AND status='completed'",
        'upcoming_appointments'  => "SELECT COUNT(*) FROM appointments WHERE patient_id=? AND appointment_date>=CURDATE() AND status IN ('pending','confirmed')",
        'symptom_checks'         => "SELECT COUNT(*) FROM symptom_checks WHERE user_id=?"
    ];
    foreach ($queries as $key => $sql) {
        $s = $db->prepare($sql);
        $s->bind_param('i', $uid);
        $s->execute();
        $stats[$key] = (int) $s->get_result()->fetch_row()[0];
    }

    // Recent symptom checks
    $stmt2 = $db->prepare("SELECT symptoms, urgency_level, suggested_specialization, created_at FROM symptom_checks WHERE user_id=? ORDER BY created_at DESC LIMIT 3");
    $stmt2->bind_param('i', $uid);
    $stmt2->execute();
    $recentChecks = [];
    while ($r = $stmt2->get_result()->fetch_assoc()) $recentChecks[] = $r;

    // Unread notifications count
    $stmt3 = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
    $stmt3->bind_param('i', $uid);
    $stmt3->execute();
    $unreadCount = (int)$stmt3->get_result()->fetch_row()[0];

    jsonResponse([
        'stats'           => $stats,
        'upcoming'        => $upcoming,
        'recent_checks'   => $recentChecks,
        'unread_notifications' => $unreadCount
    ]);
}

function doctorDashboard(): void {
    $payload = requireAuth('doctor');
    $db = getDBConnection();
    $uid = $payload['sub'];

    // Today's appointments
    $stmt = $db->prepare("
        SELECT a.id, a.appointment_date, a.appointment_time, a.status, a.type, a.reason,
               p.name AS patient_name, p.avatar AS patient_avatar, p.phone AS patient_phone, p.gender AS patient_gender, p.date_of_birth
        FROM appointments a
        JOIN users p ON a.patient_id = p.id
        WHERE a.doctor_id=? AND a.appointment_date=CURDATE()
        ORDER BY a.appointment_time ASC
    ");
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $today = [];
    while ($r = $stmt->get_result()->fetch_assoc()) $today[] = $r;

    // Upcoming (next 7 days excl today)
    $stmt2 = $db->prepare("
        SELECT a.id, a.appointment_date, a.appointment_time, a.status, a.type,
               p.name AS patient_name, p.avatar AS patient_avatar
        FROM appointments a
        JOIN users p ON a.patient_id = p.id
        WHERE a.doctor_id=? AND a.appointment_date > CURDATE() AND a.appointment_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND a.status IN ('pending','confirmed')
        ORDER BY a.appointment_date ASC, a.appointment_time ASC
        LIMIT 10
    ");
    $stmt2->bind_param('i', $uid);
    $stmt2->execute();
    $upcoming = [];
    while ($r = $stmt2->get_result()->fetch_assoc()) $upcoming[] = $r;

    // Stats
    $stats = [];
    $queries = [
        'total_patients'    => "SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE doctor_id=?",
        'today_count'       => "SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND appointment_date=CURDATE()",
        'this_week_count'   => "SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND YEARWEEK(appointment_date)=YEARWEEK(CURDATE())",
        'pending_count'     => "SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND status='pending'",
        'completed_count'   => "SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND status='completed'",
    ];
    foreach ($queries as $key => $sql) {
        $s = $db->prepare($sql);
        $s->bind_param('i', $uid);
        $s->execute();
        $stats[$key] = (int)$s->get_result()->fetch_row()[0];
    }

    // Recent patients
    $stmt3 = $db->prepare("
        SELECT DISTINCT p.id, p.name, p.avatar, p.gender, p.date_of_birth,
               MAX(a.appointment_date) AS last_visit
        FROM appointments a
        JOIN users p ON a.patient_id = p.id
        WHERE a.doctor_id=? AND a.status='completed'
        GROUP BY p.id
        ORDER BY last_visit DESC
        LIMIT 5
    ");
    $stmt3->bind_param('i', $uid);
    $stmt3->execute();
    $recentPatients = [];
    while ($r = $stmt3->get_result()->fetch_assoc()) $recentPatients[] = $r;

    $stmt4 = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
    $stmt4->bind_param('i', $uid);
    $stmt4->execute();
    $unread = (int)$stmt4->get_result()->fetch_row()[0];

    jsonResponse([
        'stats'            => $stats,
        'today'            => $today,
        'upcoming'         => $upcoming,
        'recent_patients'  => $recentPatients,
        'unread_notifications' => $unread
    ]);
}

function adminDashboard(): void {
    requireAuth('admin');
    $db = getDBConnection();

    $stats = [];
    $metrics = [
        'total_users'           => "SELECT COUNT(*) FROM users",
        'total_doctors'         => "SELECT COUNT(*) FROM users WHERE role='doctor'",
        'total_patients'        => "SELECT COUNT(*) FROM users WHERE role='patient'",
        'total_appointments'    => "SELECT COUNT(*) FROM appointments",
        'today_appointments'    => "SELECT COUNT(*) FROM appointments WHERE appointment_date=CURDATE()",
        'pending_appointments'  => "SELECT COUNT(*) FROM appointments WHERE status='pending'",
        'completed_appointments'=> "SELECT COUNT(*) FROM appointments WHERE status='completed'",
        'total_symptom_checks'  => "SELECT COUNT(*) FROM symptom_checks",
    ];
    foreach ($metrics as $key => $sql) {
        $stats[$key] = (int)$db->query($sql)->fetch_row()[0];
    }

    $result = $db->query("SELECT d.name AS doctor_name, dp.specialization, COUNT(a.id) AS appointment_count FROM doctor_profiles dp JOIN users d ON dp.user_id=d.id LEFT JOIN appointments a ON d.id=a.doctor_id GROUP BY d.id ORDER BY appointment_count DESC LIMIT 5");
    $topDoctors = [];
    while ($r = $result->fetch_assoc()) $topDoctors[] = $r;

    jsonResponse(['stats' => $stats, 'top_doctors' => $topDoctors]);
}

function getNotifications(): void {
    $payload = requireAuth();
    $db = getDBConnection();

    $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 20");
    $stmt->bind_param('i', $payload['sub']);
    $stmt->execute();
    $notifications = [];
    while ($r = $stmt->get_result()->fetch_assoc()) $notifications[] = $r;

    jsonResponse(['notifications' => $notifications]);
}

function markNotificationRead(): void {
    $payload = requireAuth();
    $id = $_GET['id'] ?? null;
    $db = getDBConnection();

    if ($id) {
        $stmt = $db->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?");
        $stmt->bind_param('ii', $id, $payload['sub']);
    } else {
        $stmt = $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?");
        $stmt->bind_param('i', $payload['sub']);
    }
    $stmt->execute();
    jsonResponse(['message' => 'Marked as read']);
}
