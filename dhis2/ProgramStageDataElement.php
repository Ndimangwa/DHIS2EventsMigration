<?php 
require_once("DHISEngine.php");
class ProgramStageDataElement extends DHISEngine    {
    public function __construct($url, $username, $password) {
        parent::__construct($url, $username, $password);
        //This is a special case , since it does not have a support for API
        //We will have to run this on top of sqlViews
    }
}
?>