<?php
header('Content-Type: application/json');
require_once '../db.php';

$pet_id = $_GET['pet_id'] ?? null;

if (!$pet_id) {
    echo json_encode([]);
    exit;
}

$stmt = $conn->prepare("
    SELECT *
    FROM pet_medical_history
    WHERE pet_id = ?
    AND record_type = 'Vaccine'
    ORDER BY record_date DESC
");

$stmt->bind_param("i", $pet_id);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);
