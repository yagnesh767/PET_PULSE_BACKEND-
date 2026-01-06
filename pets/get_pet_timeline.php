<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../utils/db.php';

$pet_id = $_GET['pet_id'] ?? null;

if (!$pet_id) {
    echo json_encode([
        "status" => "error",
        "message" => "pet_id is required"
    ]);
    exit;
}

$sql = "
    SELECT
        id,
        pet_id,
        record_type,
        title,
        record_date,
        veterinarian,
        description,
        severity,
        file_path,
        created_at
    FROM pet_medical_history
    WHERE pet_id = ?
    ORDER BY created_at DESC
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode([
        "status" => "error",
        "message" => "Prepare failed",
        "error" => mysqli_error($conn)
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $pet_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = [];

while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

echo json_encode([
    "status" => "success",
    "medical_records" => $data
]);
