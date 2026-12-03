<?php
require('database/postgrescn.php');
// $_REQUEST["ct_no"] = $ct_no;
ini_set("memory_limit", "500M");
// $ct_no = '0016700978';
$_REQUEST["ct_no"] = $ct_no; 
$sql = "SELECT 
    t.*, 
    COALESCE(p.sum_paid, 0) AS paid,
    t.dueamnt - COALESCE(p.sum_paid, 0) AS netdueamnt
FROM tbl_contractduetable t
LEFT JOIN (
    SELECT ct_no, pay_code, dueno, SUM(pay_total) AS sum_paid
    FROM hps_paybilldata
    WHERE pay_code IN ('1','2') AND status = 'N'
    GROUP BY ct_no, pay_code, dueno
) p ON t.ct_no = p.ct_no AND t.dueno = p.dueno AND t.duetype = p.pay_code 
ORDER BY t.ct_no, t.dueno";

$rs = $connection->prepare($sql);
$rs->execute();

$someArray = [];
$totalNetDue = 0;

while ($row = $rs->fetch(PDO::FETCH_ASSOC)) {
    if ($_REQUEST["ct_no"] == $row['ct_no']) {
        $duetabl = $row['netdueamnt'];
         echo $duetabl;
    }
    

}

// แสดงผลทั้งหมดเป็น JSON
// echo json_encode([
//     'total_netdue' => $totalNetDue,
//     'details' => $someArray
// ]);

// foreach ($someArray as $row) {

//     // $lateday = $row['lateday'];


//     // if ($row['lateday'] > 0) {
//     //     echo "เลขสัญญา: " . $row['ct_no'] . " - Lateday: " . $row['lateday'] . " วัน<br>" . 'ค่าปรับ ' . $row['latefee'] . ' บาท';
//     //     return $lateday = $row['lateday'];
//     // }
//     if ($_REQUEST["ct_no"] == $row['ct_no']) {
//         // echo "เลขสัญญา: " . $row['ct_no'] . " - Lateday: " . $row['lateday'] . " วัน<br>" . 'ค่าปรับ ' . $row['latefee'] . ' บาท';
//         // echo "รวมเป็น: ". $sum = $row['lateday'] * $row['latefee'] . ' บาท';

//         $duetabl = $row['netdueamnt'];
//     }

//     echo $totalNetDue;
//     // echo "เลขสัญญา: " . $row['ct_no'] . " - Lateday: " . $row['lateday'] . " วัน<br>" . 'ค่าปรับ ' . $row['latefee'] . ' บาท';
// }
