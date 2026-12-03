<?php
require('database/postgrescn.php');
// $_REQUEST["ct_no"] = $ct_no;
ini_set("memory_limit", "500M");
// $ct_no = '0016700230';
$_REQUEST["ct_no"] = $ct_no;
$sql = "SELECT 
    t.ct_no, 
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

$someArray = array();
$sumduetabl = 0;

while ($row = $rs->fetch(PDO::FETCH_ASSOC)) {
    if ($_REQUEST["ct_no"] == $row['ct_no']) {
        if($row['bill_no'] == null)
        $duedate = $row['duedate'];
         echo $duedate . "\n";
    }
    
}
// return $sumduetabl;
// echo $sumduetabl . "\n";

