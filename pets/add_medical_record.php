<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../utils/db.php';

/* ---------- VALIDATION ---------- */
$pet_id       = $_POST['pet_id'] ?? '';
$record_type  = $_POST['record_type'] ?? '';
$title        = $_POST['title'] ?? '';
$record_date  = $_POST['record_date'] ?? '';
$veterinarian = $_POST['veterinarian'] ?? null;
$description  = $_POST['description'] ?? null;

if ($pet_id === '' || $record_type === '' || $title === '' || $record_date === '') {
    echo json_encode([
        "status" => "error",
        "message" => "Missing required fields",
        "received" => $_POST
    ]);
    exit;
}

/* ---------- FILE UPLOAD ---------- */
$filePath = null;

if (!empty($_FILES['file']['name'])) {
    $uploadDir = "../uploads/medical/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

    $fileName = time() . "_" . basename($_FILES['file']['name']);
    $target   = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES['file']['tmp_name'], $target)) {
        $filePath = "uploads/medical/" . $fileName;
    }
}

/* ---------- INSERT ---------- */
$stmt = $conn->prepare(
    "INSERT INTO pet_medical_history
     (pet_id, record_type, title, record_date, veterinarian, description, file_path)
     VALUES (?, ?, ?, ?, ?, ?, ?)"
);

$stmt->bind_param(
    "issssss",
    $pet_id,
    $record_type,
    $title,
    $record_date,
    $veterinarian,
    $description,
    $filePath
);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Medical record added"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => $stmt->error
    ]);
}
