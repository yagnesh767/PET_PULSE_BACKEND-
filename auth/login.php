<?php
ob_clean();
header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../utils/db.php";

$data = json_decode(file_get_contents("php://input"), true);

$email = strtolower(trim($data["email"] ?? ""));
$password = $data["password"] ?? "";

if ($email === "" || $password === "") {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Email and password required"
    ]);
    exit;
}

$stmt = $conn->prepare(
    "SELECT id, full_name, password, is_verified, is_premium
     FROM users WHERE email = ?"
);

$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(401);
    echo json_encode([
        "status" => "error",
        "message" => "Invalid credentials"
    ]);
    exit;
}

$user = $result->fetch_assoc();

if (!password_verify($password, $user["password"])) {
    http_response_code(401);
    echo json_encode([
        "status" => "error",
        "message" => "Invalid credentials"
    ]);
    exit;
}

if ((int)$user["is_verified"] !== 1) {
    http_response_code(403);
    echo json_encode([
        "status" => "error",
        "message" => "Email not verified"
    ]);
    exit;
}

echo json_encode([
    "status" => "success",
    "data" => [
        "user_id" => (int)$user["id"],
        "full_name" => $user["full_name"],
        "is_premium" => (int)$user["is_premium"]
    ]
]);
exit;
