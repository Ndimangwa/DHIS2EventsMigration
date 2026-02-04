<?php 
require_once("DHISEngine.php");
class ProgramStageSection extends DHISEngine    {
    public function __construct($url, $username, $password) {
        $url = $url."/api/programStageSections";
        parent::__construct($url, $username, $password);
    }
}
?>