<?php
require_once __DIR__ . "/db.php";

/*
 This script:
 - Runs once a month
 - Generates monthly summaries for ALL premium users & pets
*/

echo "Monthly report cron started...\n";

/* Get all premium users */
$users = $conn->query("
    SELECT id FROM users WHERE is_premium = 1
");

while ($user = $users->fetch_assoc()) {
    $user_id = $user['id'];

    /* Get pets for this user */
    $pets = $conn->prepare("
        SELECT id, name FROM pets WHERE user_id = ?
    ");
    $pets->bind_param("i", $user_id);
    $pets->execute();
    $petRes = $pets->get_result();

    while ($pet = $petRes->fetch_assoc()) {
        $pet_id = $pet['id'];

        /* Analyze last 30 days */
        $hist = $conn->prepare("
            SELECT severity
            FROM pet_medical_history
            WHERE pet_id = ?
              AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        $hist->bind_param("i", $pet_id);
        $hist->execute();
        $res = $hist->get_result();

        $stats = ['High' => 0, 'Medium' => 0, 'Low' => 0];

        while ($row = $res->fetch_assoc()) {
            $stats[$row['severity']]++;
        }

        /* Determine status */
        // DB-safe severity (ENUM)
        $severity = "Low";

        if ($stats['High'] > 0) {
            $severity = "High";
        } elseif ($stats['Medium'] >= 3) {
            $severity = "Medium";
        }

        $overallStatus = match ($severity) {
            "High" => "Needs Attention",
            "Medium" => "Monitor Closely",
            default => "Healthy"
        };

        $month = date("Y-m");

        /* Highlights */
        $highlights = [];
        if ($stats['High'] === 0) {
            $highlights[] = "No high-risk health events this month";
        }
        if ($stats['Medium'] > 0) {
            $highlights[] = "Some moderate health observations were recorded";
        }

        /* Risk trends */
        $riskTrends = json_encode([
            "high" => $stats['High'],
            "medium" => $stats['Medium'],
            "low" => $stats['Low']
        ]);

        /* Recommendations */
        $recommendations = match ($severity) {
            "High" => [
                "Consult a veterinarian",
                "Monitor symptoms closely",
                "Avoid sudden routine changes"
            ],
            "Medium" => [
                "Observe behavior and appetite",
                "Ensure hydration and balanced diet"
            ],
            default => [
                "Maintain current routine",
                "Continue regular activity"
            ]
        };

        $insert = $conn->prepare("
            INSERT INTO monthly_reports
            (user_id, pet_id, report_month, severity, overall_status, highlights, risk_trends, recommendations)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                severity = VALUES(severity),
                overall_status = VALUES(overall_status),
                highlights = VALUES(highlights),
                risk_trends = VALUES(risk_trends),
                recommendations = VALUES(recommendations)
        ");

        $highlightsJson = json_encode($highlights);
        $recommendationsJson = json_encode($recommendations);

        $insert->bind_param(
            "iissssss",
            $user_id,
            $pet_id,
            $month,
            $severity,
            $overallStatus,
            $highlightsJson,
            $riskTrends,
            $recommendationsJson
        );

        $insert->execute();

        /* Log summary generation */
        $severity = $severity ?? "Low";
        $stmt = $conn->prepare("
            INSERT INTO ai_requests (user_id, pet_id, ai_type, severity)
            VALUES (?, ?, 'MonthlySummary', ?)
        ");
        $stmt->bind_param("iis", $user_id, $pet_id, $severity);
        $stmt->execute();

        echo "Generated monthly summary for Pet ID: $pet_id\n";
    }
}

echo "Monthly report cron finished.\n";
