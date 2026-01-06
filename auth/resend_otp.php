<?php
header("Content-Type: application/json");
error_reporting(0);

require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/mailer.php";

$data = json_decode(file_get_contents("php://input"), true);
$email = strtolower(trim($data["email"] ?? ""));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["status"=>"error","message"=>"Invalid email"]);
    exit;
}

$otp = (string) random_int(100000, 999999);
$exp = date("Y-m-d H:i:s", strtotime("+10 minutes"));

$stmt = $conn->prepare(
    "UPDATE users
     SET verification_code = ?, verification_expiry = ?
     WHERE email = ? AND is_verified = 0"
);
$stmt->bind_param("sss", $otp, $exp, $email);
$stmt->execute();

if ($stmt->affected_rows === 0) {
    echo json_encode([
        "status"=>"error",
        "message"=>"Account already verified or email not found"
    ]);
    exit;
}

sendOTP($email, $otp, "signup");

echo json_encode([
    "status"=>"success",
    "message"=>"OTP resent successfully"
]);
