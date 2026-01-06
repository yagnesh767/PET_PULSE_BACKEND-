<?php
header("Content-Type: application/json");
require_once __DIR__ . "/db.php";

$data = json_decode(file_get_contents("php://input"), true);
$user_id = $data['user_id'] ?? null;
$pet_id  = $data['pet_id'] ?? null;

if (!$user_id || !$pet_id) {
    echo json_encode(["status" => "error", "message" => "Invalid input"]);
    exit;
}

/* Check premium */
$u = $conn->prepare("SELECT is_premium FROM users WHERE id = ?");
$u->bind_param("i", $user_id);
$u->execute();
$user = $u->get_result()->fetch_assoc();

if ((int)$user['is_premium'] !== 1) {
    echo json_encode([
        "status" => "locked",
        "message" => "Monthly Health Summary is available for Premium users only."
    ]);
    exit;
}

/* Pet info */
$p = $conn->prepare("
    SELECT name, breed, age, weight
    FROM pets
    WHERE id = ? AND user_id = ?
");
$p->bind_param("ii", $pet_id, $user_id);
$p->execute();
$pet = $p->get_result()->fetch_assoc();

/* Last 30 days history */
$h = $conn->prepare("
    SELECT record_type, severity
    FROM pet_medical_history
    WHERE pet_id = ?
      AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
");
$h->bind_param("i", $pet_id);
$h->execute();
$res = $h->get_result();

/* Analysis */
$stats = [
    "High" => 0,
    "Medium" => 0,
    "Low" => 0
];
$categories = [];

while ($row = $res->fetch_assoc()) {
    $stats[$row['severity']]++;
    $categories[$row['record_type']] = true;
}

/* Monthly health status */
$healthStatus = match (true) {
    $stats['High'] > 0 => "Needs Attention",
    $stats['Medium'] >= 3 => "Monitor Closely",
    default => "Healthy"
};

/* Highlights */
$highlights = [];
if ($stats['High'] === 0) {
    $highlights[] = "No high-risk health events this month";
}
if (isset($categories['Behavior'])) {
    $highlights[] = "Behavior patterns were actively monitored";
}
if (isset($categories['Food'])) {
    $highlights[] = "Diet recommendations were reviewed";
}

/* Risk trends */
$riskTrends = [
    "High severity events" => $stats['High'],
    "Moderate severity events" => $stats['Medium'],
    "Low severity events" => $stats['Low']
];

/* Recommendations */
$recommendations = match ($healthStatus) {
    "Healthy" => [
        "Maintain current routine",
        "Continue balanced diet",
        "Regular physical activity"
    ],
    "Monitor Closely" => [
        "Observe behavior changes",
        "Ensure proper hydration",
        "Consider preventive vet consultation"
    ],
    default => [
        "Closely monitor symptoms",
        "Avoid sudden routine changes",
        "Consult a veterinarian"
    ]
};

/* Response */
echo json_encode([
    "status" => "success",
    "month" => date("F Y"),
    "pet" => [
        "name" => $pet['name'],
        "breed" => $pet['breed'],
        "age" => $pet['age'],
        "weight" => $pet['weight']
    ],
    "overall_status" => $healthStatus,
    "highlights" => $highlights,
    "risk_trends" => $riskTrends,
    "recommendations" => $recommendations,
    "disclaimer" => "This monthly summary is AI-generated and not a medical diagnosis."
]);
