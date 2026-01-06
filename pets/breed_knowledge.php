<?php
function getBreedGuidance($pet_type, $breed) {

    $breed = strtolower($breed);

    /* -------- DOG BREEDS -------- */
    if ($pet_type === 'Dog') {

        if (str_contains($breed, 'golden')) {
            return [
                "risks" => [
                    "Joint issues (hips/elbows)",
                    "Skin allergies",
                    "Weight gain"
                ],
                "diet_tip" => "Avoid overfeeding and ensure joint-support nutrition.",
                "warning" => "Limping, itching, or sudden weight gain should be checked."
            ];
        }

        if (str_contains($breed, 'labrador')) {
            return [
                "risks" => [
                    "Obesity",
                    "Joint stress"
                ],
                "diet_tip" => "Strict portion control is important.",
                "warning" => "Rapid weight gain or lethargy is a concern."
            ];
        }

        if (str_contains($breed, 'german')) {
            return [
                "risks" => [
                    "Hip dysplasia",
                    "Digestive sensitivity"
                ],
                "diet_tip" => "Easily digestible food is recommended.",
                "warning" => "Difficulty standing or diarrhea should be monitored."
            ];
        }
    }

    /* -------- CAT BREEDS -------- */
    if ($pet_type === 'Cat') {

        if (str_contains($breed, 'persian')) {
            return [
                "risks" => [
                    "Breathing difficulty",
                    "Eye discharge",
                    "Matting fur"
                ],
                "diet_tip" => "Wet food helps hydration.",
                "warning" => "Labored breathing or discharge needs attention."
            ];
        }

        if (str_contains($breed, 'maine')) {
            return [
                "risks" => [
                    "Heart conditions",
                    "Joint stress"
                ],
                "diet_tip" => "High-quality protein is important.",
                "warning" => "Fatigue or breathing changes should be checked."
            ];
        }
    }

    /* -------- BIRDS -------- */
    if ($pet_type === 'Bird') {
        return [
            "risks" => [
                "Stress-related illness",
                "Feather plucking"
            ],
            "diet_tip" => "Balanced seeds, fruits, and calcium are needed.",
            "warning" => "Silence or puffed feathers are serious signs."
        ];
    }

    /* -------- RABBITS -------- */
    if ($pet_type === 'Rabbit') {
        return [
            "risks" => [
                "Dental overgrowth",
                "Digestive stasis"
            ],
            "diet_tip" => "Hay must be the primary food.",
            "warning" => "Not eating is an emergency in rabbits."
        ];
    }

    /* -------- DEFAULT -------- */
    return [
        "risks" => [],
        "diet_tip" => "Ensure species-appropriate balanced diet.",
        "warning" => "Consult a vet if behavior changes."
    ];
}