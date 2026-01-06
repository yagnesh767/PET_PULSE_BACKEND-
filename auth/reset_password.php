<?php
ini_set('display_errors', 0);
error_reporting(0);
header("Content-Type: application/json");

require_once __DIR__ . "/../db.php";

/* ---------- INPUT ---------- */
$data = json_decode(file_get_contents("php://input"), true);

$email       = strtolower(trim($data["email"] ?? ""));
$newPassword = $data["new_password"] ?? "";

/* ---------- VALIDATION ---------- */
if ($email === "" || $newPassword === "") {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request"
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request"
    ]);
    exit;
}

if (strlen($newPassword) < 6) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Password must be at least 6 characters"
    ]);
    exit;
}

/* ---------- VERIFY RESET OTP WAS VERIFIED ---------- */
$stmt = $conn->prepare(
    "SELECT reset_otp_verified
     FROM users
     WHERE email = ?"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request"
    ]);
    exit;
}

$user = $result->fetch_assoc();

if ((int)$user["reset_otp_verified"] !== 1) {
    http_response_code(403);
    echo json_encode([
        "status" => "error",
        "message" => "Reset OTP not verified"
    ]);
    exit;
}

/* ---------- UPDATE PASSWORD ---------- */
$newHash = password_hash($newPassword, PASSWORD_BCRYPT);

$update = $conn->prepare(
    "UPDATE users
     SET password = ?,
         reset_otp = NULL,
         reset_otp_expiry = NULL,
         reset_otp_verified = 0
     WHERE email = ?"
);
$update->bind_param("ss", $newHash, $email);
$update->execute();

/* ---------- SUCCESS ---------- */
echo json_encode([
    "status" => "success",
    "message" => "Password reset successful"
]);
