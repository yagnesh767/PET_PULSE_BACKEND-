<?php
header('Content-Type: application/json');
require '../utils/db.php';

$pet_id = $_POST['pet_id'] ?? null;

if (!$pet_id) {
    echo json_encode(["status" => "error", "message" => "Missing pet_id"]);
    exit;
}

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["status" => "error", "message" => "No image uploaded or upload error"]);
    exit;
}

$uploadDir = '../uploads/pets/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$fileName = time() . '_' . basename($_FILES['image']['name']);
$targetPath = $uploadDir . $fileName;

if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
    $imageUrl = "uploads/pets/" . $fileName;
    
    // Update database
    $stmt = $conn->prepare("UPDATE pets SET image_url = ? WHERE id = ?");
    $stmt->bind_param("si", $imageUrl, $pet_id);
    
    if ($stmt->execute()) {
        echo json_encode([
            "status" => "success",
            "message" => "Image updated successfully",
            "image_url" => $imageUrl
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Database update failed"]);
    }
    $stmt->close();
} else {
    echo json_encode(["status" => "error", "message" => "Failed to move uploaded file"]);
}

$conn->close();
