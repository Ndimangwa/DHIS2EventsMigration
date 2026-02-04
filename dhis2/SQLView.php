<?php 
require_once("DHISEngine.php");
class SQLView extends DHISEngine    {
    public function __construct($url, $username, $password) {
        $url = $url."/api/sqlViews";
        parent::__construct($url, $username, $password);
    }
}
?>