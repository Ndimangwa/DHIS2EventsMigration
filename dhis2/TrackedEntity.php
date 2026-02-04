<?php 
require_once("DHISEngine.php");
class TrackedEntity extends DHISEngine    {
    public function __construct($url, $username, $password) {
        $url = $url."/api/trackedEntities";
        parent::__construct($url, $username, $password);
    }
}
?>