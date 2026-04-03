<?php
require_once __DIR__ . '/../../helpers/jwt.php';

cors();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$id     = $_GET['id'] ?? null;

match (true) {
    $method === 'GET'    && $action === 'list'        => listAppointments(),
    $method === 'GET'    && $action === 'detail'      => getAppointment($id),
    $method === 'POST'   && $action === 'book'        => bookAppointment(),
    $method === 'PUT'    && $action === 'update'      => updateAppointment($id),
    $method === 'DELETE' && $action === 'cancel'      => cancelAppointment($id),
    $method === 'GET'    && $action === 'slots'       => getAvailableSlots(),
    $method === 'GET'    && $action === 'doctors'     => getDoctors(),
    $method === 'GET'    && $action === 'doctor'      => getDoctorById($id),
    default => jsonResponse(['error' => 'Endpoint not found'], 404)
};

function listAppointments(): void {
    $payload = requireAuth();
    $db = getDBConnection();

    $status = $_GET['status'] ?? null;
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = min(50, (int)($_GET['limit'] ?? 10));
    $offset = ($page - 1) * $limit;

    if ($payload['role'] === 'patient') {
        $where = "WHERE a.patient_id = {$payload['sub']}";
    } elseif ($payload['role'] === 'doctor') {
        $where = "WHERE a.doctor_id = {$payload['sub']}";
    } else {
        $where = "WHERE 1=1";
    }

    if ($status) $where .= " AND a.status = '" . $db->real_escape_string($status) . "'";

    $countResult = $db->query("SELECT COUNT(*) as total FROM appointments a $where");
    $total = $countResult->fetch_assoc()['total'];

    $sql = "
        SELECT a.*, 
               p.name AS patient_name, p.phone AS patient_phone, p.avatar AS patient_avatar,
               d.name AS doctor_name, d.avatar AS doctor_avatar,
               dp.specialization
        FROM appointments a
        JOIN users p ON a.patient_id = p.id
        JOIN users d ON a.doctor_id = d.id
        LEFT JOIN doctor_profiles dp ON d.id = dp.user_id
        $where
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
        LIMIT $limit OFFSET $offset
    ";

    $result = $db->query($sql);
    $appointments = [];
    while ($row = $result->fetch_assoc()) $appointments[] = $row;

    jsonResponse([
        'appointments' => $appointments,
        'pagination' => ['total' => (int)$total, 'page' => $page, 'limit' => $limit, 'pages' => ceil($total / $limit)]
    ]);
}

function getAppointment(?string $id): void {
    if (!$id) jsonResponse(['error' => 'Appointment ID required'], 400);
    $payload = requireAuth();
    $db = getDBConnection();

    $stmt = $db->prepare("
        SELECT a.*, 
               p.name AS patient_name, p.phone AS patient_phone, p.email AS patient_email, p.gender AS patient_gender, p.date_of_birth AS patient_dob, p.blood_type,
               d.name AS doctor_name, d.email AS doctor_email,
               dp.specialization, dp.consultation_fee
        FROM appointments a
        JOIN users p ON a.patient_id = p.id
        JOIN users d ON a.doctor_id = d.id
        LEFT JOIN doctor_profiles dp ON d.id = dp.user_id
        WHERE a.id = ?
    ");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $appt = $stmt->get_result()->fetch_assoc();

    if (!$appt) jsonResponse(['error' => 'Appointment not found'], 404);
    if ($payload['role'] === 'patient' && $appt['patient_id'] != $payload['sub']) jsonResponse(['error' => 'Forbidden'], 403);
    if ($payload['role'] === 'doctor' && $appt['doctor_id'] != $payload['sub']) jsonResponse(['error' => 'Forbidden'], 403);

    jsonResponse(['appointment' => $appt]);
}

function bookAppointment(): void {
    $payload = requireAuth('patient', 'admin');
    $data = getRequestBody();
    $errors = validateRequired($data, ['doctor_id', 'appointment_date', 'appointment_time', 'reason']);
    if ($errors) jsonResponse(['errors' => $errors], 422);

    $db = getDBConnection();

    // Check doctor exists
    $stmt = $db->prepare("SELECT u.id, dp.slot_duration FROM users u JOIN doctor_profiles dp ON u.id = dp.user_id WHERE u.id = ? AND u.role = 'doctor'");
    $stmt->bind_param('i', $data['doctor_id']);
    $stmt->execute();
    $doctor = $stmt->get_result()->fetch_assoc();
    if (!$doctor) jsonResponse(['error' => 'Doctor not found'], 404);

    // Check slot availability
    $stmt2 = $db->prepare("SELECT id FROM appointments WHERE doctor_id=? AND appointment_date=? AND appointment_time=? AND status NOT IN ('cancelled','no_show')");
    $stmt2->bind_param('iss', $data['doctor_id'], $data['appointment_date'], $data['appointment_time']);
    $stmt2->execute();
    if ($stmt2->get_result()->num_rows > 0) jsonResponse(['error' => 'This time slot is already booked'], 409);

    $patientId = $payload['role'] === 'admin' ? ($data['patient_id'] ?? $payload['sub']) : $payload['sub'];
    $type = $data['type'] ?? 'in_person';
    $notes = $data['notes'] ?? null;
    $duration = $doctor['slot_duration'];

    $stmt3 = $db->prepare("INSERT INTO appointments (patient_id,doctor_id,appointment_date,appointment_time,duration,type,reason,notes) VALUES (?,?,?,?,?,?,?,?)");
    $stmt3->bind_param('iissssss', $patientId, $data['doctor_id'], $data['appointment_date'], $data['appointment_time'], $duration, $type, $data['reason'], $notes);
    $stmt3->execute();
    $apptId = $db->insert_id;

    // Notify doctor
    $stmt4 = $db->prepare("INSERT INTO notifications (user_id,type,title,message) VALUES (?,?,?,?)");
    $notifType = 'new_appointment';
    $title = 'New Appointment Booked';
    $msg = "A new appointment has been scheduled for {$data['appointment_date']} at {$data['appointment_time']}.";
    $stmt4->bind_param('isss', $data['doctor_id'], $notifType, $title, $msg);
    $stmt4->execute();

    jsonResponse(['message' => 'Appointment booked successfully', 'appointment_id' => $apptId], 201);
}

function updateAppointment(?string $id): void {
    if (!$id) jsonResponse(['error' => 'ID required'], 400);
    $payload = requireAuth();
    $data = getRequestBody();
    $db = getDBConnection();

    $stmt = $db->prepare("SELECT * FROM appointments WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $appt = $stmt->get_result()->fetch_assoc();
    if (!$appt) jsonResponse(['error' => 'Appointment not found'], 404);

    if ($payload['role'] === 'doctor') {
        // Doctor can update status, doctor_notes, prescription
        $allowedFields = ['status', 'doctor_notes', 'prescription', 'follow_up_date'];
        $updates = []; $types = ''; $values = [];
        foreach ($allowedFields as $f) {
            if (isset($data[$f])) { $updates[] = "$f=?"; $types .= 's'; $values[] = $data[$f]; }
        }
        if (empty($updates)) jsonResponse(['error' => 'No fields to update'], 422);
        $updates[] = 'updated_at=NOW()';
        $sql = "UPDATE appointments SET " . implode(',', $updates) . " WHERE id=? AND doctor_id=?";
        $types .= 'ii';
        $values[] = $id;
        $values[] = $payload['sub'];
        $stmt2 = $db->prepare($sql);
        $stmt2->bind_param($types, ...$values);
        $stmt2->execute();
    } elseif ($payload['role'] === 'patient') {
        if ($appt['patient_id'] != $payload['sub']) jsonResponse(['error' => 'Forbidden'], 403);
        if (in_array($appt['status'], ['completed', 'cancelled'])) jsonResponse(['error' => 'Cannot modify completed/cancelled appointment'], 400);
        $notes = $data['notes'] ?? $appt['notes'];
        $reason = $data['reason'] ?? $appt['reason'];
        $stmt2 = $db->prepare("UPDATE appointments SET notes=?, reason=?, updated_at=NOW() WHERE id=?");
        $stmt2->bind_param('ssi', $notes, $reason, $id);
        $stmt2->execute();
    } else {
        jsonResponse(['error' => 'Forbidden'], 403);
    }

    jsonResponse(['message' => 'Appointment updated successfully']);
}

function cancelAppointment(?string $id): void {
    if (!$id) jsonResponse(['error' => 'ID required'], 400);
    $payload = requireAuth();
    $db = getDBConnection();

    $stmt = $db->prepare("SELECT * FROM appointments WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $appt = $stmt->get_result()->fetch_assoc();
    if (!$appt) jsonResponse(['error' => 'Appointment not found'], 404);

    if ($payload['role'] === 'patient' && $appt['patient_id'] != $payload['sub']) jsonResponse(['error' => 'Forbidden'], 403);
    if ($payload['role'] === 'doctor' && $appt['doctor_id'] != $payload['sub']) jsonResponse(['error' => 'Forbidden'], 403);

    $stmt2 = $db->prepare("UPDATE appointments SET status='cancelled', updated_at=NOW() WHERE id=?");
    $stmt2->bind_param('i', $id);
    $stmt2->execute();

    jsonResponse(['message' => 'Appointment cancelled']);
}

function getAvailableSlots(): void {
    $doctorId = $_GET['doctor_id'] ?? null;
    $date     = $_GET['date'] ?? null;
    if (!$doctorId || !$date) jsonResponse(['error' => 'doctor_id and date are required'], 400);

    $db = getDBConnection();
    $stmt = $db->prepare("SELECT dp.start_time, dp.end_time, dp.slot_duration, dp.available_days FROM doctor_profiles dp WHERE dp.user_id=?");
    $stmt->bind_param('i', $doctorId);
    $stmt->execute();
    $profile = $stmt->get_result()->fetch_assoc();
    if (!$profile) jsonResponse(['error' => 'Doctor not found'], 404);

    $dayName = date('D', strtotime($date));
    $dayMap = ['Mon'=>'Mon','Tue'=>'Tue','Wed'=>'Wed','Thu'=>'Thu','Fri'=>'Fri','Sat'=>'Sat','Sun'=>'Sun'];
    $available_days = explode(',', $profile['available_days']);
    if (!in_array($dayName, $available_days)) jsonResponse(['slots' => [], 'message' => 'Doctor not available on this day']);

    // Get booked slots
    $stmt2 = $db->prepare("SELECT appointment_time FROM appointments WHERE doctor_id=? AND appointment_date=? AND status NOT IN ('cancelled','no_show')");
    $stmt2->bind_param('is', $doctorId, $date);
    $stmt2->execute();
    $bookedResult = $stmt2->get_result();
    $booked = [];
    while ($row = $bookedResult->fetch_assoc()) $booked[] = $row['appointment_time'];

    // Generate slots
    $slots = [];
    $current = strtotime($date . ' ' . $profile['start_time']);
    $end     = strtotime($date . ' ' . $profile['end_time']);
    $duration = (int)$profile['slot_duration'] * 60;

    while ($current < $end) {
        $timeStr = date('H:i:s', $current);
        $slots[] = [
            'time' => $timeStr,
            'display' => date('g:i A', $current),
            'available' => !in_array($timeStr, $booked)
        ];
        $current += $duration;
    }

    jsonResponse(['slots' => $slots, 'date' => $date]);
}

function getDoctors(): void {
    $db = getDBConnection();
    $spec = $_GET['specialization'] ?? null;
    $search = $_GET['search'] ?? null;

    $where = "WHERE u.role='doctor' AND u.is_active=1";
    if ($spec) $where .= " AND dp.specialization LIKE '%" . $db->real_escape_string($spec) . "%'";
    if ($search) $where .= " AND (u.name LIKE '%" . $db->real_escape_string($search) . "%' OR dp.specialization LIKE '%" . $db->real_escape_string($search) . "%')";

    $sql = "
        SELECT u.id, u.name, u.avatar, u.gender,
               dp.specialization, dp.consultation_fee, dp.years_experience, dp.rating, dp.total_reviews,
               dp.available_days, dp.start_time, dp.end_time, dp.bio
        FROM users u
        JOIN doctor_profiles dp ON u.id = dp.user_id
        $where
        ORDER BY dp.rating DESC
    ";

    $result = $db->query($sql);
    $doctors = [];
    while ($row = $result->fetch_assoc()) $doctors[] = $row;

    jsonResponse(['doctors' => $doctors]);
}

function getDoctorById(?string $id): void {
    if (!$id) jsonResponse(['error' => 'Doctor ID required'], 400);
    $db = getDBConnection();

    $stmt = $db->prepare("
        SELECT u.id, u.name, u.email, u.avatar, u.gender, u.phone,
               dp.specialization, dp.license_number, dp.years_experience, dp.bio, dp.consultation_fee,
               dp.available_days, dp.start_time, dp.end_time, dp.slot_duration, dp.rating, dp.total_reviews
        FROM users u
        JOIN doctor_profiles dp ON u.id = dp.user_id
        WHERE u.id=? AND u.role='doctor'
    ");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $doctor = $stmt->get_result()->fetch_assoc();
    if (!$doctor) jsonResponse(['error' => 'Doctor not found'], 404);

    // Recent reviews
    $stmt2 = $db->prepare("SELECT r.rating, r.comment, r.created_at, u.name AS patient_name FROM reviews r JOIN users u ON r.patient_id=u.id WHERE r.doctor_id=? ORDER BY r.created_at DESC LIMIT 5");
    $stmt2->bind_param('i', $id);
    $stmt2->execute();
    $reviews = [];
    while ($row = $stmt2->get_result()->fetch_assoc()) $reviews[] = $row;

    jsonResponse(['doctor' => $doctor, 'reviews' => $reviews]);
}
