<?php
require('../line_bot/database/postgrescn.php');
date_default_timezone_set('Asia/Bangkok');

$accessToken = 'LzE1rhbpJjrSYn5IOSTYVBL0tK49sOKV/OfY8Q+JewoDPtPfqSTRZ7M0sYJTuHFjtyBw1UU3F50gG9VAg68b6nYeyiG1D7HzR+YnJhMBl1pGB+ZkVa1fn0G6V1pa/WPj/25umFsQumoq6aZlBXAByAdB04t89/1O/w1cDnyilFU=';
// $path = 'https://apibot.strawberryit.online/src/line_botv1';
$path = 'https://2e85-1-46-8-199.ngrok-free.app/line_botv1';


// ===== UTIL =====
function logg($msg)
{
    file_put_contents(__DIR__ . "/log.txt", date("Y-m-d H:i:s") . " | " . print_r($msg, true) . "\n", FILE_APPEND);
}

function reply($replyToken, $messages, $accessToken)
{
    $url = 'https://api.line.me/v2/bot/message/reply';

    $postData = [
        'replyToken' => $replyToken,
        'messages' => $messages
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    $result = curl_exec($ch);
    curl_close($ch);

    logg(["reply_result" => $result]);
}

function text($str)
{
    return ["type" => "text", "text" => $str];
}

// ===== INPUT =====
$content = file_get_contents('php://input');
$events = json_decode($content, true);
logg(["input" => $events]);

if (empty($events['events'])) {
    http_response_code(200);
    exit;
}

foreach ($events['events'] as $event) {

    $replyToken = $event['replyToken'] ?? null;
    $userId = $event['source']['userId'] ?? null;

    if (!$replyToken || !$userId) continue;

    // ===== TEXT =====
    if ($event['type'] === 'message' && $event['message']['type'] === 'text') {

        $userMessage = trim($event['message']['text']);

        // ===== DB =====
        $ps_id = filterUser($userId);

        if (!$ps_id) {
            reply($replyToken, [text("❌ ไม่พบข้อมูลลูกค้า")], $accessToken);
            continue;
        }

        $ct_no = filterCtNo($ps_id);
        $ps_name = filterPsName($ps_id);

        $dueamnt = filterDue($ct_no) ?? 0;
        $sumdue = filterSumDue($ct_no) ?? 0;
        $countUnpaid = filterUnpaid($ct_no) ?? 0;

        $tblpay = filterTblPay($ct_no) ?? 0;

        $lateday = filterLateday($ct_no);
        $latefee = filterLatefee($ct_no) ?? 0;
        $nextamnt = filterNextAmnt($ct_no) ?? 0;

        $pdname = filterPdname($ct_no);
        $downamt = filterDownAmnt($ct_no) ?? 0;

        $sumduetabl = filterSumDuetabl($ct_no) ?? 0;
        $sum = $sumduetabl;

        logg(compact('ps_id', 'ct_no', 'dueamnt', 'sumdue', 'countUnpaid'));

        $messages = [];

        // ===== COMMAND =====
        if (in_array($userMessage, ["สวัสดี", "สวัสดีครับ", "สวัสดีค่ะ"])) {
            $messages[] = text("สวัสดีครับ\n1.สอบถามยอดชำระ\n2.ติดต่อเจ้าหน้าที่");
        } elseif ($userMessage === "งวดละเท่าไหร่") {

            $messages[] = text("งวดละ " . number_format($dueamnt) . " บาท");
        } elseif ($userMessage === "เหลือกี่งวด") {
            $messages[] = text("เหลือ " . $countUnpaid . " งวด");
        } elseif ($userMessage === "ยอดคงเหลือ") {

            $messages[] = text("ยอดคงเหลือ " . number_format($sumdue) . " บาท");
        } elseif (
            $userMessage === "สอบถามยอดชำระ" ||
            $userMessage === "สอบถามยอดชำระค่ะ" ||
            $userMessage === "ยอดชำระ" ||
            $userMessage === "ถามยอดชำระ" ||
            $userMessage === "ถามยอด" ||
            $userMessage === "ยอดชำระงวด" ||
            $userMessage === "เช็ค/ชำระงวด" ||
            $userMessage === "เช็คชำระงวด"
        ) {

            $s = number_format($lateday * $latefee, 2);
            $l = number_format(($lateday * $latefee) + $nextamnt, 2);
            $date = getCurrentDate();

            $messages[] = [
                "type" => "flex",
                "altText" => "รายละเอียดการชำระค่างวด",
                "contents" => [
                    "type" => "bubble",
                    "body" => [
                        "type" => "box",
                        "layout" => "vertical",
                        "contents" => [

                            [
                                "type" => "text",
                                "text" => "📄 รายละเอียดการชำระค่างวด",
                                "weight" => "bold",
                                "size" => "lg"
                            ],

                            [
                                "type" => "text",
                                "text" => "วันที่: $date"
                            ],

                            [
                                "type" => "text",
                                "text" => "ลูกค้า: $ps_name"
                            ],
                            [
                                "type" => "text",
                                "text" => "สัญญา: $ct_no"
                            ],
                            [
                                "type" => "text",
                                "text" => "รุ่น: $pdname"
                            ],
                            [
                                "type" => "text",
                                "text" => "เงินดาวน์: " . number_format($downamt) . " บาท"
                            ],

                            [
                                "type" => "separator"
                            ],

                            [
                                "type" => "text",
                                "text" => "ค่างวดค้าง: $countUnpaid งวด"
                            ],
                            [
                                "type" => "text",
                                "text" => "งวดถัดไป: " . number_format($nextamnt) . " บาท"
                            ],

                            [
                                "type" => "text",
                                "text" => "ค่าปรับ: $lateday วัน"
                            ],
                            [
                                "type" => "text",
                                "text" => "รวมค่าปรับ: $s บาท"
                            ],

                            [
                                "type" => "separator"
                            ],

                            [
                                "type" => "text",
                                "text" => "หนี้คงเหลือ: " . number_format($sum) . " บาท",
                                "weight" => "bold"
                            ],

                            [
                                "type" => "text",
                                "text" => "ยอดรวม: $l บาท",
                                "weight" => "bold"
                            ]
                        ]
                    ],
                    "footer" => [
                        "type" => "box",
                        "layout" => "vertical",
                        "contents" => [
                            [
                                "type" => "button",
                                "style" => "primary",
                                "action" => [
                                    "type" => "uri",
                                    "label" => "ชำระงวด",
                                    "uri" => "https://strawberryit.biz"
                                ]
                            ]
                        ]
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
        } elseif ($userMessage == "ประวัติการผ่อน") {
            $messages[] = [
                'type' => 'text',
                'text' => "ประวัติการชำระ \n" . $tblpay
            ];
        } elseif ($userMessage == "การคิดค่าปรับ" || $userMessage == "ค่าปรับ") {
            $s = number_format($lateday * $latefee, 2);
            $date = getCurrentDate();
            $messages[] = [
                "type" => "flex",
                "altText" => "รายละเอียดค่าปรับ",
                "contents" => [
                    "type" => "bubble",
                    "body" => [
                        "type" => "box",
                        "layout" => "vertical",
                        "contents" => [

                            [
                                "type" => "text",
                                "text" => "📄 รายละเอียดค่าปรับ",
                                "weight" => "bold",
                                "size" => "lg"
                            ],

                            [
                                "type" => "text",
                                "text" => "วันที่: $date"
                            ],

                            [
                                "type" => "text",
                                "text" => "ลูกค้า: $ps_name"
                            ],
                            [
                                "type" => "text",
                                "text" => "ค่าปรับ: $lateday วัน"
                            ],
                            [
                                "type" => "text",
                                "text" => "รวมค่าปรับ: $s บาท"
                            ],
                        ]
                    ],
                    "footer" => [
                        "type" => "box",
                        "layout" => "vertical",
                        "contents" => [
                            [
                                "type" => "button",
                                "style" => "primary",
                                "action" => [
                                    "type" => "uri",
                                    "label" => "ชำระงวด",
                                    "uri" => "https://strawberryit.biz"
                                ]
                            ]
                        ]
                    ]
                ]
            ];
        } elseif ($userMessage == "ชำระล่าช้าได้กี่วัน" || $userMessage == "การล่าช้า" || $userMessage == "ล่าช้า") {
            $messages[] = [
                'type' => 'text',
                'text' => "แอดมินแนะนำลูกค้า ไม่ควรชำระล่าช้าถึง 3 วัน เพื่อการใช้งานอย่างต่อเนื่องนะคะ
หากล่าช้า 3 วัน แอพพลิเคชั่น จะถูกระงับการใช้งานอัตโนมัติ
หากล่าช้า 1 วันจะมีการขึ้นเเจ้งเตือนหน้าจอเเจ้งชำระยอด
( สามารถปลดล็อคได้ หลังจากลูกค้าชำระยอดตรบตามจำนวนที่ค้าง เท่านั้นนะคะ )"
            ];
        } elseif ($userMessage == "การล็อค" || $userMessage == "กี่วันล็อคเครื่อง" || $userMessage == "ล็อคเครื่อง") {
            $messages[] = [
                'type' => 'text',
                'text' => "หากลูกค้าล่าช้า 3 วัน แอพพลิเคชั่น จะเริ่มระงับการใช้งานอัตโนมัติ 
และสามารถปลดล็อคได้ หลังจากลูกค้าชำระค่างวดพร้อมค่าปรับครบตามจำนวนที่ค้าง เท่านั้นนะคะ🍓📩)"
            ];
        } elseif ($userMessage == "เลขที่บัญชี" || $userMessage == "ขอเลขบัญชี" || $userMessage == "เลขบัญชี") {
            $messages[] = [
                "type" => "flex",
                "altText" => "เลขที่บัญชี",
                "contents" => [
                    "type" => "bubble",
                    "body" => [
                        "type" => "box",
                        "layout" => "vertical",
                        "contents" => [

                            [
                                "type" => "text",
                                "text" => "📄 รายละเอียดเลขที่บัญชี",
                                "weight" => "bold",
                                "size" => "lg"
                            ],
                            [
                                "type" => "text",
                                "text" => "เลขที่บัญชี: 1538276460"
                            ],
                            [
                                "type" => "text",
                                "text" => "ธนาคาร : กสิกรไทย  "
                            ],

                            [
                                "type" => "text",
                                "text" => "ชื่อบัญชี : บจก.วีเอ็นซี โมบาย"
                            ],

                            [
                                "type" => "text",
                                "text" => "โอนชำระแล้วแจ้งสลิปได้เลยค่ะ 💗"
                            ],

                        ]
                    ],
                ]
            ];
        } elseif ($userMessage === "คืนเครื่อง" || $userMessage === "คืนเครื่องได้ไหม" || $userMessage === "ต้องการคืนเครื่อง") {
            $messages[] = text("ขึ้นอยู่กับการพิจารณาของเจ้าหน้าที่ พิจารณาจากสภาพเครื่องและจำนวนการจ่ายค่างวด");
        } elseif ($userMessage === "ยึดเครื่อง" || $userMessage === "ติดต่อไถ่ถอนเครื่อง") {
            $messages[] = text("ขึ้นอยู่กับการพิจารณาของเจ้าหน้าที่ /อำนวยการ");
        } elseif ($userMessage === "คืนเครื่องเสียเครดิตไหม") {
            $messages[] = text("ในส่วนนี้จะขึ้นอยู่กับเงื่อนไขของทางบริษัทและการพิจารณาของทางเจ้าหน้าที่สินเชื่อค่ะ");
        } elseif ($userMessage === "ปลดระบบ" || $userMessage === "ชำระครบแล้วต้องทำยังไง" || $userMessage === "ชำระครบ" || $userMessage === "ปิดงวด" || $userMessage === "ปลดไอคราว") {
            $messages[] = text(" หลังจากที่ลูกค้าชำระค่างวดงวดสุดท้ายแล้ว ทางแอดมินจะทำการส่งเรื่องให้ทางฝ่ายบัญชีตรวจสอบยอดชำระทั้งหมด 
และจะมีเจ้าหน้าที่ไอทีติดต่อแจ้งลูกค้าทางไลน์ชำระงวด เพื่อดำเนินการปลดล็อคระบบ ภายใน 3-5 วันทำการ
หากกรณีที่ล่าช้าเกินกำหนด ลูกค้าสามารถติดต่อทางแอดมินได้เลยค่ะ
 รบกวนขอเบอร์ติดต่อและช่วงเวลาที่ลูกค้าสะดวกรับสาย เพื่อปลดล็อคระบบ ด้วยนะคะ ขอบคุณค่ะ");
        } elseif ($userMessage == "ติดต่อรับกล่อง" || $userMessage == "ต้องการกล่อง" || $userMessage == "รับกล่อง") {
            $messages[] = [
                'type' => 'text',
                'text' => "เนื่องจากกล่องมีจำนวนมาก ต้องใช้เวลาในการค้นหาประมาณ 7-15 วัน หากพบแล้วแอดมินจะแจ้งกลับภายหลัง ขออภัยในความไม่สะดวก / สอบถามค่าจัดส่งพิมพ์: ค่าส่งกล่อง"
            ];
        } elseif ($userMessage == "ค่าจัดส่งกล่อง" || $userMessage == "ค่าส่งกล่อง" || $userMessage == "จัดส่ง") {
            $messages[] = [
                'type' => 'text',
                'text' => "ทางบริษัทจัดส่งกล่องให้ลูกค้าแบบมีประกัน มีค่าจัดส่ง 150 บาท
รบกวนลูกค้าแจ้งที่อยู่-เบอร์ติดต่อ และชำระค่าจัดส่งกล่องเข้ามาด้วยนะคะ/ขอบคุณค่ะ"
            ];
        } elseif ($userMessage == "รับกล่องที่สาขา" || $userMessage == "สาขา") {
            $messages[] = [
                'type' => 'flex',
                'altText' => 'สาขา',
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
                                        'text' => 'จังหวัดโคราช 5 สาขา',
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
                                            'label' => 'สาขา หน้าเทคโน',
                                            'text' => 'สาขา หน้าเทคโน'
                                        ]
                                    ],
                                    [
                                        'type' => 'button',
                                        'style' => 'primary',
                                        'color' => '#6c757d',
                                        'action' => [
                                            'type' => 'message',
                                            'label' => 'สาขา บ้านเกาะ',
                                            'text' => 'สาขา บ้านเกาะ'
                                        ]
                                    ],
                                    [
                                        'type' => 'button',
                                        'style' => 'primary',
                                        'color' => '#6c757d',
                                        'action' => [
                                            'type' => 'message',
                                            'label' => 'สาขา โอเอ็มในหัวทะเล',
                                            'text' => 'สาขา โอเอ็มในหัวทะเล'
                                        ]
                                    ],
                                    [
                                        'type' => 'button',
                                        'style' => 'primary',
                                        'color' => '#6c757d',
                                        'action' => [
                                            'type' => 'message',
                                            'label' => 'สาขา เซ็นทรัลโคราช',
                                            'text' => 'สาขา เซ็นทรัลโคราช'
                                        ]
                                    ],
                                    [
                                        'type' => 'button',
                                        'style' => 'primary',
                                        'color' => '#6c757d',
                                        'action' => [
                                            'type' => 'message',
                                            'label' => 'สาขา เดอะมอลล์โคราช',
                                            'text' => 'สาขา เดอะมอลล์โคราช'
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
                                        'text' => 'จังหวัดขอนแก่น 2 สาขา ',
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
                                            'label' => 'สาขา ศรีจันทร์',
                                            'text' => 'สาขา ศรีจันทร์'
                                        ]
                                    ],
                                    [
                                        'type' => 'button',
                                        'style' => 'primary',
                                        'color' => '#6c757d',
                                        'action' => [
                                            'type' => 'message',
                                            'label' => 'สาขา หน้าเมือง',
                                            'text' => 'สาขา หน้าเมือง'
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
                                        'text' => 'จังหวัดมหาสารคาม 2 สาขา',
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
                                            'label' => 'สาขา หน้าป้ายมอราชภัฎ',
                                            'text' => 'สาขา หน้าป้ายมอราชภัฎ'
                                        ]
                                    ],
                                    [
                                        'type' => 'button',
                                        'style' => 'primary',
                                        'color' => '#6c757d',
                                        'action' => [
                                            'type' => 'message',
                                            'label' => 'สาขา มมส',
                                            'text' => 'สาขา มมส'
                                        ]
                                    ],
                                ]
                            ]
                        ],


                    ]
                ]
            ];
        } elseif ($userMessage == "สาขา หน้าเทคโน") {
            // $path = 'https://2e85-1-46-8-199.ngrok-free.app/src/line_botv1';
            // $path = 'https://apibot.strawberryit.online/src/line_botv1';
            global $path;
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
                    ]
                ]
            ];
        } elseif ($userMessage == "สาขา บ้านเกาะ") {
            // $path = 'https://2e85-1-46-8-199.ngrok-free.app/src/line_botv1';
            // $path = 'https://apibot.strawberryit.online/src/line_botv1';
            global $path;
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
                                'url' => $path . '/asset/img/nbk.jpg',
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
                                        'text' => 'สาขาไนท์บ้านเกาะ',
                                        'weight' => 'bold',
                                        'size' => 'lg'
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => 'ตลาดไนท์บ้านเกาะ (NBK.) ซอยสุรนารายณ์13 ถนนสุรนารายณ์ ในเมือง เมือง นครราชสีมา 30000',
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
                                            'uri' => 'https://maps.app.goo.gl/DN7LE5JdFuggR2by6'
                                        ]
                                    ]
                                ]
                            ]
                        ],
                    ]
                ]
            ];
        } elseif ($userMessage == "สาขา โอเอ็มในหัวทะเล") {
            // $path = 'https://2e85-1-46-8-199.ngrok-free.app/src/line_botv1';
            // $path = 'https://apibot.strawberryit.online/src/line_botv1';
            global $path;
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
                                'url' => $path . '/asset/img/om.png',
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
                                        'text' => 'สาขาโอเอ็มในหัวทะเล',
                                        'weight' => 'bold',
                                        'size' => 'lg'
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => 'U4 777/70 ตำบล หัวทะเล อำเภอเมืองนครราชสีมา นครราชสีมา 30000',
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
                                            'uri' => 'https://maps.app.goo.gl/1CfzYsJDQTCFwmsS7'
                                        ]
                                    ]
                                ]
                            ]
                        ],
                    ]
                ]
            ];
        } elseif ($userMessage == "สาขา เซ็นทรัลโคราช") {
            global $path;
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
                                'url' => $path . '/asset/img/cpn.jpg',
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
                                        'text' => 'สาขาเซ็นทรัลโคราช',
                                        'weight' => 'bold',
                                        'size' => 'lg'
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => '888 ถ.มิตรภาพ ในเมือง อำเภอเมืองนครราชสีมา นครราชสีมา 30000',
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
                                            'uri' => 'https://maps.app.goo.gl/C5cYVo3tETZ8dBv99'
                                        ]
                                    ]
                                ]
                            ]
                        ],
                    ]
                ]
            ];
        } elseif ($userMessage == "สาขา เดอะมอลล์โคราช") {
            global $path;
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
                                'url' => $path . '/asset/img/themall.jpg',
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
                                        'text' => 'สาขาเดอะมอลล์โคราช',
                                        'weight' => 'bold',
                                        'size' => 'lg'
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => '1242/2 ถ. มิตรภาพ ตำบลในเมือง อำเภอเมืองนครราชสีมา ในเมือง อำเภอเมืองนครราชสีมา นครราชสีมา 30000',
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
                                            'uri' => 'https://maps.app.goo.gl/gS4GrvRTpGuBhWBFA'
                                        ]
                                    ]
                                ]
                            ]
                        ],
                    ]
                ]
            ];
        } elseif ($userMessage == "สาขา ศรีจันทร์") {
            global $path;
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
                                'url' => $path . '/asset/img/sijan.jpg',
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
                                        'text' => 'สาขาศรีจันทร์',
                                        'weight' => 'bold',
                                        'size' => 'lg'
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => '687 ถ. ศรีจันทร์ ในเมือง อำเภอเมืองขอนแก่น ขอนแก่น 40000',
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
                                            'uri' => 'https://maps.app.goo.gl/dhmxBSJ1qArC5wEp7'
                                        ]
                                    ]
                                ]
                            ]
                        ],
                    ]
                ]
            ];
        } elseif ($userMessage == "สาขา หน้าเมือง") {
            global $path;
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
                                'url' => $path . '/asset/img/nm.jpg',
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
                                        'text' => 'สาขาหน้าเมือง',
                                        'weight' => 'bold',
                                        'size' => 'lg'
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => '457/4 ถ. หน้าเมือง ตำบลในเมือง อำเภอเมืองขอนแก่น ขอนแก่น 40000',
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
                                            'uri' => 'https://maps.app.goo.gl/twxNLkVrNzc5S9P6A'
                                        ]
                                    ]
                                ]
                            ]
                        ],
                    ]
                ]
            ];
        } elseif ($userMessage == "สาขา หน้าป้ายมอราชภัฎ") {
            global $path;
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
                                'url' => $path . '/asset/img/np.jpg',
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
                                        'text' => 'สาขาหน้าป้ายมอราชภัฎ',
                                        'weight' => 'bold',
                                        'size' => 'lg'
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => '495 ถ. ศรีสวัสดิ์ดำเนิน ตำบล ตลาด อำเภอเมืองมหาสารคาม มหาสารคาม 44000',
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
                                            'uri' => 'https://maps.app.goo.gl/E6bnJqpzr9TiBr5J7'
                                        ]
                                    ]
                                ]
                            ]
                        ],
                    ]
                ]
            ];
        } elseif ($userMessage == "สาขา มมส") {
            global $path;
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
                                'url' => $path . '/asset/img/mms.jpg',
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
                                        'text' => 'สาขามมส',
                                        'weight' => 'bold',
                                        'size' => 'lg'
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => 'ตำบลท่าขอนยาง อำเภอกันทรวิชัย มหาสารคาม 44150',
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
                                            'uri' => 'https://maps.app.goo.gl/uTEw8HXNcRfewWS5A'
                                        ]
                                    ]
                                ]
                            ]
                        ],
                    ]
                ]
            ];
        } elseif ($userMessage == "เปลี่ยนสัญญา/วันชำระ" || $userMessage == "เปลี่ยนวันชำระ" || $userMessage == "เปลี่ยนชื่อคนทำสัญญา" || $userMessage == "เปลี่ยนวัน") {
            $messages[] = [
                'type' => 'text',
                'text' => "หากลูกค้ามีความประสงค์จะเปลี่ยนแปลงวันชำระ
จะมีค่าธรรมเนียมในการเปลี่ยนสัญญา 500 บาท 
ทั้งนี้ ลูกค้าสามารถเปลี่ยนได้เฉพาะทุกวันที่ 1 , 10 และ 20 ของเดือน เท่านั้นนะคะ

*ในกรณีเปลี่ยนสัญญาลูกค้าต้องชำระค่างวดให้เป็นปัจจุบันพร้อมค่าเปลี่ยนสัญญาค่ะ*"
            ];
        } elseif ($userMessage == "เครื่องหาย" || $userMessage == "โดนขโมย" || $userMessage == "ทำเครื่องหาย") {
            $messages[] = [
                'type' => 'text',
                'text' => "ในกรณีลูกค้าทำเครื่องสูญหายหรือถูกขโมย สามารถเช็คพิกัดและล็อคเครื่อง ได้ หากลูกค้ามีใบแจ้งความนะคะ"
            ];
        } elseif ($userMessage == "รีไฟแนนซ์") {
            $messages[] = [
                'type' => 'text',
                'text' => "ขออภัยค่ะลูกค้า ทางบริษัทยังไม่มีนโยบายรับรีไฟแนนซ์หรือให้สินเชื่อเงินสดค่ะ"
            ];
        } else {
            $messages[] = text("ไม่เข้าใจคำสั่ง");
        }

        reply($replyToken, $messages, $accessToken);
    }
}

http_response_code(200);

// ===== DB FUNCTIONS =====

function filterUser($userId)
{
    global $connection;
    $stmt = $connection->prepare("SELECT ps_id FROM tbl_member WHERE ps_lineid = :id LIMIT 1");
    $stmt->execute(['id' => $userId]);
    return $stmt->fetchColumn();
}

function filterCtNo($ps_id)
{
    global $connection;
    $stmt = $connection->prepare("SELECT ct_no FROM tbl_contract WHERE ps_id = :ps LIMIT 1");
    $stmt->execute(['ps' => $ps_id]);
    return $stmt->fetchColumn();
}

function filterPsName($ps_id)
{
    global $connection;
    $stmt = $connection->prepare("SELECT ps_name FROM tbl_contract WHERE ps_id = :ps LIMIT 1");
    $stmt->execute(['ps' => $ps_id]);
    return $stmt->fetchColumn();
}

function filterDue($ct_no)
{
    global $connection;
    $stmt = $connection->prepare("SELECT dueamnt FROM tbl_contractduetable WHERE ct_no = :ct LIMIT 1");
    $stmt->execute(['ct' => $ct_no]);
    return $stmt->fetchColumn();
}

function filterSumDue($ct_no)
{
    global $connection;
    $stmt = $connection->prepare("SELECT SUM(dueamnt) FROM tbl_contractduetable WHERE ct_no = :ct AND duepaydate IS NULL");
    $stmt->execute(['ct' => $ct_no]);
    return $stmt->fetchColumn();
}

function filterUnpaid($ct_no)
{
    global $connection;
    $stmt = $connection->prepare("SELECT COUNT(*) FROM tbl_contractduetable WHERE ct_no = :ct AND duepaydate IS NULL");
    $stmt->execute(['ct' => $ct_no]);
    return $stmt->fetchColumn();
}

function filterTblPay($ct_no)
{
    global $connection;

    $sql = "SELECT * 
            FROM tbl_contractduetable 
            WHERE ct_no LIKE :ct_no 
            ORDER BY dueno ASC";

    $stmt = $connection->prepare($sql);
    $stmt->execute(['ct_no' => $ct_no]);

    $tblpay = "";
    $today = date('Y-m-d');

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

        if ($row['duetype'] == '2') {

            // ชำระแล้ว
            if (!empty($row['duepaydate'])) {
                $tblpay .= "✅ ค่างวดที่ {$row['dueno']} 🗓️ วันที่ชำระ {$row['duepaydate']} 💰 ยอดชำระ {$row['duepayamnt']}\n";

                // ยังไม่ถึงกำหนด
            } elseif ($row['duedate'] > $today) {
                $tblpay .= "🕒 ค่างวดที่ {$row['dueno']} 🗓️ วันครบกำหนด {$row['duedate']} 💰 ยอด {$row['dueamnt']}\n";

                // เลยกำหนด
            } else {
                $tblpay .= "❌ ค่างวดที่ {$row['dueno']} 🗓️ วันครบกำหนด {$row['duedate']} 💰 ยอดค้าง {$row['dueamnt']} มีค่าปรับ\n";
            }
        }
    }

    return $tblpay;
}

function filterLateday($ct_no)
{
    global $connection;

    $sql = "
        SELECT 
            ('" . date("Y-m-d") . "'::DATE - COALESCE(d.lastnpydate, '" . date("Y-m-d") . "')::DATE) AS lateday
        FROM tbl_contract a

        LEFT JOIN (
            SELECT 
                ct_no,
                SUM(COALESCE(dueamnt,0)) - SUM(COALESCE(duepayamnt,0)) AS netamnt,
                MIN(duedate) AS stlatedate
            FROM tbl_contractduetable
            GROUP BY ct_no
        ) c ON a.ct_no = c.ct_no

        LEFT JOIN (
            SELECT 
                ct_no,
                COUNT(ct_no) AS npycnt,
                SUM(duenetamnt) AS npydueamnt,
                MIN(duedate) AS lastnpydate
            FROM tbl_contractduetable
            WHERE duepaydate IS NULL
            GROUP BY ct_no
        ) d ON a.ct_no = d.ct_no

        WHERE a.ct_no = :ct_no
          AND a.ps_id IS NOT NULL
        LIMIT 1
    ";

    $stmt = $connection->prepare($sql);
    $stmt->execute(['ct_no' => $ct_no]);

    return $stmt->fetchColumn();
}


function filterLatefee($ct_no)
{
    global $connection;

    $sql = "
        SELECT a.latefee
        FROM tbl_contract a
        WHERE a.ct_no = :ct_no
          AND a.ps_id IS NOT NULL
        LIMIT 1
    ";

    $stmt = $connection->prepare($sql);
    $stmt->execute(['ct_no' => $ct_no]);

    return $stmt->fetchColumn() ?? 0;
}

function filterNextAmnt($ct_no)
{
    global $connection;

    $stmt = $connection->prepare("
        SELECT dueamnt, duepaydate
        FROM tbl_contractduetable
        WHERE ct_no = :ct
        ORDER BY dueno ASC
    ");

    $stmt->execute(['ct' => $ct_no]);

    $skipFirst = true;
    $installments = [];

    // เก็บข้อมูลงวด (ข้ามงวดแรก)
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($skipFirst) {
            $skipFirst = false;
            continue;
        }
        $installments[] = $row;
    }

    // หา "งวดถัดไป"
    for ($i = 0; $i < count($installments); $i++) {
        $row = $installments[$i];

        if (is_null($row['duepaydate'])) {
            if (isset($installments[$i + 1])) {
                return $installments[$i + 1]['dueamnt'];
            } else {
                return "🎉 ชำระครบทุกงวดแล้ว";
            }
        }
    }

    // ถ้ายังไม่เคยจ่ายเลย
    if (!empty($installments)) {
        return $installments[0]['dueamnt'];
    }

    return null;
}

function getCurrentDate($format = 'd/m/Y')
{
    date_default_timezone_set('Asia/Bangkok');
    return date($format);
}

function filterPdname($ct_no)
{
    global $connection;

    $sql = "
        SELECT CONCAT(pd_name, ' ', pd_modelname, ' ', pd_colorname) AS pdname
        FROM tbl_contract
        WHERE ct_no = :ct
        LIMIT 1
    ";

    $stmt = $connection->prepare($sql);
    $stmt->execute(['ct' => $ct_no]);

    return $stmt->fetchColumn();
}

function filterDownAmnt($ct_no)
{
    global $connection;

    $stmt = $connection->prepare("
        SELECT pd_downamnt 
        FROM tbl_contract 
        WHERE ct_no = :ct
        LIMIT 1
    ");

    $stmt->execute(['ct' => $ct_no]);

    return $stmt->fetchColumn();
}


function filterSumDuetabl($ct_no)
{
    global $connection;

    $sql = "
        SELECT 
            SUM(t.dueamnt - COALESCE(p.sum_paid, 0)) AS total_due
        FROM tbl_contractduetable t

        LEFT JOIN (
            SELECT 
                ct_no, 
                dueno, 
                pay_code,
                SUM(pay_total) AS sum_paid
            FROM hps_paybilldata
            WHERE pay_code IN ('1','2') 
              AND status = 'N'
            GROUP BY ct_no, dueno, pay_code
        ) p 
        ON t.ct_no = p.ct_no 
        AND t.dueno = p.dueno 
        AND t.duetype = p.pay_code

        WHERE t.ct_no = :ct_no
    ";

    $stmt = $connection->prepare($sql);
    $stmt->execute(['ct_no' => $ct_no]);

    return $stmt->fetchColumn() ?? 0;
}
