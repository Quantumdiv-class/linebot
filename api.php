<?php
// webhook.php

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/LineClient.php';

use GuzzleHttp\Client;
https://line.thunder.in.th/api/v1/webhook/d7b1c4ee-dd18-4be1-91be-d76519a94693
// ---- Config ----
$partnerWebhookUrl  = 'https://partner-webhook.thunder.in.th/api/v1/webhook/"d7b1c4ee-dd18-4be1-91be-d76519a94693";
$channelAccessToken = 'YOUR_CHANNEL_ACCESS_TOKEN';
$channelSecret      = 'YOUR_CHANNEL_SECRET';
// ------------------

$jsonString = file_get_contents('php://input');
$signature  = $_SERVER['HTTP_X_LINE_SIGNATURE'] ?? '';

// ตรวจสอบ LINE signature
$hash = hash_hmac('sha256', $jsonString, $channelSecret, true);
if (base64_encode($hash) !== $signature) {
    http_response_code(400);
    error_log('Invalid LINE signature');
    exit();
}

// ส่ง payload ดิบไปยัง partner
$http = new Client();
try {
    $res = $http->post($partnerWebhookUrl, [
        'headers' => ['Content-Type' => 'application/json'],
        'body'    => $jsonString,
    ]);
} catch (Exception $e) {
    error_log('Partner webhook error: ' . $e->getMessage());
    http_response_code(500);
    exit();
}

// แปลง response จาก partner เป็น array
$partnerData = json_decode((string)$res->getBody(), true);

// สร้าง instance ของ LineClient
$line = new LineClient($channelAccessToken, $channelSecret);

// ถ้ามีคำสั่ง reply ให้ส่งข้อความกลับ
if (!empty($partnerData['reply'])) {
    $line->reply($partnerData['reply']);
}

// ถ้ามีคำสั่ง push ให้ส่งข้อความหลายรายการ
if (!empty($partnerData['push']) && is_array($partnerData['push'])) {
    $line->push($partnerData['push']);
}

// ตอบ 200 OK ให้ LINE ไม่ต้อง retry
http_response_code(200);