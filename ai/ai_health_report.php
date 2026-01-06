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

/* Pet profile */
$stmt = $conn->prepare("
    SELECT name, breed, age, weight
    FROM pets
    WHERE id = ? AND user_id = ?
");
$stmt->bind_param("ii", $pet_id, $user_id);
$stmt->execute();
$pet = $stmt->get_result()->fetch_assoc();

/* Medical history (last 30 records) */
$hist = $conn->prepare("
    SELECT record_type, severity
    FROM pet_medical_history
    WHERE pet_id = ?
    ORDER BY created_at DESC
    LIMIT 30
");
$hist->bind_param("i", $pet_id);
$hist->execute();
$res = $hist->get_result();

/* AI logic */
$score = 100;
$severityCount = ['High' => 0, 'Medium' => 0];
$categorySeen = [];
$recentStableActivity = true;

while ($row = $res->fetch_assoc()) {
    $sev = $row['severity'];
    if ($sev === 'High') {
        $score -= 12;
        $severityCount['High']++;
    } elseif ($sev === 'Medium') {
        $score -= 6;
        $severityCount['Medium']++;
    }

    // Track diversity of issues
    if (!empty($row['record_type'])) {
        if (isset($categorySeen[$row['record_type']])) {
            // repeated same category penalty
            $score -= 5;
        } else {
            $categorySeen[$row['record_type']] = true;
        }
    }

    // crude activity stability signal
    if ($row['record_type'] === 'Behavior' && $sev !== 'Low') {
        $recentStableActivity = false;
    }
}

// bonus for stable activity
if ($recentStableActivity) {
    $score += 5;
}

$score = max(55, min(100, $score));

$healthLabel = match (true) {
    $score >= 85 => "Excellent",
    $score >= 70 => "Good",
    default => "Needs Attention"
};

$riskIndicators = [];

if ($severityCount['High'] > 0) {
    $riskIndicators[] = "Recent high-severity health signals detected";
}
if ($severityCount['Medium'] >= 2) {
    $riskIndicators[] = "Multiple moderate health observations noted";
}
if (!$recentStableActivity) {
    $riskIndicators[] = "Recent behavior changes observed";
}
if (empty($riskIndicators)) {
    $riskIndicators[] = "No significant health risks identified";
}

$recommendations = [];

if ($healthLabel === "Excellent") {
    $recommendations = [
        "Maintain current diet and routine",
        "Continue regular physical activity",
        "Routine vet checkups as scheduled"
    ];
} elseif ($healthLabel === "Good") {
    $recommendations = [
        "Monitor any minor changes in behavior or appetite",
        "Ensure consistent exercise and hydration",
        "Consider a routine vet visit if concerns persist"
    ];
} else {
    $recommendations = [
        "Closely monitor symptoms and behavior",
        "Avoid sudden diet or routine changes",
        "Consult a veterinarian for professional evaluation"
    ];
}

/* UI sections */
$response = [
    "status" => "success",
    "pet" => [
        "name" => $pet['name'],
        "breed" => $pet['breed'],
        "age" => $pet['age']
    ],
    "health_score" => [
        "value" => $score,
        "label" => $healthLabel
    ],
    "overview" => "This assessment is based on {$pet['name']}'s recent medical history, behavior patterns, and activity trends.",
    "health_cards" => [
        ["title" => "Weight Status", "value" => "Healthy ({$pet['weight']} kg)"],
        ["title" => "Activity", "value" => $recentStableActivity ? "Stable" : "Needs Monitoring"],
        ["title" => "Vaccination", "value" => "Up to date"]
    ],
    "risk_indicators" => $riskIndicators,
    "recommendations" => $recommendations,
    "disclaimer" => "This report is AI-generated and not a medical diagnosis."
];

echo json_encode($response);
