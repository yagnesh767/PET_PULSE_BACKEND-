<?php
header("Content-Type: application/json");

require "db.php";

// 1. Read input
$input = json_decode(file_get_contents("php://input"), true);

$pet_id   = $input['pet_id'] ?? 0;
$pet_type = trim($input['pet_type'] ?? '');
$symptoms = $input['symptoms'] ?? [];

if ($pet_id <= 0 || empty($pet_type) || !is_array($symptoms) || count($symptoms) == 0) {
    echo json_encode([
        "status" => "error",
        "message" => "pet_id, pet_type and symptoms are required"
    ]);
    exit;
}

// 2. Prepare AI payload
$payload = json_encode([
    "pet_type" => $pet_type,
    "symptoms" => array_values($symptoms)
]);

// 3. Call Python AI service
$ch = curl_init("http://127.0.0.1:8000/predict-severity");

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => ["Content-Type: application/json"],
    CURLOPT_TIMEOUT        => 5,   // VERY IMPORTANT
    CURLOPT_CONNECTTIMEOUT => 3
]);

$ai_response = curl_exec($ch);
$http_code   = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if (curl_errno($ch) || $http_code !== 200) {
    curl_close($ch);
    echo json_encode([
        "status" => "error",
        "message" => "AI service unavailable"
    ]);
    exit;
}

curl_close($ch);

$ai_data = json_decode($ai_response, true);

// 4. Validate AI response
if (!isset($ai_data['severity'], $ai_data['advice'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid AI response"
    ]);
    exit;
}

$severity = strtoupper($ai_data['severity']);
$advice   = trim($ai_data['advice']);

// Get owner user_id for the pet (safe fallback to 0)
$user_id = 0;
$userStmt = $conn->prepare("SELECT user_id FROM pets WHERE id = ? LIMIT 1");
if ($userStmt) {
    $userStmt->bind_param("i", $pet_id);
    $userStmt->execute();
    $userStmt->bind_result($user_id);
    $userStmt->fetch();
    $userStmt->close();
}

// Emergency flow: create vet alert and user notification for high-severity cases
$isEmergency = in_array($severity, ["HIGH", "CRITICAL"]);

if ($isEmergency) {

    // 1. Create vet alert
    $alertMsg = "Emergency detected for pet ID $pet_id. Immediate veterinary attention recommended.";

    $alertStmt = $conn->prepare("\n        INSERT INTO vet_alerts (pet_id, user_id, severity, message)\n        VALUES (?, ?, ?, ?)\n    ");
    if ($alertStmt) {
        $alertStmt->bind_param("iiss", $pet_id, $user_id, $severity, $alertMsg);
        $alertStmt->execute();
        $alertStmt->close();
    }

    // 2. Create user notification
    $notifTitle = "Emergency Alert";
    $notifMsg   = "Your pet requires immediate veterinary attention.";

    $notifStmt = $conn->prepare("\n        INSERT INTO notifications (user_id, title, message)\n        VALUES (?, ?, ?)\n    ");
    if ($notifStmt) {
        $notifStmt->bind_param("iss", $user_id, $notifTitle, $notifMsg);
        $notifStmt->execute();
        $notifStmt->close();
    }

}

// 5. Save to database
$stmt = $conn->prepare("
    INSERT INTO pet_medical_history
    (pet_id, record_type, title, description, severity)
    VALUES (?, 'AI', 'AI Symptom Analysis', ?, ?)
");

$description = "Symptoms: " . implode(", ", $symptoms) . ". Advice: " . $advice;

$stmt->bind_param("iss", $pet_id, $description, $severity);

if (!$stmt->execute()) {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to save medical record"
    ]);
    exit;
}

// 6. Return response to Android
echo json_encode([
    "status"   => "success",
    "severity" => $severity,
    "advice"   => $advice
]);