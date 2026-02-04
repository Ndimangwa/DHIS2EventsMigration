<?php 
require_once("api.php");
$url = "http://127.0.0.1:8080/dhis/api/metadata";
$username = "ndimangwa";
$password = "Recycle#7Bin";
$method = "GET";
$result = Curl::execute($url, $username, $password, $method, false);
echo $result;
?>