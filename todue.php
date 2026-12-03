<?php
require('database/postgrescn.php');
$sql = "SELECT * FROM tbl_contractduetable";
$rs = $connection->prepare($sql);
$rs->execute();
//$mx=$rs->fetch();
// $someArray = array();
$installments = [];


while ($row = $rs->fetch(PDO::FETCH_ASSOC)) {
    if ($_REQUEST["ct_no"] == $row['ct_no']) {
        $s = $sumdue - 1;
        // if (!is_null($t) && $t == $_REQUEST["amount"]) {
        if (!is_null($row['duepayamnt'])) {
            $dueno = $row['dueno'];
            return $dueno;
        }
    }
};
