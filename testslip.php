<?php
$accessToken = 'LzE1rhbpJjrSYn5IOSTYVBL0tK49sOKV/OfY8Q+JewoDPtPfqSTRZ7M0sYJTuHFjtyBw1UU3F50gG9VAg68b6nYeyiG1D7HzR+YnJhMBl1pGB+ZkVa1fn0G6V1pa/WPj/25umFsQumoq6aZlBXAByAdB04t89/1O/w1cDnyilFU='; // 🔁 ใส่ accessToken ที่ได้จาก LINE Developer Console

// รับ input จาก LINE
$content = file_get_contents('php://input');
$events = json_decode($content, true);

// ตรวจสอบว่าได้รับ event หรือไม่
if (!empty($events['events'])) {
    foreach ($events['events'] as $event) {
        // รับข้อความประเภท image
        if ($event['type'] === 'message' && $event['message']['type'] === 'image') {
            $replyToken = $event['replyToken'];

            // สร้าง Flex Message ใบเสร็จ
            $flexJson = '{
              "type": "flex",
              "altText": "ใบเสร็จการโอนเงิน",
              "contents": {
                "type": "bubble",
                "body": {
                  "type": "box",
                  "layout": "vertical",
                  "spacing": "md",
                  "contents": [
                    {
                      "type": "text",
                      "text": "ใบเสร็จการโอนเงิน",
                      "weight": "bold",
                      "size": "lg"
                    },
                    {
                      "type": "box",
                      "layout": "baseline",
                      "contents": [
                        {
                          "type": "text",
                          "text": "วันที่",
                          "color": "#aaaaaa",
                          "size": "sm",
                          "flex": 1
                        },
                        {
                          "type": "text",
                          "text": "22 ก.ค. 2025 เวลา 12:49",
                          "wrap": true,
                          "size": "sm",
                          "color": "#666666",
                          "flex": 3
                        }
                      ]
                    },
                    {
                      "type": "separator"
                    },
                    {
                      "type": "box",
                      "layout": "vertical",
                      "spacing": "sm",
                      "contents": [
                        {
                          "type": "box",
                          "layout": "baseline",
                          "contents": [
                            {
                              "type": "text",
                              "text": "จาก",
                              "color": "#aaaaaa",
                              "size": "sm",
                              "flex": 1
                            },
                            {
                              "type": "text",
                              "text": "นาย จักรี ร\\nSCB - xxxx-xx900-9",
                              "wrap": true,
                              "color": "#666666",
                              "size": "sm",
                              "flex": 3
                            }
                          ]
                        },
                        {
                          "type": "box",
                          "layout": "baseline",
                          "contents": [
                            {
                              "type": "text",
                              "text": "ถึง",
                              "color": "#aaaaaa",
                              "size": "sm",
                              "flex": 1
                            },
                            {
                              "type": "text",
                              "text": "น.ส. ดุษิตา เ\\nพร้อมเพย์ xxx-xxx-1497",
                              "wrap": true,
                              "color": "#666666",
                              "size": "sm",
                              "flex": 3
                            }
                          ]
                        }
                      ]
                    },
                    {
                      "type": "separator"
                    },
                    {
                      "type": "box",
                      "layout": "horizontal",
                      "margin": "md",
                      "contents": [
                        {
                          "type": "text",
                          "text": "จำนวนเงิน",
                          "size": "sm",
                          "color": "#555555",
                          "flex": 1
                        },
                        {
                          "type": "text",
                          "text": "฿100.00",
                          "size": "sm",
                          "color": "#111111",
                          "align": "end"
                        }
                      ]
                    },
                    {
                      "type": "box",
                      "layout": "horizontal",
                      "contents": [
                        {
                          "type": "text",
                          "text": "ค่าธรรมเนียม",
                          "size": "sm",
                          "color": "#555555",
                          "flex": 1
                        },
                        {
                          "type": "text",
                          "text": "฿0.00",
                          "size": "sm",
                          "color": "#111111",
                          "align": "end"
                        }
                      ]
                    },
                    {
                      "type": "separator",
                      "margin": "md"
                    },
                    {
                      "type": "box",
                      "layout": "horizontal",
                      "margin": "md",
                      "contents": [
                        {
                          "type": "text",
                          "text": "เลขอ้างอิง",
                          "size": "sm",
                          "color": "#aaaaaa",
                          "flex": 1
                        },
                        {
                          "type": "text",
                          "text": "2025072251Hp9AwGADz3ozoPw",
                          "wrap": true,
                          "size": "sm",
                          "color": "#666666",
                          "flex": 3
                        }
                      ]
                    }
                  ]
                }
              }
            }';

            replyFlex($replyToken, $flexJson);
        }
    }
}

// ฟังก์ชันส่ง Flex Message
function replyFlex01($replyToken, $messageJson)
{
    global $accessToken;

    $messageData = json_decode($messageJson, true);

    $url = 'https://api.line.me/v2/bot/message/reply';
    $headers = [
        'Content-Type: application/json',
        'Authorization: ' . 'Bearer ' . $accessToken
    ];

    $body = json_encode([
        'replyToken' => $replyToken,
        'messages' => [$messageData]
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_exec($ch);
    curl_close($ch);
}
?>
