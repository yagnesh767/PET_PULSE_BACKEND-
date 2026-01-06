<?php
function detectIntent($message) {

    $msg = strtolower($message);

    if (str_contains($msg, 'eat') || str_contains($msg, 'food')) {
        return 'diet';
    }
    if (str_contains($msg, 'walk') || str_contains($msg, 'active')) {
        return 'activity';
    }
    if (str_contains($msg, 'vomit') || str_contains($msg, 'pain')) {
        return 'symptom';
    }
    if (str_contains($msg, 'groom')) {
        return 'grooming';
    }
    if (str_contains($msg, 'ok') || str_contains($msg, 'healthy')) {
        return 'overall';
    }

    return 'general';
}