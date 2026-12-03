<?php
$input = file_get_contents("php://input");

// ถ้า OHO Chat ส่งเป็น multipart/form-data
if (!empty($_FILES['file'])) {
    $fileTmpPath = $_FILES['file']['tmp_name'];
    $fileName    = $_FILES['file']['name'];
    $userId      = $_POST['userId'] ?? '';
    $ps_name     = $_POST['ps_name'] ?? '';
    $ct_no       = $_POST['ct_no'] ?? '';

    // เก็บไฟล์
    $dest = "images/" . $fileName;
    move_uploaded_file($fileTmpPath, $dest);

    // ตัวอย่างส่งไป n8n ต่อ
    $n8n_url = "https://508f94a2613c.ngrok-free.app/webhook-test/auto-slip";
    $boundary = uniqid();
    $delimiter = '-------------' . $boundary;

    $postData = buildMultipartData(file_get_contents($dest), $fileName, $userId, $ps_name, $ct_no, $boundary);

    $ch = curl_init($n8n_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: multipart/form-data; boundary=" . $delimiter,
        "Content-Length: " . strlen($postData)
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    echo "ส่งรูปไป n8n เรียบร้อย: " . $response;
}

function buildMultipartData($imageData, $fileName, $userId, $ps_name, $ct_no, $boundary) {
    $eol = "\r\n";
    $delimiter = '-------------' . $boundary;

    $data  = "--" . $delimiter . $eol;
    $data .= 'Content-Disposition: form-data; name="file"; filename="' . $fileName . '"' . $eol;
    $data .= 'Content-Type: image/jpeg' . $eol . $eol;
    $data .= $imageData . $eol;

    $data .= "--" . $delimiter . $eol;
    $data .= 'Content-Disposition: form-data; name="userId"' . $eol . $eol;
    $data .= $userId . $eol;

    $data .= "--" . $delimiter . $eol;
    $data .= 'Content-Disposition: form-data; name="ps_name"' . $eol . $eol;
    $data .= $ps_name . $eol;

    $data .= "--" . $delimiter . $eol;
    $data .= 'Content-Disposition: form-data; name="ct_no"' . $eol . $eol;
    $data .= $ct_no . $eol;

    $data .= "--" . $delimiter . "--" . $eol;

    return $data;
}
