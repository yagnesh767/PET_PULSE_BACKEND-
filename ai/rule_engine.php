<?php
function evaluateRules($conn, $context, $pet) {

    $stmt = $conn->prepare("
        SELECT *
        FROM ai_rules
        WHERE is_active = 1
        AND (pet_type IS NULL OR pet_type = ?)
        AND (breed IS NULL OR breed = ?)
    ");
    $stmt->bind_param("ss", $pet['pet_type'], $pet['breed']);
    $stmt->execute();
    $rules = $stmt->get_result();

    $score = 0;
    $messages = [];
    $severityRank = ['Low'=>1,'Medium'=>2,'High'=>3];
    $finalSeverity = 'Low';

    while ($rule = $rules->fetch_assoc()) {

        $value = extractContextValue($context, $rule['condition_key']);

        if (ruleMatches(
            $value,
            $rule['condition_operator'],
            $rule['condition_value']
        )) {
            $score += $rule['weight'];
            $messages[] = $rule['action_message'];

            if ($severityRank[$rule['action_severity']] >
                $severityRank[$finalSeverity]) {
                $finalSeverity = $rule['action_severity'];
            }
        }
    }

    return [
        'severity' => $finalSeverity,
        'score' => $score,
        'messages' => array_unique($messages)
    ];
}

function extractContextValue($context, $key) {

    return match ($key) {
        'symptom_severity' => $context['cross_ai']['ai']['Symptom']['severity'] ?? null,
        'activity_total'   => $context['cross_ai']['activity']['total'] ?? null,
        'not_eating'       => $context['flags']['not_eating'] ?? false,
        'joint_issue'      => $context['flags']['joint_issue'] ?? false,
        default            => null
    };
}

function ruleMatches($actual, $operator, $expected) {

    if ($actual === null) return false;

    return match ($operator) {
        '='  => $actual == $expected,
        '>'  => $actual > $expected,
        '<'  => $actual < $expected,
        '>=' => $actual >= $expected,
        '<=' => $actual <= $expected,
        'IN' => in_array($actual, explode(',', $expected)),
        default => false
    };
}