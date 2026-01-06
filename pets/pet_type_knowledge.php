<?php
function getPetTypeGuidance($pet_type) {

    switch ($pet_type) {

        case 'Dog':
            return [
                "activity" => "Regular walks and play are essential for dogs.",
                "diet" => "Dogs need balanced protein-based meals.",
                "warning" => "Loss of appetite or low activity may indicate illness."
            ];

        case 'Cat':
            return [
                "activity" => "Cats may hide when stressed or unwell.",
                "diet" => "Cats require high-protein, moisture-rich food.",
                "warning" => "Sudden behavior change or not using litter box is concerning."
            ];

        case 'Bird':
            return [
                "activity" => "Feather condition and perching behavior indicate health.",
                "diet" => "Birds need seeds, fruits, and calcium sources.",
                "warning" => "Fluffed feathers or silence can signal illness."
            ];

        case 'Rabbit':
            return [
                "activity" => "Rabbits should be alert and moving frequently.",
                "diet" => "Hay is critical for digestion and dental health.",
                "warning" => "Reduced eating is an emergency in rabbits."
            ];

        default:
            return [
                "activity" => "Monitor activity closely.",
                "diet" => "Ensure a species-appropriate diet.",
                "warning" => "Consult a vet if behavior changes."
            ];
    }
}