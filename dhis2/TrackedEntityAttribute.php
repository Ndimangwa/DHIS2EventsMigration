<?php 
require_once("DHISEngine.php");
class TrackedEntityAttribute extends DHISEngine    {
    public function __construct($url, $username, $password) {
        $url = $url."/api/trackedEntityAttributes";
        parent::__construct($url, $username, $password);
    }
}
?>