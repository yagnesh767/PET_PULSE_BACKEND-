<?php
function getVetChatContext($conn, $pet_id) {

    require_once "cross_ai_context.php";
    $context = getCrossAIContext($conn, $pet_id);

    // Last 5 chat messages
    $stmt = $conn->prepare("
        SELECT role, message
        FROM ai_vet_chat
        WHERE pet_id = ?
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $stmt->bind_param("i", $pet_id);
    $stmt->execute();

    $chat = [];
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $chat[] = $row;
    }

    require_once "memory_reader.php";
    $memory = getPetMemory($conn, $pet_id);

    return [
        "cross_ai" => $context,
        "chat_history" => array_reverse($chat),
        "memory" => $memory
    ];
}