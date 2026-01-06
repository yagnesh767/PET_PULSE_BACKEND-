<?php
header("Content-Type: application/json");
error_reporting(0);

require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/mailer.php";

$data = json_decode(file_get_contents("php://input"), true);

$full_name = trim($data["full_name"] ?? "");
$email     = strtolower(trim($data["email"] ?? ""));
$password  = $data["password"] ?? "";

if ($full_name === "" || $email === "" || $password === "") {
    http_response_code(400);
    echo json_encode(["status"=>"error","message"=>"All fields are required"]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["status"=>"error","message"=>"Invalid email"]);
    exit;
}

$check = $conn->prepare("SELECT id, is_verified FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
$res = $check->get_result();

if ($res->num_rows > 0) {
    $u = $res->fetch_assoc();
    echo json_encode([
        "status"=>"error",
        "message"=>$u["is_verified"] ? "Email already registered" : "Account exists but not verified"
    ]);
    exit;
}

$hash = password_hash($password, PASSWORD_BCRYPT);
$otp  = (string) random_int(100000, 999999);
$exp  = date("Y-m-d H:i:s", strtotime("+10 minutes"));

$ins = $conn->prepare(
    "INSERT INTO users (full_name,email,password,verification_code,verification_expiry,is_verified)
     VALUES (?,?,?,?,?,0)"
);
$ins->bind_param("sssss", $full_name, $email, $hash, $otp, $exp);

if (!$ins->execute()) {
    http_response_code(500);
    echo json_encode(["status"=>"error","message"=>"Registration failed"]);
    exit;
}

sendOTP($email, $otp, "signup");

echo json_encode([
    "status"=>"success",
    "message"=>"OTP sent. Please verify."
]);
