<?php
function getCrossAIContext($conn, $pet_id) {

    // 1. Latest AI results
    $ai = [];
    $stmt = $conn->prepare("
        SELECT ai_type, severity, confidence 
        FROM ai_requests 
        WHERE pet_id = ?
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $ai[$row['ai_type']] = $row;
    }

    // 2. Latest weight
    $weight = null;
    $w = $conn->prepare("
        SELECT weight 
        FROM pet_weight_logs 
        WHERE pet_id = ?
        ORDER BY logged_at DESC LIMIT 1
    ");
    $w->bind_param("i", $pet_id);
    $w->execute();
    $weight = $w->get_result()->fetch_assoc();

    // 3. Activity (last 7 days)
    $activity = null;
    $a = $conn->prepare("
        SELECT SUM(duration_minutes) as total
        FROM activity_logs
        WHERE pet_id = ?
        AND activity_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ");
    $a->bind_param("i", $pet_id);
    $a->execute();
    $activity = $a->get_result()->fetch_assoc();

    return [
        "ai" => $ai,
        "weight" => $weight,
        "activity" => $activity
    ];
}