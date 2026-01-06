<?php
function generateVetReply($intent, $context, $userMessage, $pet) {

    require_once "pet_type_knowledge.php";
    require_once "breed_knowledge.php";

    $typeGuide = getPetTypeGuidance($pet['pet_type']);
    $breedGuide = getBreedGuidance($pet['pet_type'], $pet['breed']);

    $severity = 'Low';
    $reasons = [];

    $ai = $context['cross_ai']['ai'] ?? [];
    $activity = $context['cross_ai']['activity']['total'] ?? 0;

    if (isset($ai['CrossAI']) && $ai['CrossAI']['severity'] === 'High') {
        $severity = 'High';
        $reasons[] = "Overall AI health analysis indicates risk";
    }

    if ($activity < 150) {
        $reasons[] = "Reduced recent activity";
    }

    // Build reply
    $reply = "Thanks for asking about {$pet['name']}. ";

    // Inject memory
    foreach ($context['memory'] as $mem) {
        if ($mem['memory_key'] === 'low_activity' && $mem['confidence'] > 0.7) {
            $reply .= "I remember {$pet['name']} has shown reduced activity recently. ";
        }
        if ($mem['memory_key'] === 'food_sensitivity') {
            $reply .= "Since {$pet['name']} has had food sensitivity before, diet changes should be gradual. ";
        }
    }

    if (!empty($breedGuide['risks'])) {
        $reply .= "{$pet['breed']} {$pet['pet_type']}s are commonly prone to "
               . implode(", ", $breedGuide['risks']) . ". ";
    }

    if ($intent === 'diet') {
        $reply .= $breedGuide['diet_tip'] . " ";
    }

    if ($severity === 'High') {
        $reply .= $breedGuide['warning'] . " ";
        $reply .= "I strongly recommend consulting a veterinarian. ";
    } else {
        $reply .= "Currently, there are no urgent danger signs. ";
    }

    if (!empty($reasons)) {
        $reply .= "This assessment considers: " . implode(", ", $reasons) . ". ";
    }

    $reply .= "This guidance is based on breed-specific and recent health data.";

    return [
        "reply" => $reply,
        "severity" => $severity
    ];
}