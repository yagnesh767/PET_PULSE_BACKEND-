<?php
ini_set('display_errors', 0);
error_reporting(0);
header("Content-Type: application/json");

require_once __DIR__ . "/../db.php";

/* ---------- INPUT ---------- */
$data = json_decode(file_get_contents("php://input"), true);

$email = strtolower(trim($data["email"] ?? ""));
$otp   = trim($data["otp"] ?? "");

/* ---------- VALIDATION ---------- */
if ($email === "" || $otp === "") {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request"
    ]);
    exit;
}

/* ---------- FETCH RESET OTP ---------- */
$stmt = $conn->prepare(
    "SELECT reset_otp, reset_otp_expiry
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
        "message" => "Invalid OTP"
    ]);
    exit;
}

$user = $result->fetch_assoc();

/* ---------- OTP CHECK ---------- */
if (
    empty($user["reset_otp"]) ||
    $user["reset_otp"] !== $otp
) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Invalid OTP"
    ]);
    exit;
}

/* ---------- EXPIRY CHECK ---------- */
if (strtotime($user["reset_otp_expiry"]) < time()) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "OTP expired"
    ]);
    exit;
}

/* ---------- MARK RESET OTP VERIFIED ---------- */
$update = $conn->prepare(
    "UPDATE users
     SET reset_otp_verified = 1
     WHERE email = ?"
);
$update->bind_param("s", $email);
$update->execute();

/* ---------- SUCCESS ---------- */
echo json_encode([
    "status" => "success",
    "message" => "Reset OTP verified"
]);
