<?php
header("Content-Type: application/json");

require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/../utils/utils.php";

/* -----------------------------
   UPLOAD DIRECTORY
------------------------------ */
$uploadDir = __DIR__ . "/../uploads/behavior/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

/* -----------------------------
   INPUT VALIDATION
------------------------------ */
$user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
$pet_id  = isset($_POST['pet_id']) ? (int)$_POST['pet_id'] : 0;

if ($user_id <= 0 || $pet_id <= 0 || !isset($_FILES['media'])) {
    echo json_encode([
        "status" => "error",
        "message" => "user_id, pet_id and media are required"
    ]);
    exit;
}

/* -----------------------------
   VERIFY USER EXISTS
------------------------------ */
$userCheck = $conn->prepare("SELECT id FROM users WHERE id = ?");
$userCheck->bind_param("i", $user_id);
$userCheck->execute();
$userCheck->store_result();

if ($userCheck->num_rows === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid user_id"
    ]);
    exit;
}

/* -----------------------------
   VERIFY PET OWNERSHIP
------------------------------ */
$petCheck = $conn->prepare("
    SELECT id FROM pets 
    WHERE id = ? AND user_id = ?
");
$petCheck->bind_param("ii", $pet_id, $user_id);
$petCheck->execute();
$petCheck->store_result();

if ($petCheck->num_rows === 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid pet_id for this user"
    ]);
    exit;
}

/* -----------------------------
   FILE VALIDATION
------------------------------ */
$file = $_FILES['media'];
$allowedTypes = ['image/jpeg', 'image/png', 'video/mp4'];

if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode([
        "status" => "error",
        "message" => "Unsupported file type"
    ]);
    exit;
}

/* -----------------------------
   SAVE FILE
------------------------------ */
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$filename = uniqid("behavior_", true) . "." . $ext;
$filepath = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $filepath)) {
    echo json_encode([
        "status" => "error",
        "message" => "File upload failed"
    ]);
    exit;
}

/* -----------------------------
   CALL PYTHON BEHAVIOR AI
------------------------------ */
$ai_result = callPythonAI("behavior_analysis", $filepath, $pet_id);

if (!$ai_result || !isset($ai_result['behavior'])) {
    echo json_encode([
        "status" => "error",
        "message" => "AI service unavailable"
    ]);
    exit;
}

$behavior = $ai_result['behavior'];
$explanation = $ai_result['explanation'] 
    ?? "Your pet appears to be behaving normally.";

$indicators = !empty($ai_result['indicators'])
    ? $ai_result['indicators']
    : [
        "activity_level" => $behavior === "Lethargy" ? "Low" : "Moderate",
        "body_posture"   => $behavior === "Stress" ? "Slightly tense" : "Relaxed",
        "vocalization"   => "None detected",
        "movement"       => $behavior === "Stress" ? "Repetitive" : "Normal"
    ];

/* -----------------------------
   MAP BEHAVIOR → SEVERITY
------------------------------ */
$confidence = isset($ai_result['confidence'])
    ? (float)$ai_result['confidence']
    : 0.0;

if ($behavior === "Aggression") {
    $severity = "High";
} elseif ($confidence >= 0.80) {
    $severity = "High";
} elseif ($confidence >= 0.50) {
    $severity = "Medium";
} else {
    $severity = "Low";
}

/* FINAL SAFETY GUARD */
if (!in_array($severity, ["Low", "Medium", "High"])) {
    $severity = "Low";
}

/* FINAL SAFETY GUARD */
if (!in_array($severity, ["Low", "Medium", "High"])) {
    $severity = "Low";
}

/* -----------------------------
   SAVE AI REQUEST
------------------------------ */
$stmt = $conn->prepare("
    INSERT INTO ai_requests (user_id, pet_id, ai_type, severity)
    VALUES (?, ?, 'BehaviorAnalyzer', ?)
");
$stmt->bind_param("iis", $user_id, $pet_id, $severity);
$stmt->execute();

/* -----------------------------
   SAVE MEDICAL HISTORY
------------------------------ */
$title = "AI Behavior Analysis";
$desc  = "Behavior detected: " . $behavior;

$stmt2 = $conn->prepare("
    INSERT INTO pet_medical_history
    (pet_id, record_type, title, description, severity)
    VALUES (?, 'Behavior', ?, ?, ?)
");
$stmt2->bind_param("isss", $pet_id, $title, $desc, $severity);
$stmt2->execute();

/* -----------------------------
   RESPONSE
------------------------------ */
$behaviorLabel = match ($behavior) {
    "Stress"     => "Mild Anxiety Detected",
    "Lethargy"   => "Low Energy / Lethargy",
    "Aggression" => "Aggressive Behavior Detected",
    default      => "Normal Behavior"
};

echo json_encode([
    "status" => "success",
    "behavior_label" => $behaviorLabel,
    "severity" => $severity,
    "summary" => $explanation,
    "indicators" => $indicators,
    "disclaimer" => "This is not a medical diagnosis.",
    "media_url" => "uploads/behavior/" . $filename
]);
