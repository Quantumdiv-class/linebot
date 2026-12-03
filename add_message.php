<?php
require 'db.php';

$message = $_POST['message'];
$scheduled_time = $_POST['scheduled_time'];
$user_id = $_POST['user_id'];

$sql = "INSERT INTO scheduled_messages (user_id, message, scheduled_time) VALUES (?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $user_id, $message, $scheduled_time);
$stmt->execute();

echo "✅ บันทึกข้อความเรียบร้อยแล้ว";
?>
