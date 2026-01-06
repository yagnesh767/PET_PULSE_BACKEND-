<?php
header("Content-Type: application/json");
require_once __DIR__ . "/db.php";

$user_id = $_GET['user_id'] ?? null;
$pet_id  = $_GET['pet_id'] ?? null;

if (!$user_id || !$pet_id) {
    echo json_encode(["status" => "error", "message" => "Invalid input"]);
    exit;
}

$stmt = $conn->prepare("
    SELECT report_month, severity, overall_status, highlights, risk_trends, recommendations, created_at
    FROM monthly_reports
    WHERE user_id = ? AND pet_id = ?
    ORDER BY report_month DESC
");

$stmt->bind_param("ii", $user_id, $pet_id);
$stmt->execute();
$res = $stmt->get_result();

$reports = [];

while ($row = $res->fetch_assoc()) {
    $reports[] = [
        "month" => $row['report_month'],
        "severity" => $row['severity'],
        "overall_status" => $row['overall_status'],
        "highlights" => json_decode($row['highlights'], true),
        "risk_trends" => json_decode($row['risk_trends'], true),
        "recommendations" => json_decode($row['recommendations'], true),
        "generated_on" => $row['created_at']
    ];
}

echo json_encode([
    "status" => "success",
    "reports" => $reports
]);
