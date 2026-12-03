<?php
require 'db.php';

$accessToken = 'LzE1rhbpJjrSYn5IOSTYVBL0tK49sOKV/OfY8Q+JewoDPtPfqSTRZ7M0sYJTuHFjtyBw1UU3F50gG9VAg68b6nYeyiG1D7HzR+YnJhMBl1pGB+ZkVa1fn0G6V1pa/WPj/25umFsQumoq6aZlBXAByAdB04t89/1O/w1cDnyilFU=';

$sql = "SELECT * FROM scheduled_messages WHERE scheduled_time <= NOW() AND is_sent = 0";
$stmt = $pdo->query($sql);
$messages = $stmt->fetchAll();

foreach ($messages as $msg) {
    $userId = $msg['user_id'];
    $text = $msg['message'];

    $data = [
        'to' => $userId,
        'messages' => [[
            'type' => 'text',
            'text' => $text
        ]]
    ];

    $ch = curl_init('https://api.line.me/v2/bot/message/push');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    // อัปเดตว่าได้ส่งแล้ว
    $update = $pdo->prepare("UPDATE scheduled_messages SET is_sent = 1 WHERE id = ?");
    $update->execute([$msg['id']]);
}
?>
