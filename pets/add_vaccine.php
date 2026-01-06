<?php
header('Content-Type: application/json');
require_once '../db.php';

$pet_id = $_POST['pet_id'] ?? null;
$vaccine_name = $_POST['vaccine_name'] ?? null;
$vaccination_date = $_POST['vaccination_date'] ?? null;
$next_due_date = $_POST['next_due_date'] ?? null;
$status = $_POST['status'] ?? 'Completed';

if (!$pet_id || !$vaccine_name || !$vaccination_date) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Missing required fields'
    ]);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO pet_medical_history
    (pet_id, record_type, title, record_date, description)
    VALUES (?, 'Vaccine', ?, ?, ?)
");

$desc = "Status: $status";
$stmt->bind_param("isss", $pet_id, $vaccine_name, $vaccination_date, $desc);

if ($stmt->execute()) {
    echo json_encode([
        'status' => 'success',
        'message' => 'Vaccine added successfully'
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'DB insert failed'
    ]);
}
