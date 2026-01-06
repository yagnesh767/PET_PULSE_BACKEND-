<?php
header("Content-Type: application/json");
require_once __DIR__ . "/db.php";

$data = json_decode(file_get_contents("php://input"), true);
$pet_id = $data['pet_id'] ?? null;

if (!$pet_id) {
    echo json_encode(["status" => "error", "message" => "Pet ID required"]);
    exit;
}

/* Fetch pet details */
$stmt = $conn->prepare("SELECT breed FROM pets WHERE id = ?");
$stmt->bind_param("i", $pet_id);
$stmt->execute();
$pet = $stmt->get_result()->fetch_assoc();

if (!$pet) {
    echo json_encode(["status" => "error", "message" => "Pet not found"]);
    exit;
}

/* Determine coat type based on breed (simplified logic) */
$breed = strtolower($pet['breed']);
$coat_type = "short";
if (strpos($breed, 'golden') !== false || strpos($breed, 'labrador') !== false) {
    $coat_type = "medium";
} elseif (strpos($breed, 'poodle') !== false || strpos($breed, 'shih tzu') !== false) {
    $coat_type = "long";
}

/* Check if grooming plan exists in last 30 days */
$stmt = $conn->prepare("
  SELECT id FROM pet_medical_history
  WHERE pet_id = ?
  AND record_type = 'Grooming'
  AND created_at >= NOW() - INTERVAL 30 DAY
  LIMIT 1
");
$stmt->bind_param("i", $pet_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Insert only if not exists
    $insert = $conn->prepare("
      INSERT INTO pet_medical_history
      (pet_id, record_type, title, description, severity)
      VALUES (?, 'Grooming', 'AI Grooming Plan', ?, 'Low')
    ");
    $desc = "$coat_type coat grooming schedule";
    $insert->bind_param("is", $pet_id, $desc);
    $insert->execute();
}

echo json_encode(["status" => "success", "message" => "Grooming plan updated"]);
