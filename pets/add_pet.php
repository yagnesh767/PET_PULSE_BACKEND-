<?php
header("Content-Type: application/json");
require_once __DIR__ . "/../db.php";

$user_id    = $_POST['user_id'] ?? null;
$name       = $_POST['name'] ?? null;
$pet_name   = $_POST['pet_name'] ?? null;
$species    = $_POST['species'] ?? null;
$breed      = $_POST['breed'] ?? null;
$gender     = $_POST['gender'] ?? null;
$birth_date = $_POST['birth_date'] ?? null;
$weight     = $_POST['weight'] ?? null;

if (!$user_id || !$name || !$pet_name || !$species || !$gender) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing fields"
    ]);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO pets
    (user_id, name, pet_name, species, breed, gender, birth_date, weight)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "issssssd",
    $user_id,
    $name,
    $pet_name,
    $species,
    $breed,
    $gender,
    $birth_date,
    $weight
);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "pet_id" => $stmt->insert_id
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => $stmt->error
    ]);
}
