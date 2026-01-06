<?php
function saveOrUpdateMemory($conn, $pet_id, $type, $key, $value, $confidence = 0.6) {

    // Check if memory already exists
    $stmt = $conn->prepare("
        SELECT id, confidence
        FROM ai_pet_memory
        WHERE pet_id = ? AND memory_type = ? AND memory_key = ?
        LIMIT 1
    ");
    $stmt->bind_param("iss", $pet_id, $type, $key);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        // Update confidence gradually
        $row = $res->fetch_assoc();
        $newConfidence = min(1.0, $row['confidence'] + 0.1);

        $upd = $conn->prepare("
            UPDATE ai_pet_memory
            SET memory_value = ?, confidence = ?, last_updated = NOW()
            WHERE id = ?
        ");
        $upd->bind_param("sdi", $value, $newConfidence, $row['id']);
        $upd->execute();
    } else {
        // Insert new memory
        $ins = $conn->prepare("
            INSERT INTO ai_pet_memory
            (pet_id, memory_type, memory_key, memory_value, confidence)
            VALUES (?, ?, ?, ?, ?)
        ");
        $ins->bind_param("isssd", $pet_id, $type, $key, $value, $confidence);
        $ins->execute();
    }
}