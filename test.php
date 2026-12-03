<?php
/////////// ไว้ทำระบบกรองลูกค้าค้างชำระได้ //////////////////////////////////////////////////////////////////
require('database/postgrescn.php');
$str = "";
$xstr = "";
$limit = "";
ini_set("memory_limit", "1000M");
$_REQUEST["ct_no"] = $ct_no;

$sql = "select *,COALESCE(lastnpydate, '" . date("Y-m-d") . "') as lastpaydue,('" . date("Y-m-d") . "'::DATE-COALESCE(lastnpydate, '" . date("Y-m-d") . "')::DATE) as lateday,COALESCE(npydueamnt, 0) as npyamnt from (select * from tbl_contract where ct_no is not null $xstr) a ";
// $sql .= "left join (select ps_id as xps_id,ps_addr || ' ต.' || ps_tumbon || ' อ.' || ps_amphure || ' จ.' || ps_province || ' ' || ps_zipcode as ps_address,ps_phone from tbl_member) b on(a.ps_id=b.xps_id) ";
$sql .= "left join (select ct_no as xct_no,SUM(COALESCE(dueamnt,0))-SUM(COALESCE(duepayamnt,0)) as netamnt,MIN(duedate) as stlatedate from tbl_contractduetable where ct_no is not null $str group by ct_no) c on(a.ct_no=c.xct_no) ";
//$sql.="left join (select ct_no as xct_no,count(ct_no) as npycnt,sum(dueamnt) as npydueamnt,MIN(duedate) as lastnpydate from tbl_contractduetable where ct_no is not null $str  and duedate<=(date_trunc('month', CURRENT_DATE) + INTERVAL '1 month' - INTERVAL '1 day') and duepaydate is null group by ct_no) d on(a.ct_no=d.xct_no) ";
$sql .= "left join (select ct_no as xct_no,count(ct_no) as npycnt,sum(duenetamnt) as npydueamnt,MIN(duedate) as lastnpydate from tbl_contractduetable where ct_no is not null $str and duenetamnt>0 group by ct_no) d on(a.ct_no=d.xct_no) ";
$sql .= "where ps_id is not null";
// agent
//and COALESCE(netamnt, 0)>0
//echo $sql;
$rs = $connection->prepare($sql);
$rs->execute();
//$mx=$rs->fetch();
$someArray = array();


while ($row = $rs->fetch(PDO::FETCH_ASSOC)) {
    $someArray[] = $row;
};
foreach ($someArray as $row) {

    // $lateday = $row['lateday'];


    // if ($row['lateday'] > 0) {
    //     echo "เลขสัญญา: " . $row['ct_no'] . " - Lateday: " . $row['lateday'] . " วัน<br>" . 'ค่าปรับ ' . $row['latefee'] . ' บาท';
    //     return $lateday = $row['lateday'];
    // }
    if ($_REQUEST["ct_no"] == $row['ct_no']) {
        // echo "เลขสัญญา: " . $row['ct_no'] . " - Lateday: " . $row['lateday'] . " วัน<br>" . 'ค่าปรับ ' . $row['latefee'] . ' บาท';
        // echo "รวมเป็น: ". $sum = $row['lateday'] * $row['latefee'] . ' บาท';

        $lateday = $row['lateday'];
    }
    // echo "เลขสัญญา: " . $row['ct_no'] . " - Lateday: " . $row['lateday'] . " วัน<br>" . 'ค่าปรับ ' . $row['latefee'] . ' บาท';
}

// Convert the Array to a JSON String and echo it
// $someJSON = json_encode($someArray);
// echo $someJSON;
// $connection = null;
