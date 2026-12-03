
<?php
http_response_code(200);
$content = file_get_contents('php://input');
$events = json_decode($content, true);
require('../line_bot/database/postgrescn.php');

$accessToken = 'LzE1rhbpJjrSYn5IOSTYVBL0tK49sOKV/OfY8Q+JewoDPtPfqSTRZ7M0sYJTuHFjtyBw1UU3F50gG9VAg68b6nYeyiG1D7HzR+YnJhMBl1pGB+ZkVa1fn0G6V1pa/WPj/25umFsQumoq6aZlBXAByAdB04t89/1O/w1cDnyilFU=';
$n8n_url = "https://59ee1b804471.ngrok-free.app/webhook/auto-slip";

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
                $lateday = filterLateday($ct_no);
                $latefee = filterLatefee($ct_no);
                $duetabl = filterDuetabl($ct_no);
                $sumduetabl = filterSumDuetabl($ct_no);
                $duedate = filterDuedate($ct_no);
                $sumdueamnt = filterSumDue($ct_no);
                $countUnpaid = filterUnpaid($ct_no);
                $sum = $sumduetabl;

                file_put_contents("log.txt", "UserID: $userId\nps_id: $ps_id\nct_no: $ct_no\nlateday: $lateday\n$sum", FILE_APPEND);

                replyToUser($replyToken, $userMessage, $dueamnt, $sumdueamnt, $countUnpaid, $ps_name, $ct_no, $lateday, $latefee, $sumdueamnt, $duetabl, $sum, $duedate , $response);
            }
             elseif ($messageType == 'image') {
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
                replySimple($replyToken, "ระบบได้บันทึกสลิปเรียบร้อยแล้ว กำลังส่งให้เจ้าหน้าที่ตรวจสอบ");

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
                        'Authorization: Bearer e2f9b28f-f9a5-44bd-9d7d-8af031eea13c', // ← เปลี่ยนเป็น Token จริงของ Thunder
                    ),
                ));

                $response = curl_exec($curl);
                return $response;

                // แปลง response เป็น array
                $data = json_decode($response, true);

                if (isset($data['status']) && $data['status'] == 200) {
                    $info = $data['data'];
                    $amount = number_format($info['amount']['amount'], 2);
                    $date = date('Y-m-d H:i', strtotime($info['date']));
                    $sender = $info['sender']['account']['name']['th'] . ' (' . $info['sender']['bank']['short'] . ')';
                    $senderAcc = $info['sender']['account']['bank']['account'];
                    $receiver = $info['receiver']['account']['name']['th'] . ' (' . $info['receiver']['bank']['short'] . ')';
                    $receiverAcc = $info['receiver']['account']['bank']['account'];
                    $ref = $info['transRef'];

                    $flexMessage = [
                        "type" => "flex",
                        "altText" => "ผลการตรวจสอบสลิป",
                        "contents" => [
                            "type" => "bubble",
                            "header" => [
                                "type" => "box",
                                "layout" => "vertical",
                                "contents" => [[
                                    "type" => "text",
                                    "text" => "ตรวจสอบสลิปสำเร็จ",
                                    "weight" => "bold",
                                    "size" => "lg",
                                    "color" => "#1DB446"
                                ]]
                            ],
                            "body" => [
                                "type" => "box",
                                "layout" => "vertical",
                                "spacing" => "md",
                                "contents" => [
                                    makeRow("จำนวนเงิน", "฿$amount"),
                                    ["type" => "separator"],
                                    makeRow("จาก", $sender),
                                    makeRow("เลขบัญชี", $senderAcc),
                                    ["type" => "separator"],
                                    makeRow("ไปยัง", $receiver),
                                    makeRow("เลขบัญชี", $receiverAcc),
                                    ["type" => "separator"],
                                    makeRow("วันที่", $date),
                                    makeRow("Ref", $ref)
                                ]
                            ]
                        ]
                    ];

                    // ส่ง Flex Message
                    replyFlex($replyToken, $flexMessage);
                } else {
                    replySimple($replyToken, "ไม่สามารถอ่านข้อมูลจากสลิปได้");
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
                    replySimple($replyToken, "ดูผลลัพธ์: $url");
                } else {
                    $error = curl_error($curl);
                    replySimple($replyToken, "เกิดข้อผิดพลาด: " . $error);
                }


                curl_close($curl);

                // ลบไฟล์ภาพชั่วคราว
                unlink($tempFilePath);


                // ส่งผลลัพธ์กลับผู้ใช้ถ้าต้องการ
                // ตัวอย่าง: ตอบกลับผลลัพธ์ OCR หรือข้อมูลสลิป
                // $result = json_decode($response, true);
                // if (!empty($result['status']) && $result['status'] == 'success') {
                //     replySimple($replyToken, "ตรวจสอบสำเร็จ: " . $result['data']['message']);
                // } else {
                //     replySimple($replyToken, "ไม่สามารถตรวจสอบสลิปได้ กรุณาลองใหม่อีกครั้ง");
                // }
            }


            // elseif ($messageType == 'image') {
            //     $messageId = $event['message']['id'];
            //     $imageUrl = "https://api-data.line.me/v2/bot/message/$messageId/content";

            //     $ch = curl_init($imageUrl);
            //     curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            //     curl_setopt($ch, CURLOPT_HTTPHEADER, [
            //         "Authorization: Bearer $accessToken"
            //     ]);
            //     $imageData = curl_exec($ch);
            //     curl_close($ch);

            //     $ps_id = filter($userId);
            //     $ps_name = filterPsName($ps_id);

            //     $boundary = uniqid();
            //     $delimiter = '-------------' . $boundary;
            //     $postData = buildMultipartData($imageData, $messageId, $userId, $ps_name , $boundary);

            //     $ch = curl_init($n8n_url);
            //     curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            //     curl_setopt($ch, CURLOPT_POST, true);
            //     curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            //     curl_setopt($ch, CURLOPT_HTTPHEADER, [
            //         "Content-Type: multipart/form-data; boundary=" . $delimiter,
            //         "Content-Length: " . strlen($postData)
            //     ]);
            //     curl_exec($ch);
            //     curl_close($ch);

            //     replySimple($replyToken, "เราได้รับสลิปของคุณแล้ว กำลังส่งให้เจ้าหน้าที่ตรวจสอบ");
            // }
            /////////////////////////////////////////////////////////////////////////////////
            // elseif ($messageType == 'image') {
            //     $messageId = $event['message']['id'];
            //     $imageUrl = "https://api-data.line.me/v2/bot/message/$messageId/content";

            //     // ดึงข้อมูลภาพจาก LINE
            //     $ch = curl_init($imageUrl);
            //     curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            //     curl_setopt($ch, CURLOPT_HTTPHEADER, [
            //         "Authorization: Bearer $accessToken"
            //     ]);
            //     $imageData = curl_exec($ch);
            //     curl_close($ch);

            //     // แปลงเป็น base64
            //     $base64Image = base64_encode($imageData);
            //     $ps_id = filter($userId);
            //     $ps_name = filterPsName($ps_id);

            //     // เตรียมข้อมูล JSON สำหรับส่งไปยัง n8n
            //     $payload = json_encode([
            //         'userId' => $userId,
            //         'name' => $ps_name,
            //         'messageId' => $messageId,
            //         'imageBase64' => $base64Image
            //     ]);

            //     // ส่งไปยัง n8n
            //     $ch = curl_init($n8n_url);
            //     curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            //     curl_setopt($ch, CURLOPT_POST, true);
            //     curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            //     curl_setopt($ch, CURLOPT_HTTPHEADER, [
            //         "Content-Type: application/json",
            //         "Content-Length: " . strlen($payload)
            //     ]);
            //     curl_exec($ch);
            //     curl_close($ch);

            //     // ตอบกลับผู้ใช้
            //     replySimple($replyToken, "เราได้รับสลิปของคุณแล้ว กำลังส่งให้เจ้าหน้าที่ตรวจสอบ");
            // } 
            // else {
            //     $userMessage = $event['message']['text'] ?? '';
            //     $payload = [
            //         'userId' => $userId,
            //         'message' => $userMessage
            //     ];

            //     $ch = curl_init($n8n_url);
            //     curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            //     curl_setopt($ch, CURLOPT_POST, true);
            //     curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            //     curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            //     curl_exec($ch);
            //     curl_close($ch);

            //     replySimple($replyToken, "ขออภัยครับ ระบบไม่เข้าใจคำถามนี้\nเราได้ส่งข้อความของคุณให้เจ้าหน้าที่แล้ว");
            // }
        }
    }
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


function buildMultipartData($imageData, $messageId, $userId, $ps_name, $boundary)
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

    // ปิดท้าย multipart
    $data .= "--" . $delimiter . "--" . $eol;

    return $data;
}


function replySimple($replyToken, $message)
{
    global $accessToken;

    $url = 'https://api.line.me/v2/bot/message/reply';
    $headers = [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken
    ];

    $body = json_encode([
        'replyToken' => $replyToken,
        'messages' => [['type' => 'text', 'text' => $message]]
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_exec($ch);
    curl_close($ch);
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
    // $sql = "SELECT dueamnt FROM tbl_contractduetable WHERE ct_no = :ct_no";
    // $stmt = $connection->prepare($sql);
    // $stmt->bindParam(':ct_no', $ct_no);
    // $stmt->execute();

    // if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    //     return $row['dueamnt'];
    // } else {
    //     return 0; // หรือ null แล้วแต่กรณีที่ต้องการ
    // }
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

        if (!empty($row["duepaydate"])) {
            $sumPaid += $row['dueamnt'];
        } else {
            $sumdueamnt += $row['dueamnt'];
            $countUnpaid++;
        }
    }
    // return $countUnpaid;
    return $countUnpaid;
}


// function buildMultipartData($fileData, $messageId, $userId, $boundary)
// {
//     $eol = "\r\n";
//     $delimiter = '-------------' . $boundary;

//     $data = '';
//     $data .= "--" . $delimiter . $eol;
//     $data .= 'Content-Disposition: form-data; name="userId"' . $eol . $eol;
//     $data .= $userId . $eol;

//     $data .= "--" . $delimiter . $eol;
//     $data .= 'Content-Disposition: form-data; name="image"; filename="slip.jpg"' . $eol;
//     $data .= 'Content-Type: image/jpeg' . $eol . $eol;
//     $data .= $fileData . $eol;

//     $data .= "--" . $delimiter . "--" . $eol;

//     return $data;
// }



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
function replyToUser($replyToken, $userMessage,  $dueamnt, $sumdueamnt, $countUnpaid, $ps_name, $ct_no, $lateday, $latefee, $sumlateamnt, $sumduetabl, $sum, $duedate , $response)
{
    $accessToken = 'LzE1rhbpJjrSYn5IOSTYVBL0tK49sOKV/OfY8Q+JewoDPtPfqSTRZ7M0sYJTuHFjtyBw1UU3F50gG9VAg68b6nYeyiG1D7HzR+YnJhMBl1pGB+ZkVa1fn0G6V1pa/WPj/25umFsQumoq6aZlBXAByAdB04t89/1O/w1cDnyilFU=';

    $url = 'https://api.line.me/v2/bot/message/reply';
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
    } elseif ($userMessage == "หน้าร้าน") {
        $path = 'https://cf61972e3266.ngrok-free.app/line_botv1';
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
    } elseif ($userMessage == "เหลือ" || $userMessage == "เหลือเท่าไหร่" || $userMessage == "ยอดคงเหลือ" || $userMessage == "รวมยอด" || $userMessage == "ยอดทั้งหมดเท่าไหร่" || $userMessage == "ยอดทั้งหมด") {
        $messages[] = [
            'type' => 'text',
            'text' => "ลูกค้าเหลือยอดที่ต้องชำระ " . $sumdueamnt
        ];
    }
    // elseif ($userMessage == "สีเหลือง") {
    //     $messages[] = [
    //         'type' => 'text',
    //         'text' => "yellow"
    //     ];
    // }
    // elseif ($userMessage == "สอบถามยอดชำระ" || $userMessage == "ยอดชำระ" || $userMessage == "ถามยอดชำระ" || $userMessage == "ถามยอด") {
    //     $s = $lateday * $latefee;
    //     $n = $countUnpaid * $dueamnt;
    //     $l = $s + $n;
    //     $messages[] = [
    //         'type' => 'text',
    //         'text' => "รายละเอียดการชำระค่างวด ของคุณ $ps_name
    //     เลขที่สัญญา $ct_no
    //     ประเภท : ค่าปรับ
    //     มีการจ่ายล่าช้า $lateday วัน 
    //     วันละ $latefee บาท
    //     ยอดที่ต้องชำระ ค่าปรับ คือ $s บาท

    //     ประเภท : ค่าออกโนติส
    //     ยอดที่ต้องชำระ ค่าออกโนติส คือ 0 บาท

    //     ประเภท : ค่าลงพื้นที่
    //     ยอดที่ต้องชำระ ค่าลงพื้นที่ คือ 0 บาท

    //     ประเภท : ค่างวด
    //     ค่างวดทั้งหมดมี $countUnpaid งวด
    //     งวดละ $dueamnt บาท
    //     ยอดชำระค่างวดรวม $n บาท

    //     หนี้คงเหลือ $sum บาท


    //     รวมยอดชำระทั้งหมด $l บาท
    //                             "
    //     ];
    // } 
    // elseif ($userMessage == "สอบถามยอดชำระ" || $userMessage == "ยอดชำระ" || $userMessage == "ถามยอดชำระ" || $userMessage == "ถามยอด") {
    //     $s = $lateday * $latefee;
    //     $n = $countUnpaid * $dueamnt;
    //     $l = $s + $n;
    //     $messages[] = [
    //         'type' => 'text',
    //         'text' => "รายละเอียดการชำระค่างวด ของคุณ $ps_name
    //     เลขที่สัญญา $ct_no
    //     ประเภท : ค่าปรับ
    //     มีการจ่ายล่าช้า $lateday วัน 
    //     วันละ $latefee บาท
    //     ยอดที่ต้องชำระ $s บาท

    //     ประเภท : ค่าออกโนติส
    //     ยอดที่ต้องชำระ 0 บาท

    //     ประเภท : ค่าลงพื้นที่
    //     ยอดที่ต้องชำระ 0 บาท

    //     ประเภท : ค่างวด งวดที่ $duedate
    //     ยอดที่ต้องชำระ $dueamnt บาท


    //     หนี้คงเหลือ $sum บาท

    //                             "
    //     ];
    // }
    elseif ($response != null){
        $messages[] = [
            'type' => 'text',
            'text' => "respone ตอบกลับได้"
        ];

    }
    elseif ($userMessage == "สอบถามยอดชำระ" || $userMessage == "ยอดชำระ" || $userMessage == "ถามยอดชำระ" || $userMessage == "ถามยอด") {
        $s = $lateday * $latefee;
        $n = $countUnpaid * $dueamnt;
        $l = $s + $n;
        $messages[] = [
            'type' => 'text',
            'text' => "รายละเอียดการชำระค่างวด ของคุณ $ps_name
        เลขที่สัญญา $ct_no
        ประเภท : ค่าปรับ
        มีการจ่ายล่าช้า $lateday วัน 
        วันละ $latefee บาท
        ยอดที่ต้องชำระ $s บาท

        ประเภท : ค่างวด เหลือ $countUnpaid งวด
        ยอดที่ต้องชำระ $dueamnt บาท

        หนี้คงเหลือ $sum บาท
        
                                "
        ];
    } elseif ($userMessage == "มะม่วง") {
        $messages[] = [
            'type' => 'text',
            'text' => "mango"
        ];
    } elseif ($userMessage == "มีด") {
        $messages[] = [
            'type' => 'text',
            'text' => "อีโต้"
        ];
    } elseif ($userMessage == "ติดต่อกับเจ้าหน้าที่") {
        $messages[] = [
            'type' => 'text',
            'text' => "ระบบได้ส่งแจ้งเตือนเรียบร้อย กรุณารอการติดต่อกลับจากเจ้าหน้าที่"
        ];
    } else {
        $userMessage = $event['message']['text'] ?? '';
        // replySimple($replyToken, "ขออภัยครับ ระบบไม่เข้าใจคำถามนี้\nเราได้ส่งข้อความของคุณให้เจ้าหน้าที่แล้ว\nกรุณารอการตอบกลับจากเจ้าหน้าที่");
        replySimple($replyToken, "ขออภัยครับ ระบบไม่เข้าใจคำถามนี้\nหากต้องการสอบถามเรื่องใดกรุณาพิมพ์ดั่งนี้\n 1.สอบถามยอดชำระ \n 2.ติดต่อกับเจ้าหน้าที่");
    }

    //  else {
    //     $n8n_url = "https://1dab1f4f3803.ngrok-free.app/webhook/line-slip";
    //     $accessToken = 'YOUR_LINE_ACCESS_TOKEN'; // เปลี่ยนเป็น Token ของคุณจริง

    //     // ตรวจสอบว่าเป็นข้อความหรือรูปภาพ
    //     if ($userMessage['message']['type'] === 'image') {
    //         $messageId = $userMessage['message']['id'];
    //         $userId = $userMessage['source']['userId'];

    //         // ดึงภาพจาก LINE server
    //         $imageUrl = "https://api-data.line.me/v2/bot/message/$messageId/content";
    //         $ch = curl_init($imageUrl);
    //         curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    //         curl_setopt($ch, CURLOPT_HTTPHEADER, [
    //             "Authorization: Bearer $accessToken"
    //         ]);
    //         $imageData = curl_exec($ch);
    //         curl_close($ch);

    //         // สร้าง multipart สำหรับส่งภาพ
    //         $boundary = uniqid();
    //         $delimiter = '-------------' . $boundary;
    //         $postData = buildMultipartData($imageData, $messageId, $userId, $boundary);

    //         $ch = curl_init($n8n_url);
    //         curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    //         curl_setopt($ch, CURLOPT_POST, true);
    //         curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    //         curl_setopt($ch, CURLOPT_HTTPHEADER, [
    //             "Content-Type: multipart/form-data; boundary=" . $delimiter,
    //             "Content-Length: " . strlen($postData)
    //         ]);
    //         $n8n_response = curl_exec($ch);
    //         curl_close($ch);

    //         $messages[] = [
    //             'type' => 'text',
    //             'text' => "เราได้รับสลิปของคุณแล้ว กำลังส่งให้เจ้าหน้าที่ตรวจสอบ"
    //         ];
    //     } 
    //     else {
    //         // ข้อความธรรมดา
    //         $userMessage = $userMessage['message']['text'];
    //         $replyToken = $userMessage['replyToken'];
    //         $userId = $userMessage['source']['userId'];

    //         $payload = [
    //             'userId' => $userId,
    //             'message' => $userMessage
    //         ];

    //         $ch = curl_init($n8n_url);
    //         curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    //         curl_setopt($ch, CURLOPT_POST, true);
    //         curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    //         curl_setopt($ch, CURLOPT_HTTPHEADER, [
    //             'Content-Type: application/json'
    //         ]);

    //         $n8n_response = curl_exec($ch);
    //         curl_close($ch);

    //         $messages[] = [
    //             'type' => 'text',
    //             'text' => "ขออภัยครับ ระบบไม่เข้าใจคำถามนี้\nเราได้ส่งข้อความของคุณให้เจ้าหน้าที่แล้ว"
    //         ];
    //     }
    // }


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
