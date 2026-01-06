<?php
header("Content-Type: application/json");
require '../utils/db.php';

$user_id = $_GET['user_id'] ?? null;

if (!$user_id) {
    echo json_encode(["status"=>"error","message"=>"Missing user_id"]);
    exit;
}

$stmt = $conn->prepare("
    SELECT id, pet_name, image_url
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
