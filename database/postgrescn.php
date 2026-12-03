<?php 
date_default_timezone_set("Asia/Bangkok");

$host = '141.98.17.215';
$db = 'strawberry';
$username = 'strawberry';
$password = '#Pwd123456!';
$port = '5432';

$dsn = "pgsql:host=$host;port=$port;dbname=$db;user=$username;password=$password";
try{
    $connection = new PDO($dsn);
    $connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $connection->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

}
catch (PDOException $e){
    echo $e->getMessage();
}

?>