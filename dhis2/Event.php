<?php 
require_once("DHISEngine.php");
class Event extends DHISEngine    {
    public function __construct($url, $username, $password) {
        $url = $url."/api/events";
        parent::__construct($url, $username, $password);
    }
}
?>