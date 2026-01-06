<?php
header("Content-Type: application/json");
require_once __DIR__ . "/db.php";

$data = json_decode(file_get_contents("php://input"), true);

$user_id        = $data['user_id'] ?? null;
$appointment_id = $data['appointment_id'] ?? null;
$action         = $data['action'] ?? null; // confirm | cancel

if (!$user_id || !$appointment_id || !in_array($action, ['confirm', 'cancel'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request"
    ]);
    exit;
}

/* STEP 1: Verify appointment belongs to user */
$stmt = $conn->prepare("
    SELECT id, status, appointment_date, appointment_time, pet_id
    FROM appointments
    WHERE id = ? AND user_id = ?
");
$stmt->bind_param("ii", $appointment_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Appointment not found"
    ]);
    exit;
}

$row = $result->fetch_assoc();

if ($row['status'] !== 'Draft') {
    echo json_encode([
        "status" => "error",
        "message" => "Appointment already processed"
    ]);
    exit;
}

/* STEP 2: Update status */
$new_status = $action === 'confirm' ? 'Confirmed' : 'Cancelled';

$update = $conn->prepare("
    UPDATE appointments
    SET status = ?
    WHERE id = ?
");
$update->bind_param("si", $new_status, $appointment_id);
$update->execute();

/* STEP 3: Create reminders if confirmed */
if ($action === 'confirm') {
    $date = $row['appointment_date'];
    $time = $row['appointment_time'];
    $pet_id = $row['pet_id'];

    // 24 hours before
    $reminder1_at = date('Y-m-d H:i:s', strtotime("$date $time -1 day"));

    // 2 hours before
    $reminder2_at = date('Y-m-d H:i:s', strtotime("$date $time -2 hours"));

    // Insert first reminder
    $remStmt1 = $conn->prepare("
        INSERT INTO pet_reminders
        (user_id, pet_id, reminder_type, title, message, scheduled_at)
        VALUES (?, ?, 'Appointment', ?, ?, ?)
    ");
    $title1 = "Appointment Reminder";
    $message1 = "Your appointment is tomorrow at $time.";
    $remStmt1->bind_param("iisss", $user_id, $pet_id, $title1, $message1, $reminder1_at);
    $remStmt1->execute();

    // Insert second reminder
    $remStmt2 = $conn->prepare("
        INSERT INTO pet_reminders
        (user_id, pet_id, reminder_type, title, message, scheduled_at)
        VALUES (?, ?, 'Appointment', ?, ?, ?)
    ");
    $title2 = "Appointment Reminder";
    $message2 = "Your appointment is in 2 hours at $time.";
    $remStmt2->bind_param("iisss", $user_id, $pet_id, $title2, $message2, $reminder2_at);
    $remStmt2->execute();
}

/* STEP 4: Response */
echo json_encode([
    "status" => "success",
    "appointment_status" => $new_status,
    "message" => $action === 'confirm'
        ? "Appointment confirmed successfully"
        : "Appointment cancelled"
]);
