<?php
header("Content-Type: application/json");
require_once "db.php";
require_once "cross_ai_context.php";
require_once "cross_ai_engine.php";

$data = json_decode(file_get_contents("php://input"), true);
$pet_id = $data['pet_id'] ?? 0;

if (!$pet_id) {
    echo json_encode(["status"=>"error","message"=>"pet_id required"]);
    exit;
}

$context = getCrossAIContext($conn, $pet_id);
$result = runCrossAI($conn, $context, ['pet_type' => 'Dog', 'breed' => 'Golden Retriever']); // Placeholder pet info, should fetch from DB

// Save Cross-AI result
$stmt = $conn->prepare("
    INSERT INTO ai_requests (pet_id, ai_type, severity, confidence)
    VALUES (?, 'CrossAI', ?, 0.90)
");
$stmt->bind_param("is", $pet_id, $result['severity']);
$stmt->execute();

echo json_encode([
    "status" => "success",
    "ai_type" => "CrossAI",
    "severity" => $result['severity'],
    "reasons" => $result['reasons'],
    "disclaimer" => "This is not a medical diagnosis."
]);