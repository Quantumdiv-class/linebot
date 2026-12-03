<?php
// รับ raw POST data จาก LINE
$input = file_get_contents('php://input');

// แปลง JSON เป็น array
$events = json_decode($input, true);

// ตรวจสอบว่ามี events
if (!is_null($events['events'])) {
    foreach ($events['events'] as $event) {
        // ตรวจสอบว่าเป็นข้อความจากผู้ใช้
        if ($event['type'] == 'message' && $event['message']['type'] == 'text') {
            // ดึง userId ของผู้ส่ง
            $userId = $event['source']['userId'];

            // คุณสามารถบันทึก userId นี้ หรือใช้ส่งข้อความกลับได้
            file_put_contents("log.txt", "UserID: " . $userId . "\n", FILE_APPEND);

            // ส่งข้อความตอบกลับ (optional)
            replyToUser($event['replyToken'], "Your userId is: $userId");
        }
    }
}

// ฟังก์ชันตอบกลับผู้ใช้
function replyToUser($replyToken, $messageText) {
    $accessToken = 'LzE1rhbpJjrSYn5IOSTYVBL0tK49sOKV/OfY8Q+JewoDPtPfqSTRZ7M0sYJTuHFjtyBw1UU3F50gG9VAg68b6nYeyiG1D7HzR+YnJhMBl1pGB+ZkVa1fn0G6V1pa/WPj/25umFsQumoq6aZlBXAByAdB04t89/1O/w1cDnyilFU='; // แทนที่ด้วย access token จริง

    $url = 'https://api.line.me/v2/bot/message/reply';

    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken
    ];

    $body = json_encode([
        'replyToken' => $replyToken,
        'messages' => [
            ['type' => 'text', 'text' => $messageText]
        ]
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $result = curl_exec($ch);
    curl_close($ch);
}
?>
