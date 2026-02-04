<?php 
require_once("DHISEngine.php");
class OrganisationUnit extends DHISEngine    {
    public function __construct($url, $username, $password) {
        $url = $url."/api/organisationUnits";
        parent::__construct($url, $username, $password);
    }
}
?>