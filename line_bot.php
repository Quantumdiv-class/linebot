<?php
// ตั้งค่า Channel Access Token จาก LINE Developer Console
$accessToken = 'LzE1rhbpJjrSYn5IOSTYVBL0tK49sOKV/OfY8Q+JewoDPtPfqSTRZ7M0sYJTuHFjtyBw1UU3F50gG9VAg68b6nYeyiG1D7HzR+YnJhMBl1pGB+ZkVa1fn0G6V1pa/WPj/25umFsQumoq6aZlBXAByAdB04t89/1O/w1cDnyilFU='; // แทนที่ด้วย access token จริง


// รับ raw POST data จาก LINE
$input = file_get_contents('php://input');
$events = json_decode($input, true);

// ตรวจสอบว่าได้รับ event
if (!is_null($events['events'])) {
    foreach ($events['events'] as $event) {
        // ตรวจสอบว่าเป็นข้อความประเภท text
        if ($event['type'] == 'message' && $event['message']['type'] == 'text') {
            $userMessage = $event['message']['text'];
            $replyToken = $event['replyToken'];

            // ตอบกลับข้อความ
            $replyMessage = autoReply($userMessage);

            // เตรียมข้อมูลตอบกลับ
            $data = [
                'replyToken' => $replyToken,
                'messages' => [
                    ['type' => 'text', 'text' => $replyMessage]
                ]
            ];

            // เรียก API ของ LINE ส่งข้อความกลับ
            $ch = curl_init('https://api.line.me/v2/bot/message/reply');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $access_token
            ]);
            curl_exec($ch);
            curl_close($ch);
        }
    }
}

// ============================
// ฟังก์ชันตอบกลับข้อความอัตโนมัติ
// ============================
function autoReply($message)
{
    $message = strtolower(trim($message));

    // ตรวจสอบข้อความผ่อน
    if (preg_match('/ผ่อน\s+(\d+)\s+ดอกเบี้ย\s+(\d+)%\s+งวด\s+(\d+)/', $message, $matches)) {
        $loan = (float)$matches[1];
        $rate = (float)$matches[2];
        $term = (int)$matches[3];

        $monthly = calculateInstallment($loan, $rate, $term);
        return "ยอดผ่อนงวดละ " . number_format($monthly, 2) . " บาท ต่อเดือน (รวมดอกเบี้ย)";
    }

    // ตอบกลับทั่วไป
    if ($message == 'สวัสดี') {
        return "สวัสดีค่ะ ยินดีต้อนรับ 😊";
    } elseif ($message == 'สอบถาม') {
        return "สามารถสอบถามรายละเอียดเพิ่มเติมได้เลยค่ะ";
    } elseif ($message == 'โปรโมชั่น') {
        return "ตอนนี้มีโปรโมชั่นลด 10% สำหรับลูกค้าใหม่ค่ะ!";
    } else {
        return "ขอบคุณที่ติดต่อค่ะ 🙏\nคุณสามารถพิมพ์:\n- 'สวัสดี'\n- 'สอบถาม'\n- 'โปรโมชั่น'\n- หรือพิมพ์: 'ผ่อน 10000 ดอกเบี้ย 10% งวด 12' เพื่อคำนวณยอดผ่อนได้เลยค่ะ 😊";
    }
}

// ============================
// ฟังก์ชันคำนวณผ่อนแบบ Flat Rate
// ============================
function calculateInstallment($loan, $rate, $term)
{
    $interest = ($loan * ($rate / 100)) * ($term / 12); // ดอกเบี้ยรวมทั้งหมด
    $total = $loan + $interest;
    return $total / $term;
}
