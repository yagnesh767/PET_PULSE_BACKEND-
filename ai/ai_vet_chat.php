<?php
header("Content-Type: application/json");
require "db.php";
require "emergency_evaluator.php";

$data = json_decode(file_get_contents("php://input"), true);

$user_id = $data['user_id'];
$pet_id = $data['pet_id'];
$message = trim($data['message']);

if (!$message) {
    http_response_code(400);
    echo json_encode(["status"=>"error","message"=>"Message required"]);
    exit;
}

// Fetch pet details
$petStmt = $conn->prepare("
  SELECT name, pet_type, breed, age
  FROM pets
  WHERE id = ?
");
$petStmt->bind_param("i", $pet_id);
$petStmt->execute();
$pet = $petStmt->get_result()->fetch_assoc();
$pet_type = $pet['pet_type'];

// Get or create session
$session_id = null;
$sessionStmt = $conn->prepare("
  SELECT id FROM ai_chat_sessions
  WHERE user_id = ? AND pet_id = ?
  ORDER BY created_at DESC LIMIT 1
");
$sessionStmt->bind_param("ii", $user_id, $pet_id);
$sessionStmt->execute();
$sessionStmt->bind_result($session_id);
$sessionStmt->fetch();
$sessionStmt->close();

if (!$session_id) {
  $createSession = $conn->prepare("
    INSERT INTO ai_chat_sessions (user_id, pet_id)
    VALUES (?, ?)
  ");
  $createSession->bind_param("ii", $user_id, $pet_id);
  $createSession->execute();
  $session_id = $createSession->insert_id;
  $createSession->close();
}

// Save user message
$user_message = $message;
$saveUserMsg = $conn->prepare("
  INSERT INTO ai_chat_messages (session_id, sender, message)
  VALUES (?, 'USER', ?)
");
$saveUserMsg->bind_param("is", $session_id, $user_message);
$saveUserMsg->execute();
$saveUserMsg->close();

// Build medical context
$context = "Recent medical history:\n";
$histStmt = $conn->prepare("
    SELECT description, severity
    FROM pet_medical_history
    WHERE pet_id = ?
    ORDER BY created_at DESC
    LIMIT 3
");
$histStmt->bind_param("i", $pet_id);
$histStmt->execute();
$result = $histStmt->get_result();
$lastSeverity = "LOW";
while ($row = $result->fetch_assoc()) {
    $context .= "- {$row['description']} (Severity: {$row['severity']})\n";
    $lastSeverity = $row['severity'];
}
$histStmt->close();

// Call the AI Vet Agent
$payload = json_encode([
    "pet_type" => $pet_type,
    "medical_history" => $context,
    "last_severity" => $lastSeverity,
    "user_message" => $user_message
]);

$ch = curl_init("http://127.0.0.1:8001/vet-chat");

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
    CURLOPT_TIMEOUT => 10,
    CURLOPT_CONNECTTIMEOUT => 5
]);

$response = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if (curl_errno($ch) || $http !== 200) {
    $ai_reply = "I'm unable to respond right now. Please consult a veterinarian.";
} else {
    $decoded = json_decode($response, true);
    $ai_reply = $decoded['reply'] ?? "Please consult a veterinarian.";
}

curl_close($ch);

// Evaluate emergency
$emergency = evaluateEmergency($conn, $context, $pet);

// Append emergency guidance if needed
if ($emergency['emergency']) {
    $emergencyText =
        "Based on the current information, I recommend seeking veterinary care soon. "
      . "Would you like me to help you find nearby veterinary clinics?";
    $ai_reply .= " " . $emergencyText;

    // Log emergency event
    $stmt = $conn->prepare("
      INSERT INTO ai_emergency_events (user_id, pet_id, reason)
      VALUES (?, ?, ?)
    ");
    $stmt->bind_param("iis", $user_id, $pet_id, implode(", ", $emergency['reasons']));
    $stmt->execute();

    // Save memory for emergency
    require_once "memory_writer.php";
    saveOrUpdateMemory(
      $conn,
      $pet_id,
      'emergency_event',
      'recent_emergency',
      'High-risk health event detected',
      0.8
    );
}

// Save AI reply
$saveAiMsg = $conn->prepare("
    INSERT INTO ai_chat_messages (session_id, sender, message)
    VALUES (?, 'AI', ?)
");
$saveAiMsg->bind_param("is", $session_id, $ai_reply);
$saveAiMsg->execute();
$saveAiMsg->close();

// Return to Android
echo json_encode([
    "status" => "success",
    "reply"  => $ai_reply,
    "emergency" => $emergency['emergency'],
    "emergency_reasons" => $emergency['reasons'],
    "disclaimer" => "This is not a medical diagnosis."
]);
