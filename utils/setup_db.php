<?php
// Safely add column if not exists
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "petpulse";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error . "\n");
}

echo "Checking database schema...\n";

// Check if image_url column exists
$result = $conn->query("SHOW COLUMNS FROM 'pets' LIKE 'image_url'");
$exists = ($result && $result->num_rows > 0);

if (!$exists) {
    echo "Column 'image_url' missing. Adding it...\n";
    if ($conn->query("ALTER TABLE pets ADD COLUMN image_url VARCHAR(255) DEFAULT NULL")) {
        echo "âœ… Column 'image_url' added successfully.\n";
    } else {
        echo "âŒ Error adding column: " . $conn->error . "\n";
    }
} else {
    echo "âœ… Column 'image_url' already exists.\n";
}

$conn->close();
?>
