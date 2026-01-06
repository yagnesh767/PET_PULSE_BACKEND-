<?php
function evaluateEmergency($conn, $context, $pet) {

    require_once "rule_engine.php";
    $result = evaluateRules($conn, $context, $pet);

    // For emergency, if severity is High, it's an emergency
    return [
        "emergency" => $result['severity'] === 'High',
        "reasons" => $result['messages']
    ];
}