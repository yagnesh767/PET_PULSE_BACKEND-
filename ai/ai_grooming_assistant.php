<?php
header("Content-Type: application/json");
require_once "db.php";
require_once "utils.php";

$data = json_decode(file_get_contents("php://input"), true);
$petId = $data['pet_id'] ?? null;
$user_id = $data['user_id'] ?? null;

if (!$petId || !$user_id) {
    echo json_encode(["status" => "error", "message" => "Pet ID and User ID required"]);
    exit;
}

/* ---------------------------------------------------
   1. FETCH PET BASIC DETAILS
--------------------------------------------------- */
$stmt = $conn->prepare("
    SELECT name, breed, age, pet_type, user_id
    FROM pets
    WHERE id = ?
");
$stmt->bind_param("i", $petId);
$stmt->execute();
$pet = $stmt->get_result()->fetch_assoc();

if (!$pet) {
    echo json_encode(["status" => "error", "message" => "Pet not found"]);
    exit;
}

/* Multi-pet isolation check */
if ($pet['user_id'] !== $user_id) {
    echo json_encode(["status" => "error", "message" => "Unauthorized pet access"]);
    exit;
}

/* ---------------------------------------------------
   2. BREED → GROOMING PROFILE (AI CORE)
--------------------------------------------------- */
$breedProfiles = [
    "Golden Retriever" => [
        "coat" => "Double",
        "shedding" => "High",
        "ears" => "Floppy"
    ],
    "Labrador Retriever" => [
        "coat" => "Short",
        "shedding" => "Medium",
        "ears" => "Floppy"
    ],
    "German Shepherd" => [
        "coat" => "Double",
        "shedding" => "High",
        "ears" => "Pointed"
    ],
    "Pug" => [
        "coat" => "Short",
        "shedding" => "Medium",
        "ears" => "Folded"
    ]
];

/* fallback */
$profile = $breedProfiles[$pet['breed']] ?? [
    "coat" => "Medium",
    "shedding" => "Medium",
    "ears" => "Normal"
];

/* ---------------------------------------------------
   3. MEDICAL HISTORY REFINEMENT
--------------------------------------------------- */
$skinSensitive = false;

$hist = $conn->prepare("
    SELECT record_type
    FROM pet_medical_history
    WHERE pet_id = ?
    AND record_type IN ('Skin','Allergy')
    AND created_at >= NOW() - INTERVAL 90 DAY
");
$hist->bind_param("i", $petId);
$hist->execute();
$historyResult = $hist->get_result();

if ($historyResult->num_rows > 0) {
    $skinSensitive = true;
}

/* ---------------------------------------------------
   4. SEASONAL LOGIC
--------------------------------------------------- */
$month = date("n");
$isSheddingSeason = in_array($month, [3,4,5,9,10]);

/* ---------------------------------------------------
   5. BUILD GROOMING TASKS (AI OUTPUT)
--------------------------------------------------- */
$tasks = [];

/* Brushing */
$brushingFreq = "2–3 times per week";
if ($profile['shedding'] === "High") {
    $brushingFreq = $isSheddingSeason ? "5 times per week" : "3–4 times per week";
}

$tasks[] = [
    "task" => "Brushing",
    "frequency" => $brushingFreq,
    "reason" => "Breed-specific shedding pattern",
    "premium" => false
];

/* Bathing */
$bathingFreq = $skinSensitive ? "Once every 8 weeks" : "Once every 4–6 weeks";
$tasks[] = [
    "task" => "Bathing",
    "frequency" => $bathingFreq,
    "reason" => $skinSensitive ? "Sensitive skin detected" : "Routine hygiene",
    "premium" => false
];

/* Ear Cleaning */
if ($profile['ears'] === "Floppy") {
    $tasks[] = [
        "task" => "Ear Cleaning",
        "frequency" => "Once per week",
        "reason" => "Floppy ears prone to infection",
        "premium" => false
    ];
}

/* Nail Trimming (Premium) */
$tasks[] = [
    "task" => "Nail Trimming",
    "frequency" => "Once every 3 weeks",
    "reason" => "Paw health maintenance",
    "premium" => true
];

/* ---------------------------------------------------
   6. CREATE GROOMING REMINDER (IF NONE EXISTS)
--------------------------------------------------- */
$checkReminder = $conn->prepare("
    SELECT id FROM pet_reminders
    WHERE pet_id = ? AND reminder_type = 'Grooming' AND scheduled_at > NOW()
");
$checkReminder->bind_param("i", $petId);
$checkReminder->execute();
if ($checkReminder->get_result()->num_rows === 0) {
    $scheduled_at = date('Y-m-d H:i:s', strtotime('+3 days'));
    $insertReminder = $conn->prepare("
        INSERT INTO pet_reminders
        (user_id, pet_id, reminder_type, title, message, scheduled_at)
        VALUES (?, ?, 'Grooming', ?, ?, ?)
    ");
    $title = "Grooming Reminder";
    $message = "{$pet['name']}'s grooming is due in 3 days.";
    $insertReminder->bind_param("iisss", $pet['user_id'], $petId, $title, $message, $scheduled_at);
    $insertReminder->execute();
}

/* ---------------------------------------------------
   7. FINAL RESPONSE
--------------------------------------------------- */
$response = [
    "status" => "success",
    "pet" => [
        "name" => $pet['name'],
        "breed" => $pet['breed'],
        "age" => $pet['age'],
        "coat_type" => $profile['coat']
    ],
    "ai_overview" => "Personalized grooming plan generated based on breed, coat type, medical history, and season.",
    "grooming_tasks" => $tasks,
    "seasonal_tips" => [
        "Increase brushing during shedding season",
        "Inspect coat after outdoor activities",
        "Keep coat dry during monsoon"
    ],
    "disclaimer" => "This is not a medical diagnosis."
];

echo json_encode($response, JSON_PRETTY_PRINT);
