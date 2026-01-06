<?php
// utils.php - Shared helper functions for Pet Pulse API

require_once __DIR__ . "/../db.php";

/**
 * Normalize severity to Low/Medium/High
 */
function normalizeSeverity($severity) {
    $severity = ucfirst(strtolower(trim($severity)));
    if (!in_array($severity, ['Low', 'Medium', 'High'])) {
        $severity = 'Low';
    }
    return $severity;
}

/**
 * Get pet context object
 */
function getPetContext($pet_id, $conn) {
    return [
        "pet" => fetchPet($pet_id, $conn),
        "medical" => fetchMedicalHistory($pet_id, $conn),
        "vaccines" => fetchVaccines($pet_id, $conn),
        "weight" => fetchWeightLogs($pet_id, $conn),
        "activity" => fetchActivityLogs($pet_id, $conn),
        "diet" => fetchDietLogs($pet_id, $conn),
        "grooming" => fetchGroomingLogs($pet_id, $conn),
        "ai_history" => fetchAIHistory($pet_id, $conn)
    ];
}

/**
 * Fetch basic pet info
 */
function fetchPet($pet_id, $conn) {
    $stmt = $conn->prepare("SELECT * FROM pets WHERE id = ?");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Fetch medical history
 */
function fetchMedicalHistory($pet_id, $conn) {
    $stmt = $conn->prepare("SELECT * FROM pet_medical_history WHERE pet_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Fetch vaccines (from medical history)
 */
function fetchVaccines($pet_id, $conn) {
    $stmt = $conn->prepare("SELECT * FROM pet_medical_history WHERE pet_id = ? AND record_type = 'Vaccine' ORDER BY created_at DESC");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Fetch weight logs (placeholder - assume table exists)
 */
function fetchWeightLogs($pet_id, $conn) {
    // Assuming table pet_weight_logs with columns: id, pet_id, weight, logged_at
    $stmt = $conn->prepare("SELECT * FROM pet_weight_logs WHERE pet_id = ? ORDER BY logged_at DESC");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Fetch activity logs (placeholder)
 */
function fetchActivityLogs($pet_id, $conn) {
    // Assuming table pet_activity_logs
    $stmt = $conn->prepare("SELECT * FROM pet_activity_logs WHERE pet_id = ? ORDER BY logged_at DESC");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Fetch diet logs (placeholder)
 */
function fetchDietLogs($pet_id, $conn) {
    // Assuming table pet_diet_logs
    $stmt = $conn->prepare("SELECT * FROM pet_diet_logs WHERE pet_id = ? ORDER BY logged_at DESC");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Fetch grooming logs (placeholder)
 */
function fetchGroomingLogs($pet_id, $conn) {
    // Assuming table pet_grooming_logs
    $stmt = $conn->prepare("SELECT * FROM pet_grooming_logs WHERE pet_id = ? ORDER BY logged_at DESC");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Fetch AI history
 */
function fetchAIHistory($pet_id, $conn) {
    $stmt = $conn->prepare("SELECT * FROM ai_requests WHERE pet_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Calculate AI confidence score
 */
function calculateConfidence($pet_id, $conn) {
    $context = getPetContext($pet_id, $conn);
    $score = 0.5; // base

    // Data completeness
    if ($context['pet']) $score += 0.1;
    if (!empty($context['medical'])) $score += 0.1;
    if (!empty($context['weight'])) $score += 0.1;
    if (!empty($context['activity'])) $score += 0.1;

    // Recency (last 30 days)
    $recent = false;
    foreach ($context['medical'] as $m) {
        if (strtotime($m['created_at']) > strtotime('-30 days')) {
            $recent = true;
            break;
        }
    }
    if ($recent) $score += 0.1;

    // Breed data
    if ($context['pet']['breed']) $score += 0.1;

    return min(1.0, $score);
}

/**
 * Get pet health timeline
 */
function getPetTimeline($pet_id, $conn) {
    $timeline = [];

    // Medical history
    $stmt = $conn->prepare("SELECT created_at, record_type, title FROM pet_medical_history WHERE pet_id = ?");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
    $med = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($med as $m) {
        $timeline[] = [
            'date' => $m['created_at'],
            'event' => $m['record_type'] . ': ' . $m['title']
        ];
    }

    // AI requests
    $stmt = $conn->prepare("SELECT created_at, ai_type, severity FROM ai_requests WHERE pet_id = ?");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
    $ai = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($ai as $a) {
        $timeline[] = [
            'date' => $a['created_at'],
            'event' => 'AI ' . $a['ai_type'] . ': ' . $a['severity']
        ];
    }

    // Reminders
    $stmt = $conn->prepare("SELECT scheduled_at, reminder_type, title FROM pet_reminders WHERE pet_id = ?");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
    $rem = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($rem as $r) {
        $timeline[] = [
            'date' => $r['scheduled_at'],
            'event' => $r['reminder_type'] . ' Reminder: ' . $r['title']
        ];
    }

    // Sort by date
    usort($timeline, function($a, $b) {
        return strtotime($a['date']) - strtotime($b['date']);
    });

    return $timeline;
}

/**
 * Get AI rules
 */
function getAIRules($module, $pet_type, $breed, $conn) {
    $stmt = $conn->prepare("SELECT rule_json FROM ai_rules WHERE module = ? AND (pet_type = ? OR pet_type = 'all') AND (breed = ? OR breed = 'all')");
    $stmt->bind_param("sss", $module, $pet_type, $breed);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    return array_column($result, 'rule_json');
}

/**
 * Call Python AI service
 */
function callPythonAI(string $task, string $mediaPath, int $petId): ?array
{
    $endpoints = [
        "behavior_analysis" => "http://127.0.0.1:8003/analyze-behavior",
        "symptom_analysis"  => "http://127.0.0.1:8000/predict-severity",
        "vet_chat"          => "http://127.0.0.1:8001/vet-chat"
    ];

    if (!isset($endpoints[$task])) {
        return null;
    }

    $payload = json_encode([
        "task" => $task,
        "pet_id" => $petId,
        "media_path" => $mediaPath
    ]);

    $ch = curl_init($endpoints[$task]);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 5
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || !$response) {
        return null;
    }

    $decoded = json_decode($response, true);

    if (!is_array($decoded)) {
        return null;
    }

    return $decoded;
}