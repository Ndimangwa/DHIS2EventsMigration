<?php 
require_once("DHISEngine.php");
class DataElement extends DHISEngine    {
    public function __construct($url, $username, $password) {
        $url = $url."/api/dataElements";
        parent::__construct($url, $username, $password);
    }
}
?>