<?php
header("Content-Type: application/json");

require_once __DIR__ . "/db.php";

/* ---------- INPUT ---------- */
$lat = $_GET["lat"] ?? "";
$lng = $_GET["lng"] ?? "";

/* ---------- VALIDATION ---------- */
if ($lat === "" || $lng === "") {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Latitude and longitude are required"
    ]);
    exit;
}

$lat = (float)$lat;
$lng = (float)$lng;

if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Invalid latitude or longitude"
    ]);
    exit;
}

/* ---------- FETCH STORES ---------- */
$stmt = $conn->prepare(
    "SELECT id, name, categories, is_open,
    (
      6371 * ACOS(
        COS(RADIANS(?)) * COS(RADIANS(latitude)) *
        COS(RADIANS(longitude) - RADIANS(?)) +
        SIN(RADIANS(?)) * SIN(RADIANS(latitude))
      )
    ) AS distance
    FROM pet_stores
    WHERE verified = 1
    ORDER BY distance ASC
    LIMIT 5"
);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Database error"
    ]);
    exit;
}

$stmt->bind_param("ddd", $lat, $lng, $lat);
$stmt->execute();
$result = $stmt->get_result();

$stores = [];
while ($row = $result->fetch_assoc()) {
    $stores[] = $row;
}

/* ---------- SUCCESS ---------- */
echo json_encode([
    "status" => "success",
    "stores" => $stores
]);
?>