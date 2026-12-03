<?php
require 'db.php';

$input = file_get_contents('php://input');
$events = json_decode($input, true);

if (!isset($events['events'])) exit();

foreach ($events['events'] as $event) {
    if (isset($event['source']['userId']) && $event['type'] === 'message') {
        $userId = $event['source']['userId'];

        // บันทึก userId ถ้ายังไม่มี
        $stmt = $conn->prepare("INSERT IGNORE INTO line_users (user_id) VALUES (?)");
        $stmt->bind_param("s", $userId);
        $stmt->execute();

        // (optional) ตอบกลับผู้ใช้
        $replyToken = $event['replyToken'];
        $message = [
            'replyToken' => $replyToken,
            'messages' => [[
                'type' => 'text',
                'text' => "บันทึก userId ของคุณแล้ว ✅"
            ]]
        ];

        $accessToken = 'LzE1rhbpJjrSYn5IOSTYVBL0tK49sOKV/OfY8Q+JewoDPtPfqSTRZ7M0sYJTuHFjtyBw1UU3F50gG9VAg68b6nYeyiG1D7HzR+YnJhMBl1pGB+ZkVa1fn0G6V1pa/WPj/25umFsQumoq6aZlBXAByAdB04t89/1O/w1cDnyilFU=';

        $ch = curl_init('https://api.line.me/v2/bot/message/reply');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken
        ]);
        curl_exec($ch);
        curl_close($ch);
    }
}
?>
