<?php
header('Content-Type: application/json');
error_reporting(0);
ini_set('display_errors', 0);

require '../utils/db.php';

if (isset($_GET['pet_id'])) {
    $pet_id = $_GET['pet_id'];
    
    $stmt = $conn->prepare("SELECT * FROM pets WHERE id = ?");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // Alias image_url to photo consistent with list_pets.php
        if (isset($row['image_url']) && !empty($row['image_url'])) {
            $row['photo'] = $row['image_url'];
        } else {
            $row['photo'] = null;
        }

        echo json_encode([
            "status" => "success",
            "pet" => $row
        ]);
    } else {
         echo json_encode([
            "status" => "error",
            "message" => "Pet not found"
        ]);
    }

    $stmt->close();
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Missing pet_id"
    ]);
}

$conn->close();
?>
