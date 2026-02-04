<?php 
require_once("DHISEngine.php");
class ProgramStage extends DHISEngine    {
    public function __construct($url, $username, $password) {
        $url = $url."/api/programStages";
        parent::__construct($url, $username, $password);
    }
}
?>