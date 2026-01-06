<?php
function sendFCM($token, $title, $body, $data = []) {

  $payload = [
    "to" => $token,
    "notification" => [
      "title" => $title,
      "body" => $body
    ],
    "data" => $data
  ];

  $ch = curl_init("https://fcm.googleapis.com/fcm/send");
  curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: key=" . getenv('FCM_SERVER_KEY'),
    "Content-Type: application/json"
  ]);
  curl_setopt($ch, CURLOPT_POST, true);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
  curl_exec($ch);
  curl_close($ch);
}