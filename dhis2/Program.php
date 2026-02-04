<?php 
require_once("DHISEngine.php");
class Program extends DHISEngine    {
    public function __construct($url, $username, $password) {
        $url = $url."/api/programs";
        parent::__construct($url, $username, $password);
    }
}
?>