
<?php
http_response_code(200);

$content = file_get_contents('php://input');
$events = json_decode($content, true);

date_default_timezone_set('Asia/Bangkok');
// file_put_contents("log.txt", "/ninput Message: $content", FILE_APPEND);

$now = new DateTime();
$now->format('d/m/Y');
require('../line_bot/database/postgrescn.php');

$accessToken = 'LzE1rhbpJjrSYn5IOSTYVBL0tK49sOKV/OfY8Q+JewoDPtPfqSTRZ7M0sYJTuHFjtyBw1UU3F50gG9VAg68b6nYeyiG1D7HzR+YnJhMBl1pGB+ZkVa1fn0G6V1pa/WPj/25umFsQumoq6aZlBXAByAdB04t89/1O/w1cDnyilFU=';
$n8n_url = "https://7a7c716f5e96.ngrok-free.app/webhook-test/Javis";

$bankLogos = [
    "SCB" => "https://upload.wikimedia.org/wikipedia/commons/thumb/3/3f/SCB_Logo_Thai.svg/512px-SCB_Logo_Thai.svg.png",
    "KTB" => "https://upload.wikimedia.org/wikipedia/commons/thumb/5/5f/Krung_Thai_Bank_logo.svg/512px-Krung_Thai_Bank_logo.svg.png",
    "BBL" => "https://upload.wikimedia.org/wikipedia/commons/thumb/1/17/Bangkok_Bank_logo.svg/512px-Bangkok_Bank_logo.svg.png",
    "BAY" => "https://upload.wikimedia.org/wikipedia/commons/thumb/4/4d/Bank_of_Ayudhya_logo.svg/512px-Bank_of_Ayudhya_logo.svg.png",
    "KBANK" => "https://upload.wikimedia.org/wikipedia/commons/thumb/4/4e/Kasikorn_Bank_Logo.svg/512px-Kasikorn_Bank_Logo.svg.png",
    "TTB" => "https://upload.wikimedia.org/wikipedia/commons/thumb/f/fd/Ttb_logo_2021.svg/512px-Ttb_logo_2021.svg.png",
];
//$logoUrl = $bankLogos[$bankShort] ?? null;

if (!empty($events['events'])) {
    foreach ($events['events'] as $event) {
        $replyToken = $event['replyToken'];
        $userId = $event['source']['userId'];

        if ($event['type'] == 'message') {
            $messageType = $event['message']['type'];

            if ($messageType == 'text') {
                $userMessage = $event['message']['text'] ?? '';
                $ps_id = filter($userId);
                $ct_no = filterCtNo($ps_id);
                // $ct_no = '0016700230';
                $ps_name = filterPsName($ps_id);
                $dueamnt = filterDue($ct_no);
                $nextamnt = filterNextAmnt($ct_no);
                $lateday = filterLateday($ct_no);
                $latefee = filterLatefee($ct_no);
                $duetabl = filterDuetabl($ct_no);
                $sumduetabl = filterSumDuetabl($ct_no);
                $duedate = filterDuedate($ct_no);
                $sumdueamnt = filterSumDue($ct_no);
                $countUnpaid = filterUnpaid($ct_no);
                $downamt = filterDownAmnt($ct_no);
                $pdname = filterPdname($ct_no);
                $dueno = filterTodue($ct_no);
                $tblpay = filterTblPay($ct_no);

                $sum = $sumduetabl;

                file_put_contents("log.txt", "UserID: $userId\nps_id: $ps_id\nct_no: $ct_no\nlateday: $lateday\n$sum \nMessage: $userMessage", FILE_APPEND);

                replyToUser($replyToken, $userMessage, $dueamnt, $sumdueamnt, $countUnpaid, $ps_name, $ct_no, $lateday, $latefee, $sumdueamnt, $duetabl, $sum, $duedate, $response, $downamt, $pdname, $dueno, $nextamnt, $tblpay);
            } elseif ($messageType == 'image') {
                $messageId = $event['message']['id'];
                $imageUrl = "https://api-data.line.me/v2/bot/message/$messageId/content";

                // ดึงภาพจาก LINE
                $ch = curl_init($imageUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    "Authorization: Bearer $accessToken"
                ]);
                $imageData = curl_exec($ch);
                curl_close($ch);

                // สร้างไฟล์ภาพชั่วคราว
                $tempFilePath = tempnam(sys_get_temp_dir(), 'slip_') . '.jpg';
                file_put_contents($tempFilePath, $imageData);

                // ส่งข้อความตอบกลับผู้ใช้ทันที
                // replySimple($replyToken, "ระบบได้บันทึกสลิปเรียบร้อยแล้ว กำลังส่งให้เจ้าหน้าที่ตรวจสอบ");

                // ส่งภาพไปยัง Thunder API
                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => 'https://api.thunder.in.th/v1/verify',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'POST',
                    // CURLOPT_POSTFIELDS => array('file' => new CURLFILE('IMAGE_PATH')),
                    CURLOPT_POSTFIELDS => array('file' => new CURLFile($tempFilePath)),
                    CURLOPT_HTTPHEADER => array(
                        'Authorization: Bearer d5d12532-ac44-46d6-bf31-9df19cda4148', // ← เปลี่ยนเป็น Token จริงของ Thunder
                    ),
                ));
                $ps_id = filter($userId);
                $ps_name = filterPsName($ps_id);
                $ct_no = filterCtNo($ps_id);

                $boundary = uniqid();
                $delimiter = '-------------' . $boundary;
                $postData = buildMultipartData($imageData, $messageId, $userId, $ps_name, $ct_no, $boundary);

                $ch = curl_init($n8n_url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    "Content-Type: multipart/form-data; boundary=" . $delimiter,
                    "Content-Length: " . strlen($postData)
                ]);
                curl_exec($ch);
                curl_close($ch);

                $response = curl_exec($curl);
                $data = json_decode($response);
                // replySimple($replyToken, $response);



                // return $response;

                // แปลง response เป็น array
                if ($response != null) {
                    $info = $data->data;
                    $amount = number_format($info->amount->amount, 2);
                    $date = date('Y-m-d H:i', strtotime($info->date));
                    $sender = $info->sender->account->name->th . ' (' . $info->sender->bank->short . ')';
                    $senderAcc = $info->sender->account->bank->account;
                    $receiver = $info->receiver->account->name->th . ' (' . $info->receiver->bank->short . ')';
                    $receiverAcc = $info->receiver->account->bank->account;
                    $ref = $info->transRef;
                    $bank = $info->sender->bank->short;

                    $userId = $event['source']['userId'];
                    $ps_id = filter($userId);
                    $ct_no = filterCtNo($ps_id);
                    // $ct_no = '0016700230';
                    $ps_name = filterPsName($ps_id);
                    $dueamnt = filterDue($ct_no);
                    $lateday = filterLateday($ct_no);
                    $latefee = filterLatefee($ct_no);
                    $duetabl = filterDuetabl($ct_no);
                    $sumduetabl = filterSumDuetabl($ct_no);
                    $duedate = filterDuedate($ct_no);
                    $sumdueamnt = filterSumDue($ct_no);
                    $countUnpaid = filterUnpaid($ct_no);
                    $nextdue = filterNextdue($ct_no, $amount);
                    $sum = $sumduetabl;

                    // replySimple($replyToken, "$bank");

                    // ตรวจสอบว่าใช้ proxy หรือไม่
                    if (isset($info->receiver->account->proxy)) {
                        $receiverAcc = $info->receiver->account->proxy->account;
                        $receiverAccLabel = "เบอร์";
                    } else {
                        $receiverAcc = $info->receiver->account->bank->account ?? "-";
                        $receiverAccLabel = "เลขบัญชี";
                    }

                    // หาธนาคาร (ตัวสั้น)
                    $bank = $info->sender->bank->short; // SCB, KTB, etc.

                    // ตั้งค่า Theme สี/หัวข้อ/โลโก้ ตามธนาคาร
                    $themes = [
                        "SCB" => ["color" => "#4E2E7F", "title" => "สลิปจาก SCB 🟣"],
                        "KTB" => ["color" => "#07A5E8", "title" => "สลิปจาก กรุงไทย 🔵"],
                        "BBL" => ["color" => "#1B3FA0", "title" => "สลิปจาก BBL 🔷"],
                        "BAY" => ["color" => "#FFD700", "title" => "สลิปจาก กรุงศรี 🟡"],
                        "KBANK" => ["color" => "#16A34A", "title" => "สลิปจาก กสิกรไทย 🟢"],
                        "TTB" => ["color" => "#F88A1A", "title" => "สลิปจาก TTB 🟠"],
                        "DEFAULT" => ["color" => "#1DB446", "title" => "ตรวจสอบสลิปสำเร็จ ✅"]
                    ];

                    $theme = $themes[$bank] ?? $themes['DEFAULT'];

                    // โลโก้ธนาคาร
                    $basePath = "https://apibot.strawberryit.online/src/line_botv1/asset/logo/"; // ปรับให้ตรงกับ path จริงบนเว็บ

                    $bankLogos = [
                        "SCB"   => $basePath . "SCB.png",
                        "KTB"   => $basePath . "KTB.png",
                        "BBL"   => $basePath . "BBL.png",
                        "BAY"   => $basePath . "BAY.png",
                        "KBANK" => $basePath . "KBANK.png",
                        "TTB"   => $basePath . "TTB.png"
                    ];


                    $logoUrl = $bankLogos[$bank] ?? null;
                    if (!$logoUrl) {
                        error_log("ไม่พบโลโก้สำหรับ bankShort = " . $bankShort);
                    }
                    $contents = [
                        "type" => "bubble",
                        "header" => [
                            "type" => "box",
                            "layout" => "vertical",
                            "contents" => [[
                                "type" => "text",
                                "text" => $theme["title"],
                                "weight" => "bold",
                                "size" => "lg",
                                "color" => $theme["color"]
                            ]]
                        ],
                        "body" => [
                            "type" => "box",
                            "layout" => "vertical",
                            "spacing" => "md",
                            "contents" => [
                                flexRow("จำนวนเงิน", "฿$amount"),
                                ["type" => "separator"],
                                flexRow("จาก", $sender),
                                flexRow("เลขบัญชี", $senderAcc),
                                ["type" => "separator"],
                                flexRow("ไปยัง", $receiver),
                                flexRow($receiverAccLabel, $receiverAcc),
                                ["type" => "separator"],
                                flexRow("วันที่", $date),
                                flexRow("Ref", $ref)
                            ]
                        ]
                    ];

                    // ถ้ามีโลโก้ ค่อยเพิ่ม hero เข้าไป
                    if ($logoUrl) {
                        $contents["hero"] = [
                            "type" => "box",
                            "layout" => "vertical",
                            "backgroundColor" => $theme["color"], // สีพื้นหลังตามธนาคาร
                            "contents" => [[
                                "type" => "image",
                                "url" => $logoUrl,
                                "size" => "full",
                                "aspectRatio" => "3:1",
                                "aspectMode" => "fit"
                            ]]
                        ];
                    }

                    $flexJson = [
                        "type" => "flex",
                        "altText" => "ผลการตรวจสอบสลิป",
                        "contents" => $contents
                    ];
                    // return $flexJson;

                    // ส่งกลับ LINE
                    file_put_contents("log.txt", "UserID: $userId\nps_id: $ps_id\nct_no: $ct_no\nlateday: $lateday\n$sum", FILE_APPEND);
                    // replyMessage($replyToken, [$flexJson]);
                    // replySimple(
                    //     $replyToken,
                    //     "💰ชำระเงินสำเร็จ💰
                    //     รับยอด คุณ $ps_name ชำระเข้ามา $amount บาท
                    //     $nextdue
                    //     กรุณาชำระให้ตรงตามกำหนดและส่งสลิปเข้ามาในไลน์นี้ด้วยนะครับ / ขอบคุณครับ🙏🏻
                    // "
                    // );
                    $messages = [
                        $flexJson,
                        [
                            'type' => 'text',
                            'text' => "💰ชำระเงินสำเร็จ💰
                                รับยอด คุณ $ps_name ชำระเข้ามา $amount บาท
                                $nextdue
                                กรุณาชำระให้ตรงตามกำหนดและส่งสลิปเข้ามาในไลน์นี้ด้วยนะครับ / ขอบคุณครับ🙏🏻"
                        ]
                    ];

                    replyMessage($replyToken, $messages);
                } else {
                    // replySimple($replyToken, "ไม่สามารถอ่านข้อมูลจากสลิปได้");
                    replySimple($replyToken, $response);
                }
                // บันทึก response ลงไฟล์ชั่วคราว
                $responseFile = tempnam(sys_get_temp_dir(), 'thunder_response_') . '.txt';
                file_put_contents($responseFile, $response);

                // ส่งลิงก์ให้ user ไปดู response
                // ตรวจสอบว่าได้ response จริงหรือไม่
                if ($response !== false) {
                    // เขียน response ลงไฟล์ในโฟลเดอร์ /tmp หรือที่กำหนดเอง
                    $fileName = 'thunder_response_' . uniqid() . '.txt';
                    $filePath = __DIR__ . '/responses/' . $fileName; // ต้องมีโฟลเดอร์ responses อยู่

                    file_put_contents($filePath, $response);

                    // ส่งลิงก์ให้ผู้ใช้เปิดไปดูผลลัพธ์
                    $url = 'https://8d91c8340ecb.ngrok-free.app/line_botv1/view_response.php?file=' . urlencode($fileName);
                    // replySimple($replyToken, "ดูผลลัพธ์: $url");
                } else {
                    $error = curl_error($curl);
                    // replySimple($replyToken, "เกิดข้อผิดพลาด: " . $error);
                }


                curl_close($curl);

                // ลบไฟล์ภาพชั่วคราว
                unlink($tempFilePath);
            } elseif ($messageType == 'image') {
                $messageId = $event['message']['id'];
                $imageUrl = "https://api-data.line.me/v2/bot/message/$messageId/content";

                $ch = curl_init($imageUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    "Authorization: Bearer $accessToken"
                ]);
                $imageData = curl_exec($ch);
                curl_close($ch);

                $ps_id = filter($userId);
                $ps_name = filterPsName($ps_id);
                $ct_no = filterCtNo($ps_id);

                $boundary = uniqid();
                $delimiter = '-------------' . $boundary;
                $postData = buildMultipartData($imageData, $messageId, $userId, $ps_name, $ct_no, $boundary);

                $ch = curl_init($n8n_url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    "Content-Type: multipart/form-data; boundary=" . $delimiter,
                    "Content-Length: " . strlen($postData)
                ]);
                curl_exec($ch);
                curl_close($ch);

                replySimple($replyToken, "เราได้รับสลิปของคุณแล้ว กำลังส่งให้เจ้าหน้าที่ตรวจสอบ");
            }
            ///////////////////////////////////////////////////////////////////////////////
            else {
                $userMessage = $event['message']['text'] ?? '';
                $payload = [
                    'userId' => $userId,
                    'message' => $userMessage
                ];

                $ch = curl_init($n8n_url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_exec($ch);
                curl_close($ch);

                // replySimple($replyToken, "ขออภัยครับ ระบบไม่เข้าใจคำถามนี้\nเราได้ส่งข้อความของคุณให้เจ้าหน้าที่แล้ว");

                $messages[] = [
                    'type' => 'text',
                    'text' => "ขออภัยครับ ระบบไม่เข้าใจคำถามนี้\nเราได้ส่งข้อความของคุณให้เจ้าหน้าที่แล้ว"
                ];
            }
        }
    }
}



// Helper สร้างแถว Flex
function filterTblPay($ct_no)
{
    require('tblpay.php');
    return $tblpay;
}

function flexRow($label, $value)
{
    return [
        "type" => "box",
        "layout" => "baseline",
        "contents" => [
            ["type" => "text", "text" => $label, "color" => "#aaaaaa", "size" => "sm", "flex" => 2],
            ["type" => "text", "text" => $value, "wrap" => true, "color" => "#666666", "size" => "sm", "flex" => 5]
        ]
    ];
}
function replyMessage($replyToken, $messages)
{
    global $accessToken; // <== ใส่ access token ที่คุณได้จาก LINE Developer Console

    $url = 'https://api.line.me/v2/bot/message/reply';
    // $url = 'https://api.developer.oho.chat/v1/gateway/line/v2/bot/message/reply';
    $headers = [
        'Content-Type: application/json',
        'Authorization: ' . 'Bearer ' . $accessToken
    ];

    $postData = [
        'replyToken' => $replyToken,
        'messages' => $messages
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData, JSON_UNESCAPED_UNICODE));
    $result = curl_exec($ch);
    curl_close($ch);

    return $result;
}

function makeRow($label, $value)
{
    return [
        "type" => "box",
        "layout" => "baseline",
        "contents" => [
            [
                "type" => "text",
                "text" => $label,
                "color" => "#aaaaaa",
                "size" => "sm",
                "flex" => 2
            ],
            [
                "type" => "text",
                "text" => $value,
                "wrap" => true,
                "color" => "#666666",
                "size" => "sm",
                "flex" => 5
            ]
        ]
    ];
}

function replyFlex($replyToken, $flexData)
{
    global $accessToken;

    $url = 'https://api.line.me/v2/bot/message/reply';
    // $url = 'https://api.developer.oho.chat/v1/gateway/line/v2/bot/message/reply';

    $headers = [
        'Content-Type: application/json',
        "Authorization: Bearer {$accessToken}"
    ];
    // ส่ง flex message แบบถูกต้อง
    $body = json_encode([
        'replyToken' => $replyToken,
        'messages' => [$flexData]
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_exec($ch);
    curl_close($ch);
}
function buildMultipartData($imageData, $messageId, $userId, $ps_name, $ct_no, $boundary)
{
    $eol = "\r\n";
    $delimiter = '-------------' . $boundary;

    $data = '';

    // ส่งภาพในชื่อไฟล์ messageId.jpg
    $data .= "--" . $delimiter . $eol;
    $data .= 'Content-Disposition: form-data; name="file"; filename="' . $messageId . '.jpg"' . $eol;
    $data .= 'Content-Type: image/jpeg' . $eol . $eol;
    $data .= $imageData . $eol;

    // เพิ่มฟิลด์ userId
    $data .= "--" . $delimiter . $eol;
    $data .= 'Content-Disposition: form-data; name="userId"' . $eol . $eol;
    $data .= $userId . $eol;

    // เพิ่มฟิลด์ ps_name
    $data .= "--" . $delimiter . $eol;
    $data .= 'Content-Disposition: form-data; name="ps_name"' . $eol . $eol;
    $data .= $ps_name . $eol;

    // เพิ่มฟิลด์ ct_no
    $data .= "--" . $delimiter . $eol;
    $data .= 'Content-Disposition: form-data; name="ct_no"' . $eol . $eol;
    $data .= $ct_no . $eol;

    // ปิดท้าย multipart
    $data .= "--" . $delimiter . "--" . $eol;

    return $data;
}
function getCurrentDate($format = 'd/m/Y')
{
    date_default_timezone_set('Asia/Bangkok');
    return date($format);
}

function replySimple($replyToken, $message)
{
    global $accessToken;
    $url = 'https://api.line.me/v2/bot/message/reply';
    // $url = 'https://api.developer.oho.chat/v1/gateway/line/v2/bot/message/reply';
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken
    ];

    $body = json_encode([
        'replyToken' => $replyToken,
        'messages' => [[
            'type' => 'text',
            'text' => $message // ส่งเป็น string ปกติ
        ]]
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_exec($ch);
    curl_close($ch);
}
function filterNextdue($ct_no, $amount)
{
    $GLOBALS['amount'] = $amount;
    require('nextdue.php');
    return $nextdue;
}

function filter($userId)
{
    require('../line_bot/database/postgrescn.php');

    $sql = "SELECT ps_id FROM tbl_member WHERE ps_lineid LIKE :userId";
    $stmt = $connection->prepare($sql);
    $stmt->execute(['userId' => "%$userId%"]);

    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        return $row["ps_id"];
    }
    return null;
}
function filterCtNo($ps_id)
{
    require('../line_bot/database/postgrescn.php');

    $sql_ct = "SELECT ct_no FROM tbl_contract WHERE ps_id LIKE :ps_id";
    $stmt = $connection->prepare($sql_ct);
    $stmt->execute(['ps_id' => "$ps_id"]);

    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        return $row["ct_no"];
    }
    return null;
}
function filterLateday($ct_no)
{
    require('test.php');
    return $lateday;
}
function filterLatefee($ct_no)
{
    require('latefee.php');
    return $latefee;
}
function filterDuetabl($ct_no)
{
    require('duetable.php');
    return $duetabl;
}
function filterTodue($ct_no)
{
    require('todue.php');
    return $dueno;
}

function filterDownAmnt($ct_no)
{
    require('../line_bot/database/postgrescn.php');

    $sql = "SELECT pd_downamnt FROM tbl_contract WHERE ct_no = :ct_no";
    $stmt = $connection->prepare($sql);
    $stmt->bindParam(':ct_no', $ct_no);
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        return $row['pd_downamnt'];
    }
}
function filterPdname($ct_no)
{
    require('../line_bot/database/postgrescn.php');

    $sql = "SELECT * FROM tbl_contract WHERE ct_no = :ct_no";
    $stmt = $connection->prepare($sql);
    $stmt->bindParam(':ct_no', $ct_no);
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $pdname = $row['pd_name'] . " " . $row['pd_modelname'] . " " . $row['pd_colorname'];
        return $pdname;
    }
}
function filterSumDuetabl($ct_no)
{
    require('sumduetable.php');
    return $sumduetabl;
}

function filterDuedate($ct_no)
{
    require('duedate.php');
    return $duedate;
}
function filterPsName($ps_id)
{
    require('../line_bot/database/postgrescn.php');

    $sql_name = "SELECT ps_name FROM tbl_contract WHERE ps_id LIKE :ps_id";
    $stmt = $connection->prepare($sql_name);
    $stmt->execute(['ps_id' => "$ps_id"]);

    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        return $row["ps_name"];
    }
    return null;
}

function filterDue($ct_no)
{
    require('../line_bot/database/postgrescn.php');

    $sql = "SELECT dueamnt FROM tbl_contractduetable WHERE ct_no = :ct_no";
    $stmt = $connection->prepare($sql);
    $stmt->bindParam(':ct_no', $ct_no);
    $stmt->execute();
    $skipFirst = true;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($skipFirst) {
            $skipFirst = false;
            continue; // ข้ามแถวแรก (ซึ่งเป็นเงินดาวน์)
        }
        return $row['dueamnt'];
    }
}

function filterNextAmnt($ct_no)
{
    require('../line_bot/database/postgrescn.php');

    $sql = "SELECT dueamnt FROM tbl_contractduetable WHERE ct_no = :ct_no";
    $stmt = $connection->prepare($sql);
    $stmt->bindParam(':ct_no', $ct_no);
    $stmt->execute();
    $skipFirst = true;

    $installments = [];


    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($skipFirst) {
            $skipFirst = false; // ข้ามเงินดาวน์
            continue;
        }
        $installments[] = $row; // ✅ เก็บแต่ละงวดไว้
    }

    for ($i = 0; $i < count($installments); $i++) {
        $row = $installments[$i];

        if (is_null($row['duepaydate'])) {
            // เจองวดที่จ่ายแล้ว → ดูงวดถัดไป
            if (isset($installments[$i + 1])) {
                $next = $installments[$i + 1];
                $nextamnt = $next['dueamnt'];
                return $nextamnt;
            } else {
                return "🎉 ชำระครบทุกงวดแล้ว";
            }
        }
    }
    // ถ้ายังไม่จ่ายเลยเลยแม้แต่งวดเดียว
    if (!is_null($row['duepaydate'])) {
        return $row['dueamnt'];
    }

    // fallback กรณีไม่เจอข้อมูล
    return null;
}



function filterUnpaid($ct_no)
{
    require('../line_bot/database/postgrescn.php');
    $countUnpaid = 0;
    $sql = "SELECT dueamnt, duepaydate FROM tbl_contractduetable WHERE ct_no = :ct_no";
    $stmt = $connection->prepare($sql);
    $stmt->bindParam(':ct_no', $ct_no);
    $stmt->execute();

    $sumPaid = 0;
    $sumUnpaid = 0;
    $skipFirst = true;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // if ($skipFirst) {
        //     $skipFirst = false;
        //     continue;
        // }

        if ($row["duepaydate"] != null) {
            $sumPaid += $row['dueamnt'];
            $countUnpaid - 1;
        } else {
            $sumdueamnt += $row['dueamnt'];
            $countUnpaid++;
        }
    }
    // return $countUnpaid;
    return $countUnpaid;
}

////////////// ถามยอดคงเหลือ /////////////////////////////////////////
function filterSumDue($ct_no)
{
    require('../line_bot/database/postgrescn.php');
    $countUnpaid = 0;
    $sql = "SELECT dueamnt, duepaydate FROM tbl_contractduetable WHERE ct_no = :ct_no";
    $stmt = $connection->prepare($sql);
    $stmt->bindParam(':ct_no', $ct_no);
    $stmt->execute();

    $sumPaid = 0;
    $sumUnpaid = 0;
    $skipFirst = true;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($skipFirst) {
            $skipFirst = false;
            continue;
        }

        if (!empty($row["duepaydate"])) {
            $sumPaid += $row['dueamnt'];
        } else {
            $sumdueamnt += $row['dueamnt'];
            $countUnpaid++;
        }
    }
    // return $countUnpaid;
    return $sumdueamnt;
}
/////// ส่งข้อมูลกลับลูกค้า /////////////////////////
function replyToUser($replyToken, $userMessage,  $dueamnt, $sumdueamnt, $countUnpaid, $ps_name, $ct_no, $lateday, $latefee, $sumlateamnt, $sumduetabl, $sum, $duedate, $response, $downamt, $pdname, $dueno, $nextamnt, $tblpay)
{
    // $accessToken = 'LzE1rhbpJjrSYn5IOSTYVBL0tK49sOKV/OfY8Q+JewoDPtPfqSTRZ7M0sYJTuHFjtyBw1UU3F50gG9VAg68b6nYeyiG1D7HzR+YnJhMBl1pGB+ZkVa1fn0G6V1pa/WPj/25umFsQumoq6aZlBXAByAdB04t89/1O/w1cDnyilFU=';
    $accessToken = 'LzE1rhbpJjrSYn5IOSTYVBL0tK49sOKV/OfY8Q+JewoDPtPfqSTRZ7M0sYJTuHFjtyBw1UU3F50gG9VAg68b6nYeyiG1D7HzR+YnJhMBl1pGB+ZkVa1fn0G6V1pa/WPj/25umFsQumoq6aZlBXAByAdB04t89/1O/w1cDnyilFU=';
    $url = 'https://api.line.me/v2/bot/message/reply';
    // $url = 'https://api.developer.oho.chat/v1/gateway/line/v2/bot/message/reply';
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken
    ];

    $messages = [];

    if ($userMessage == "สวัสดี" ||  $userMessage == "สวัสดีครับ" || $userMessage == "สวัสดีค่ะ" || $userMessage == "สวัสดีคะรับ" || $userMessage == "สวัสดีคะ") {
        $messages[] = [
            'type' => 'text',
            'text' => "สวัสดีครับนี่คือระบบตอบกลับ\nหากต้องการสอบถามเรื่องใดกรุณาพิมพ์ดั่งนี้\n 1.สอบถามยอดชำระ \n 2.ติดต่อกับเจ้าหน้าที่"
        ];
    } elseif ($userMessage == "ติดต่อเรา") {
        $messages[] = [
            'type' => 'flex',
            'altText' => 'ติดต่อช่องทางใด',
            'contents' => [
                'type' => 'carousel',
                'contents' => [

                    // Bubble
                    [
                        'type' => 'bubble',
                        'body' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'backgroundColor' => '#F8EDED',
                            'contents' => [
                                [
                                    'type' => 'text',
                                    'text' => 'ช่องทางการติดต่อ',
                                    'wrap' => true,
                                    'weight' => 'bold',
                                    'size' => 'md'
                                ]
                            ]
                        ],
                        'footer' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'spacing' => 'sm',
                            'contents' => [
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#6c757d',
                                    'action' => [
                                        'type' => 'message',
                                        'label' => 'เบอร์ติดต่อ',
                                        'text' => 'เบอร์ติดต่อ'
                                    ]
                                ],

                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#6c757d',
                                    'action' => [
                                        'type' => 'message',
                                        'label' => 'ช่องทางแชท',
                                        'text' => 'ช่องทางแชท'
                                    ]
                                ],
                            ]
                        ]
                    ],
                ]
            ]
        ];
    } elseif ($userMessage == "เบอร์ติดต่อ") {
        $messages[] = [
            'type' => 'flex',
            'altText' => 'เลือกเบอร์ติดต่อ',
            'contents' => [
                'type' => 'carousel',
                'contents' => [

                    // Bubble
                    [
                        'type' => 'bubble',
                        'body' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'backgroundColor' => '#F8EDED',
                            'contents' => [
                                [
                                    'type' => 'text',
                                    'text' => 'เบอร์ติดต่อ',
                                    'wrap' => true,
                                    'weight' => 'bold',
                                    'size' => 'md'
                                ]
                            ]
                        ],
                        'footer' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'spacing' => 'sm',
                            'contents' => [
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#0ba70096',
                                    'action' => [
                                        'type' => 'uri',
                                        'label' => '📞 แอดมิน 1',
                                        'uri' => 'tel:0991646042'
                                    ]
                                ],
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#0ba70096',
                                    'action' => [
                                        'type' => 'uri',
                                        'label' => '📞 แอดมิน 2',
                                        'uri' => 'tel:0631343241'
                                    ]
                                ],
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#0ba70096',
                                    'action' => [
                                        'type' => 'uri',
                                        'label' => '📞 แอดมิน 3',
                                        'uri' => 'tel:0654190488'
                                    ]
                                ],
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#0ba70096',
                                    'action' => [
                                        'type' => 'uri',
                                        'label' => '📞 แอดมิน 4',
                                        'uri' => 'tel:0986171561'
                                    ]
                                ],
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#0ba70096',
                                    'action' => [
                                        'type' => 'uri',
                                        'label' => '📞 แอดมิน 5',
                                        'uri' => 'tel:0925053745'
                                    ]
                                ],
                            ]
                        ]
                    ],
                ]
            ]
        ];
    } elseif ($userMessage == "ประวัติการผ่อน") {
        $messages[] = [
            'type' => 'text',
            'text' => "ประวัติการชำระ \n" . $tblpay
        ];
    } elseif ($userMessage == "ช่องทางแชท") {
    } elseif ($userMessage == "ดูรูปมือถือ") {
        $messages[] = [
            'type' => 'image',
            'originalContentUrl' => 'https://example.com/image.jpg',
            'previewImageUrl' => 'https://example.com/image_preview.jpg'
        ];
    } elseif ($userMessage == "ส่งสติกเกอร์") {
        $messages[] = [
            'type' => 'sticker',
            'packageId' => '1',
            'stickerId' => '100'
        ];
    } elseif ($userMessage == "ส่งลิงก์พิกัด") {
        $messages[] = [
            'type' => 'text',
            'text' => 'ตำแหน่งร้าน: https://www.google.com/maps?q=13.7563,100.5018'
        ];
    } elseif ($userMessage == "หน้าร้าน" || $userMessage == "สาขา") {
        $path = 'https://apibot.strawberryit.online/src/line_botv1';
        $messages[] = [
            'type' => 'flex',
            'altText' => 'รายการสถานที่ที่แนะนำ',
            'contents' => [
                'type' => 'carousel',
                'contents' => [

                    // สถานที่ 1
                    [
                        'type' => 'bubble',
                        'hero' => [
                            'type' => 'image',
                            'url' => $path . '/asset/img/techno.jpg',
                            'size' => 'full',
                            'aspectRatio' => '20:13',
                            'aspectMode' => 'cover'
                        ],
                        'body' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                [
                                    'type' => 'text',
                                    'text' => 'สาขาเทคโน',
                                    'weight' => 'bold',
                                    'size' => 'lg'
                                ],
                                [
                                    'type' => 'text',
                                    'text' => '1079/2 ถ. สุรนารายณ์ ตำบลในเมือง อำเภอเมืองนครราชสีมา นครราชสีมา 30000',
                                    'size' => 'sm',
                                    'color' => '#999999'
                                ]
                            ]
                        ],
                        'footer' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'spacing' => 'sm',
                            'contents' => [
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#FF0000', // เปลี่ยนสี
                                    'action' => [
                                        'type' => 'uri',
                                        'label' => 'เปิดแผนที่',
                                        'uri' => 'https://maps.app.goo.gl/spvMx9NAbo9jo3fg9'
                                    ]
                                ]
                            ]
                        ]
                    ],

                    // สถานที่ 2
                    [
                        'type' => 'bubble',
                        'hero' => [
                            'type' => 'image',
                            'url' => $path . '/asset/img/yamo.jpg',
                            'size' => 'full',
                            'aspectRatio' => '20:13',
                            'aspectMode' => 'cover'
                        ],
                        'body' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                [
                                    'type' => 'text',
                                    'text' => 'สาขาย่าโม',
                                    'weight' => 'bold',
                                    'size' => 'lg'
                                ],
                                [
                                    'type' => 'text',
                                    'text' => '700 ถนน ราชดำเนิน ตำบลในเมือง อำเภอเมืองนครราชสีมา นครราชสีมา 30000',
                                    'size' => 'sm',
                                    'color' => '#999999'
                                ]
                            ]
                        ],
                        'footer' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'spacing' => 'sm',
                            'contents' => [
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#FF0000', // เปลี่ยนสี
                                    'action' => [
                                        'type' => 'uri',
                                        'label' => 'เปิดแผนที่',
                                        'uri' => 'https://maps.app.goo.gl/RhpovjREXsevBjW98'
                                    ]
                                ]
                            ]
                        ]
                    ]

                ]
            ]
        ];
    } elseif ($userMessage == "เหลือกี่งวด") {
        $messages[] = [
            'type' => 'text',
            'text' => "ลูกค้าเหลืองวดที่ต้องชำระ " . $countUnpaid . " งวด"
        ];
    } elseif ($userMessage == "ชำระงวดละเท่าไหร่" || $userMessage == "งวดละเท่าไหร่") {
        $messages[] = [
            'type' => 'text',
            'text' => "ลูกค้าต้องชำระงวดละ " . $dueamnt . " บาท"
        ];
    } elseif ($userMessage == "เหลือ" || $userMessage == "เหลือเท่าไหร่" || $userMessage == "ยอดคงเหลือ" || $userMessage == "รวมยอด" || $userMessage == "ยอดทั้งหมด") {
        $messages[] = [
            'type' => 'text',
            'text' => "ลูกค้าเหลือยอดที่ต้องชำระ " . $sumdueamnt
        ];
    } elseif ($response != null) {
        $messages[] = [
            'type' => 'text',
            'text' => "respone ตอบกลับได้"
        ];
    } elseif ($userMessage == "สอบถามยอดชำระ" || $userMessage == "ยอดชำระ" || $userMessage == "ถามยอดชำระ" || $userMessage == "ถามยอด" || $userMessage == "ยอดชำระงวด" || $userMessage == "เช็ค/ชำระงวด") {
        $s = number_format($lateday * $latefee, 2);
        $n = $countUnpaid * $dueamnt;
        $l = number_format($s + $nextamnt, 2);
        $date = getCurrentDate();
        $messages[] = [
            'type' => 'text',
            'text' => "รายละเอียดการชำระค่างวด ของคุณ $ps_name
        เลขที่สัญญา $ct_no
        รุ่น $pdname 
        เงินดาวน์ $downamt บาท

        ยอดค้างชำระ
        ค่างวด เหลือ $sumdueamnt งวด ยอดที่ต้องชำระ $nextamnt บาท
        ค่าปรับรายวันทั้งหมด $lateday วัน วันละ $latefee บาท ยอดที่ต้องชำระ $s บาท

        ยอดรวมวันที่ $date เป็นเงิน  ....  บาท
        
        หนี้คงเหลือ $sum บาท
        
                                ",
            'type' => 'flex',
            'altText' => 'รายละเอียดการชำระค่างวด ของคุณ ' . $ps_name,
            'contents' => [
                'type' => 'carousel',
                'contents' => [

                    // ตอบกลับยอดชำระ
                    [
                        'type' => 'bubble',
                        'body' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'backgroundColor' => '#FFF8F0', // สีพื้นหลังใหม่ให้อ่านง่าย
                            'contents' => [
                                [
                                    'type' => 'text',
                                    'text' => "📄 รายละเอียดการชำระค่างวด",
                                    'weight' => 'bold',
                                    'size' => 'lg',
                                    'color' => '#222222',
                                    'margin' => 'md'
                                ],
                                [
                                    'type' => 'text',
                                    'text' => "👤 ลูกค้า: $ps_name\n📑 สัญญา: $ct_no\n📱 รุ่น: $pdname",
                                    'wrap' => true,
                                    'size' => 'sm',
                                    'color' => '#333333',
                                    'margin' => 'md'
                                ],
                                [
                                    'type' => 'separator',
                                    'margin' => 'md'
                                ],
                                [
                                    'type' => 'text',
                                    'text' => "📌 ค่างวดค้าง: $countUnpaid งวด\n➡️ งวดถัดไปต้องชำระ: " . number_format($nextamnt) . " บาท",
                                    'wrap' => true,
                                    'size' => 'sm',
                                    'color' => '#cc0000',
                                    'weight' => 'bold',
                                    'margin' => 'md'
                                ],
                                [
                                    'type' => 'text',
                                    'text' => "⚠️ ค่าปรับล่าช้า: $lateday วัน\n💸 รวมค่าปรับ: " . number_format($s) . " บาท",
                                    'wrap' => true,
                                    'size' => 'sm',
                                    'color' => '#cc6600',
                                    'margin' => 'md'
                                ],
                                [
                                    'type' => 'separator',
                                    'margin' => 'md'
                                ],
                                [
                                    'type' => 'text',
                                    'text' => "💼 หนี้คงเหลือ: " . number_format($sum) . " บาท",
                                    'wrap' => true,
                                    'size' => 'md',
                                    'weight' => 'bold',
                                    'color' => '#8a8a8aff',
                                    'margin' => 'md'
                                ],
                                [
                                    'type' => 'text',
                                    'text' => "🧾 ยอดรวมวันที่ $date:\n👉 ยอดที่ต้องชำระ: " . number_format($l) . " บาท",
                                    'wrap' => true,
                                    'size' => 'md',
                                    'weight' => 'bold',
                                    'color' => '#000000ff',
                                    'margin' => 'md'
                                ]
                            ]
                        ],
                        'footer' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'spacing' => 'sm',
                            'contents' => [
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#00b521ff',
                                    'action' => [
                                        'type' => 'uri',
                                        'label' => 'ชำระงวด',
                                        'uri' => 'https://strawberryit.biz'
                                    ]
                                ],
                            ]
                        ]
                    ],
                ]
            ]

        ];
    } elseif ($userMessage == "ติดต่อกับเจ้าหน้าที่") {
        $messages[] = [
            'type' => 'text',
            'text' => "ระบบได้ส่งแจ้งเตือนเรียบร้อย กรุณารอการติดต่อกลับจากเจ้าหน้าที่"
        ];
    } elseif ($userMessage == "สอบถาม") {
        $messages[] = [
            'type' => 'flex',
            'altText' => 'ติดต่อสอบถามเรื่องใด',
            'contents' => [
                'type' => 'carousel',
                'contents' => [

                    // คำถามที่ 1
                    [
                        'type' => 'bubble',
                        'body' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'backgroundColor' => '#F8EDED', // สีพื้นหลังของกล่อง body
                            'contents' => [
                                [
                                    'type' => 'text',
                                    'text' => 'สอบถามเกี่ยวกับงวด',
                                    'wrap' => true,
                                    'weight' => 'bold',
                                    'size' => 'md'
                                ]
                            ]
                        ],
                        'footer' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'spacing' => 'sm',
                            'contents' => [
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#6c757d',
                                    'action' => [
                                        'type' => 'message',
                                        'label' => 'ยอดชำระงวด',
                                        'text' => 'ยอดชำระงวด'
                                    ]
                                ],
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#6c757d',
                                    'action' => [
                                        'type' => 'message',
                                        'label' => 'ยอดคงเหลือ',
                                        'text' => 'ยอดคงเหลือ'
                                    ]
                                ],
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#6c757d',
                                    'action' => [
                                        'type' => 'message',
                                        'label' => 'สอบถามเรื่องอื่น',
                                        'text' => 'สอบถามเรื่องอื่น'
                                    ]
                                ],

                            ]
                        ]
                    ],

                    // คำถามที่ 2
                    [
                        'type' => 'bubble',
                        'body' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                [
                                    'type' => 'text',
                                    'text' => 'ค่าปรับ',
                                    'wrap' => true,
                                    'weight' => 'bold',
                                    'size' => 'md'
                                ]
                            ]
                        ],
                        'footer' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'spacing' => 'sm',
                            'contents' => [
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#6c757d',
                                    'action' => [
                                        'type' => 'message',
                                        'label' => 'เงื่อนไขการคิดค่าปรับ',
                                        'text' => 'เงื่อนไขการคิดค่าปรับ'
                                    ]
                                ],
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#6c757d',
                                    'action' => [
                                        'type' => 'message',
                                        'label' => 'ค่าปรับอื่นๆ',
                                        'text' => 'ค่าปรับอื่นๆ'
                                    ]
                                ],
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#6c757d',
                                    'action' => [
                                        'type' => 'message',
                                        'label' => 'ชำระล่าช้าได้กี่วัน ',
                                        'text' => 'ชำระล่าช้าได้กี่วัน '
                                    ]
                                ],

                            ]
                        ]
                    ],

                    // คำถามที่ 3
                    [
                        'type' => 'bubble',
                        'body' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'contents' => [
                                [
                                    'type' => 'text',
                                    'text' => 'ปลดล็อคระบบ',
                                    'wrap' => true,
                                    'weight' => 'bold',
                                    'size' => 'md'
                                ]
                            ]
                        ],
                        'footer' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'spacing' => 'sm',
                            'contents' => [
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#6c757d',
                                    'action' => [
                                        'type' => 'message',
                                        'label' => 'ปลดล็อคหน้าจอ ',
                                        'text' => 'ปลดล็อคหน้าจอ'
                                    ]
                                ],
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#6c757d',
                                    'action' => [
                                        'type' => 'message',
                                        'label' => 'ปลดล็อคแอพ',
                                        'text' => 'ปลดล็อคแอพ'
                                    ]
                                ],
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#6c757d',
                                    'action' => [
                                        'type' => 'message',
                                        'label' => 'ปลดล็อคไอคลาวด์',
                                        'text' => 'ปลดล็อคไอคลาวด์'
                                    ]
                                ],

                            ]
                        ]
                    ],


                ]
            ]
        ];
    } elseif ($userMessage == "สอบถามเรื่องอื่น") {
        $messages[] = [
            'type' => 'flex',
            'altText' => 'ติดต่อสอบถามเรื่องใด',
            'contents' => [
                'type' => 'carousel',
                'contents' => [
                    // คำถามที่ 1
                    [
                        'type' => 'bubble',
                        'body' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'backgroundColor' => '#F8EDED', // สีพื้นหลังของกล่อง body
                            'contents' => [
                                [
                                    'type' => 'text',
                                    'text' => 'สอบถามเรื่องอื่นเกี่ยวกับงวด',
                                    'wrap' => true,
                                    'weight' => 'bold',
                                    'size' => 'md'
                                ]
                            ]
                        ],
                        'footer' => [
                            'type' => 'box',
                            'layout' => 'vertical',
                            'spacing' => 'sm',
                            'contents' => [
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#6c757d',
                                    'action' => [
                                        'type' => 'message',
                                        'label' => 'เหลือกี่งวด',
                                        'text' => 'เหลือกี่งวด'
                                    ]
                                ],
                                [
                                    'type' => 'button',
                                    'style' => 'primary',
                                    'color' => '#6c757d',
                                    'action' => [
                                        'type' => 'message',
                                        'label' => 'งวดละเท่าไหร่',
                                        'text' => 'งวดละเท่าไหร่'
                                    ]
                                ],
                            ]
                        ]
                    ],
                ]
            ]
        ];
    } elseif ($userMessage == "เงื่อนไขการคิดค่าปรับ") {
        $messages[] = [
            'type' => 'text',
            'text' => "
                -ค่างวดผ่อนชำระไม่เกิน 2,000/งวด คิดค่าปรับล่าช้า 19บาท/วัน
                -ค่างวดผ่อนชำระมากกว่า 2,000/งวด คิดค่าปรับล่าช้า 29บาท/วัน
                            "
                        ];
    } elseif ($userMessage == "ค่าปรับอื่นๆ") {
        $messages[] = [
            'type' => 'text',
            'text' => "
                -ค่าเอกสารบอกกล่าวชำระหนี้ (โนติส) 
                หากค้างชำระเกิน 10 วัน จะออกเอกสารแจ้งเตือนชำระ มีค่าบริการ 150บาท/ฉบับ
                -ค่าติดตามลงพื้นที่
                หากค้างชำระเกิน 15 วัน บริษัทจะส่งตัวแทน/พนักงานภาคสนามลงพื้นที่ติดตาม คิดค่าติดตาม 400 บาท/รอบ

            "
        ];
    } elseif ($userMessage == "ชำระล่าช้าได้กี่วัน ") {
        $messages[] = [
            'type' => 'text',
            'text' => "
                เนื่องจากทางบริษัทมีมาตรการช่วยเหลือลูกค้า โดยละเว้นค่าปรับ ใน 5 วันแรก 
                -หากชำระล่าช้า 3 วัน ระบบจะล็อควอลเปเปอร์ จอแดง แจ้งเตือนชำระ 
                -หากชำระล่าช้า 5 วัน ระบบจะล็อค แอพอัตโนมัติ  
                            "
        ];
    } else {
        // $userMessage = $event['message']['text'] ?? '';
        // replySimple($replyToken, "ขออภัยครับ ระบบไม่เข้าใจคำถามนี้\nเราได้ส่งข้อความของคุณให้เจ้าหน้าที่แล้ว\nกรุณารอการตอบกลับจากเจ้าหน้าที่");
        replySimple($replyToken, "ขออภัยครับ ระบบไม่เข้าใจคำถามนี้\nหากต้องการสอบถามเรื่องใดกรุณาพิมพ์ดั่งนี้\n 1.สอบถามยอดชำระ \n 2.ติดต่อกับเจ้าหน้าที่");
    }
    $body = json_encode([
        'replyToken' => $replyToken,
        'messages' => $messages
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $result = curl_exec($ch);
    curl_close($ch);
}

echo "OK";
