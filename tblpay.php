<?php
require('database/postgrescn.php');
ini_set("memory_limit", "1000M");

$sql = "SELECT * FROM tbl_contractduetable WHERE ct_no LIKE :ct_no ORDER BY dueno ASC";
$stmt = $connection->prepare($sql);
$stmt->execute(['ct_no' => $ct_no]);

$tblpay = ""; // เก็บ string ตั้งแต่แรก
$today = date('Y-m-d');

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if ($row['duetype'] == '2') {

        // ถ้าชำระแล้ว
        if (!empty($row['duepaydate'])) {
            $tblpay .= "✅ ค่างวดที่ {$row['dueno']} 🗓️ วันที่ชำระ {$row['duepaydate']} 💰 ยอดชำระ {$row['duepayamnt']}\n";

        // ยังไม่ถึงวันชำระ
        } elseif ($row['duedate'] > $today) {
            $tblpay .= "🕒 ค่างวดที่ {$row['dueno']} 🗓️ วันครบกำหนด {$row['duedate']} 💰 ยอด {$row['dueamnt']}\n";

        // เลยวันชำระแต่ยังไม่ได้ชำระ
        } else {
            $tblpay .= "❌ ค่างวดที่ {$row['dueno']} 🗓️ วันครบกำหนด {$row['duedate']} 💰 ยอดค้าง {$row['dueamnt']} มีค่าปรับ\n";
        }
    }
}

// คืนค่าทั้งหมดเป็น string
return $tblpay;
?>
