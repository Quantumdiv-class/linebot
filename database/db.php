<?php 
$severname = "db";
$username = "root";
$password = "MYSQL_ROOT_PASSWORD";
$database = "line_bot";

$conn = new mysqli($severname , $username ,$password , $database);

if ($conn -> connect_error){
    die("Connection failed: " . $conn->connect_error);
}
?>