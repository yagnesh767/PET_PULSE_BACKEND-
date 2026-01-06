<?php
require_once "db.php";
require_once "fcm_sender.php"; // your FCM helper

$q = $conn->query("
  SELECT r.id, r.title, r.message, r.reminder_type,
         r.pet_id, u.fcm_token
  FROM pet_reminders r
  JOIN users u ON u.id = r.user_id
  WHERE r.scheduled_at <= NOW()
  AND r.is_sent = 0
  AND u.fcm_token IS NOT NULL
  LIMIT 20
");

while ($row = $q->fetch_assoc()) {

  sendFCM(
    $row['fcm_token'],
    $row['title'],
    $row['message'],
    [
      'type' => $row['reminder_type'],
      'pet_id' => $row['pet_id']
    ]
  );

  $upd = $conn->prepare(
    "UPDATE pet_reminders SET is_sent = 1 WHERE id = ?"
  );
  $upd->bind_param("i", $row['id']);
  $upd->execute();
}
