<?php
header('Content-Type: application/json');
require_once '../utils/db.php';

$pet_id = $_GET['pet_id'] ?? '';

if ($pet_id === '') {
    echo json_encode(["status"=>"error","message"=>"pet_id required"]);
    exit;
}

$result = $conn->query("
    SELECT * FROM pet_medical_history
    WHERE pet_id = $pet_id AND record_type = 'Vaccine'
    ORDER BY record_date DESC
");

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode([
    "status"=>"success",
    "vaccines"=>$data
]);
