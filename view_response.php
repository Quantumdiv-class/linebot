<?php
if (!isset($_GET['file'])) {
    echo "ไม่พบไฟล์ response ที่ต้องการแสดง";
    exit;
}

$filename = basename($_GET['file']); // ป้องกัน path traversal
$filepath = __DIR__ . '/responses/' . $filename;

if (!file_exists($filepath)) {
    echo "ไฟล์ไม่พบหรือถูกลบไปแล้ว";
    exit;
}

// แสดงเนื้อหา response
$content = file_get_contents($filepath);
echo "<h2>ผลลัพธ์จาก Thunder API</h2>";
echo "<pre>" . htmlspecialchars($content) . "</pre>";
?>
