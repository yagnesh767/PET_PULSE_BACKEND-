<?php

/**
 * Send OTP email using SendGrid (Production Ready)
 *
 * @param string $toEmail
 * @param string $otp
 * @param string $purpose signup | reset
 * @return bool
 */
function sendOTP(string $toEmail, string $otp, string $purpose = 'signup'): bool
{
    $apiKey    = getenv('SENDGRID_API_KEY');
    $fromEmail = getenv('SENDGRID_FROM_EMAIL');
    $fromName  = getenv('SENDGRID_FROM_NAME');

    if (!$apiKey || !$fromEmail) {
        error_log("SendGrid configuration missing");
        return false;
    }

    $subject = ($purpose === 'reset')
        ? "Pet Pulse – Password Reset OTP"
        : "Pet Pulse – Account Verification OTP";

    $content = <<<EOT
Hello,

Your One-Time Password (OTP) for Pet Pulse is:

OTP: {$otp}

This OTP is valid for 10 minutes.
Do not share this OTP with anyone.

If you did not request this, please ignore this email.

— Pet Pulse Team
EOT;

    $payload = [
        "personalizations" => [[
            "to" => [[ "email" => $toEmail ]]
        ]],
        "from" => [
            "email" => $fromEmail,
            "name"  => $fromName
        ],
        "subject" => $subject,
        "content" => [[
            "type"  => "text/plain",
            "value" => $content
        ]]
    ];

    $ch = curl_init("https://api.sendgrid.com/v3/mail/send");

    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            "Authorization: Bearer {$apiKey}",
            "Content-Type: application/json"
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_TIMEOUT        => 15
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if (curl_errno($ch)) {
        error_log("SendGrid cURL error: " . curl_error($ch));
        curl_close($ch);
        return false;
    }

    curl_close($ch);

    // 202 = accepted by SendGrid
    if ($httpCode !== 202) {
        error_log("SendGrid failed: HTTP {$httpCode} | {$response}");
        return false;
    }

    return true;
}