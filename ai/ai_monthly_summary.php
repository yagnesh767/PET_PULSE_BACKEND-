<?php
header("Content-Type: application/json");
require_once "db.php";

$data = json_decode(file_get_contents("php://input"), true);
$petId = $data['pet_id'] ?? null;

if (!$petId) {
    echo json_encode(["status"=>"error","message"=>"Pet ID required"]);
    exit;
}

/* ---------------------------------------------------
   PREMIUM CHECK
--------------------------------------------------- */
$userStmt = $conn->prepare("
    SELECT is_premium
    FROM users u
    JOIN pets p ON p.user_id = u.id
    WHERE p.id = ?
");
$userStmt->bind_param("i", $petId);
$userStmt->execute();
$user = $userStmt->get_result()->fetch_assoc();

if (!$user || (int)$user['is_premium'] !== 1) {
    echo json_encode([
        "status" => "locked",
        "feature" => "monthly_health_summary",
        "message" => "Monthly Health Summary is available for Premium users only.",
        "upgrade_required" => true
    ]);
    exit;
}

/* ---------------- PET INFO ---------------- */
$petStmt = $conn->prepare("
    SELECT name, breed, age, weight
    FROM pets WHERE id = ?
");
$petStmt->bind_param("i", $petId);
$petStmt->execute();
$pet = $petStmt->get_result()->fetch_assoc();

/* ---------------- MEDICAL HISTORY ---------------- */
$historyStmt = $conn->prepare("
    SELECT record_type, severity
    FROM pet_medical_history
    WHERE pet_id = ?
    AND created_at >= NOW() - INTERVAL 30 DAY
");
$historyStmt->bind_param("i", $petId);
$historyStmt->execute();
$history = $historyStmt->get_result();

/* ---------------- AI SCORE ---------------- */
$score = 100;
$riskFlags = [];

while ($row = $history->fetch_assoc()) {
    if ($row['severity'] === 'High') {
        $score -= 15;
        $riskFlags[] = $row['record_type'];
    } elseif ($row['severity'] === 'Medium') {
        $score -= 8;
    }
}

$score = max(0, $score);

/* ---------------- HEALTH LABEL ---------------- */
if ($score >= 85) {
    $healthLabel = "Excellent";
} elseif ($score >= 70) {
    $healthLabel = "Good";
} elseif ($score >= 50) {
    $healthLabel = "Moderate";
} else {
    $healthLabel = "Needs Attention";
}

/* ---------------- RESPONSE ---------------- */
$response = [
    "status" => "success",
    "pet" => $pet,
    "health_score" => $score,
    "health_label" => $healthLabel,
    "risk_indicators" => array_unique($riskFlags),
    "recommendations" => [
        "Maintain balanced diet",
        "Continue regular exercise",
        "Follow grooming schedule",
        "Routine vet checkups"
    ],
    "disclaimer" => "This is not a medical diagnosis."
];

echo json_encode($response, JSON_PRETTY_PRINT);
