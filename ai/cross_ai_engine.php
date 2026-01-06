<?php
function runCrossAI($conn, $context, $pet) {

    require_once "rule_engine.php";
    return evaluateRules($conn, $context, $pet);
}

function getAIEndpoint($type) {
    switch ($type) {
        case "behavior_analysis":
            return "http://127.0.0.1:8003/analyze-behavior";
        default:
            return "http://127.0.0.1:8000/" . $type;
    }
}