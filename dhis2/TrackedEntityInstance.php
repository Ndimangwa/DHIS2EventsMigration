<?php 
require_once("DHISEngine.php");
class TrackedEntityInstance extends DHISEngine    {
    public function __construct($url, $username, $password) {
        $url = $url."/api/trackedEntityInstances";
        parent::__construct($url, $username, $password);
    }
}
?>