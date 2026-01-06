<?php
header("Content-Type: application/json");
error_reporting(0);

require_once __DIR__ . "/../db.php";

$data = json_decode(file_get_contents("php://input"), true);
$email = strtolower(trim($data["email"] ?? ""));
$otp   = trim($data["otp"] ?? "");

if ($email === "" || $otp === "") {
    http_response_code(400);
    echo json_encode(["status"=>"error","message"=>"Email and OTP required"]);
    exit;
}

$stmt = $conn->prepare(
    "SELECT verification_code, verification_expiry, is_verified
     FROM users WHERE email = ?"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    echo json_encode(["status"=>"error","message"=>"Invalid OTP"]);
    exit;
}

$user = $res->fetch_assoc();

if ($user["is_verified"] == 1) {
    echo json_encode(["status"=>"success","message"=>"Already verified"]);
    exit;
}

if (
    $user["verification_code"] !== $otp ||
    strtotime($user["verification_expiry"]) < time()
) {
    echo json_encode(["status"=>"error","message"=>"Invalid or expired OTP"]);
    exit;
}

$upd = $conn->prepare(
    "UPDATE users
     SET is_verified = 1,
         verification_code = NULL,
         verification_expiry = NULL
     WHERE email = ?"
);
$upd->bind_param("s", $email);
$upd->execute();

echo json_encode([
    "status"=>"success",
    "message"=>"Email verified successfully"
]);
