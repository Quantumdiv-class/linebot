<?php
$accessToken = 'LzE1rhbpJjrSYn5IOSTYVBL0tK49sOKV/OfY8Q+JewoDPtPfqSTRZ7M0sYJTuHFjtyBw1UU3F50gG9VAg68b6nYeyiG1D7HzR+YnJhMBl1pGB+ZkVa1fn0G6V1pa/WPj/25umFsQumoq6aZlBXAByAdB04t89/1O/w1cDnyilFU=';
$url = 'https://api.developer.oho.chat/v1/gateway/line/v2/bot/message/push';

$headers = [
    "Content-Type: application/json",
    "Authorization: Bearer " . $accessToken
];

// userId ของผู้ใช้ (ต้องได้มาก่อน เช่นบันทึกไว้)
$userId = "Ua6ec6024a6dc3264cd77a755e246dd46";

// ข้อความที่ต้องการส่ง
$messages = [
    [
        "type" => "text",
        "text" => "สวัสดีครับนี่คือระบบตอบกลับ\nหากต้องการสอบถามเรื่องใดกรุณาพิมพ์ดั่งนี้\n1.สอบถามยอดชำระ \n2.ติดต่อกับเจ้าหน้าที่"
    ]
];

// payload
$postData = [
    "to"       => $userId,
    "messages" => $messages
];

// ส่งข้อมูลด้วย CURL
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData, JSON_UNESCAPED_UNICODE));
$result = curl_exec($ch);
curl_close($ch);

// ตรวจสอบผลลัพธ์
echo $result;
