<?php 
require_once("DHISEngine.php");
class Enrollment extends DHISEngine    {
    public function __construct($url, $username, $password) {
        $url = $url."/api/enrollments";
        parent::__construct($url, $username, $password);
    }
}
?>