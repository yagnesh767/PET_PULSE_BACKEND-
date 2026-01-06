<?php
ini_set('display_errors', 0);
error_reporting(0);
header("Content-Type: application/json");

require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/mailer.php";

/* ---------- INPUT ---------- */
$data = json_decode(file_get_contents("php://input"), true);
$email = strtolower(trim($data["email"] ?? ""));

/* ---------- VALIDATION ---------- */
if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        "status" => "success",
        "message" => "If the email exists, a reset OTP has been sent"
    ]);
    exit;
}

/* ---------- CHECK USER ---------- */
$stmt = $conn->prepare(
    "SELECT id, is_verified FROM users WHERE email = ?"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

/* Do NOT reveal account existence */
if ($result->num_rows === 0) {
    echo json_encode([
        "status" => "success",
        "message" => "If the email exists, a reset OTP has been sent"
    ]);
    exit;
}

$user = $result->fetch_assoc();

/* ---------- BLOCK UNVERIFIED USERS ---------- */
if ((int)$user["is_verified"] === 0) {
    echo json_encode([
        "status" => "success",
        "message" => "If the email exists, a reset OTP has been sent"
    ]);
    exit;
}

/* ---------- GENERATE OTP ---------- */
$otp = (string) random_int(100000, 999999);
$expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

$update = $conn->prepare(
    "UPDATE users
     SET reset_otp = ?, reset_otp_expiry = ?
     WHERE email = ?"
);
$update->bind_param("sss", $otp, $expiry, $email);
$update->execute();

/* ---------- SEND OTP ---------- */
sendOTP($email, $otp, "reset");

/* ---------- RESPONSE ---------- */
echo json_encode([
    "status" => "success",
    "message" => "If the email exists, a reset OTP has been sent"
]);
