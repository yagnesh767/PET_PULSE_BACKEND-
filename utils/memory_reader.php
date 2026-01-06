<?php
function getPetMemory($conn, $pet_id) {

    $stmt = $conn->prepare("
        SELECT memory_type, memory_key, memory_value, confidence
        FROM ai_pet_memory
        WHERE pet_id = ?
        ORDER BY confidence DESC, last_updated DESC
        LIMIT 10
    ");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();

    $memories = [];
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $memories[] = $row;
    }

    return $memories;
}