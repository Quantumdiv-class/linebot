<?php
require('database/postgrescn.php');
$sql = "SELECT * FROM public.tbl_contractduetable WHERE ct_no = :ct_no ORDER BY duedate ASC";
$rs = $connection->prepare($sql);
$rs->bindParam(':ct_no', $ct_no);
$rs->execute();

$installments = [];
while ($row = $rs->fetch(PDO::FETCH_ASSOC)) {
    $installments[] = $row;
}

// ตัดเงินดาวน์ (งวดแรก) ออกจาก array
if (count($installments) > 0) {
    array_shift($installments); // ลบ index แรกออก
}

$nextdue = "❌ ยังไม่มีการชำระงวดใดครบ";
$t = '10.00';
$t1 = 55;

for ($i = 0; $i < count($installments); $i++) {
    $row = $installments[$i];
    if ($_REQUEST["ct_no"] == $row['ct_no']) {
        $sumdue = count($installments);
        $amnt = $GLOBALS['amount'];
        $s = $sumdue; // ไม่ต้อง -1 แล้ว เพราะเราตัดดาวน์ออกไปแล้ว
        file_put_contents("log.txt", "ยอดเงิน: $amnt", FILE_APPEND);

        if (!is_null($row['duepayamnt']) && $row['duepayamnt'] == $amnt) {
            if (isset($installments[$i + 1])) {
                $next = $installments[$i + 1];
                $nextdueno = $row['dueno'] + 1;
                $nextdue = "📌เป็นค่างวดที่ {$row['dueno']} / {$s}
ลูกค้าชำระงวดถัดไป งวดที่: $nextdueno / {$s} ในวันที่ : {$next['duedate']} จำนวน " . number_format($next['dueamnt'], 2) . " บาท";
            } else {
                $nextdue = "🎉 ชำระครบทุกงวดแล้ว";
            }
            break;
        }
    }
}

