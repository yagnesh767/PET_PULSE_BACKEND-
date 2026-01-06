<?php
header("Content-Type: application/json");
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . "/../utils/db.php";

$user_id = $_GET['user_id'] ?? null;

if (!$user_id) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing user_id"
    ]);
    exit;
}

$stmt = $conn->prepare("
    SELECT 
        id,
        user_id,
        pet_name,
        species,
        breed,
        gender,
        birth_date,
        weight,
        image_url
    FROM pets
    WHERE user_id = ?
    ORDER BY created_at DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$pets = [];

while ($row = $result->fetch_assoc()) {
    $pets[] = $row;
}

echo json_encode([
    "status" => "success",
    "pets" => $pets
]);
