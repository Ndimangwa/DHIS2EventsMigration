<?php 
require_once("dhis2/DHISEngine.php");
require_once("dhis2/Program.php");
require_once("dhis2/ProgramStage.php");
require_once("dhis2/ProgramStageSection.php");
require_once("dhis2/DataElement.php");
require_once("dhis2/OrganisationUnit.php");
if (sizeof($argv) < 2) die("\nArgument was not supplied");
$name = $argv[1];
$username = "ndimangwa";
$password = "Recycle#7Bin";
$method = "POST";
$dataArray1 = array();
$dataArray1['name'] = $name;
$dataArray1['aggregationType'] = "SUM";
$dataArray1['domainType'] = "TRACKER";
$dataArray1['valueType'] = "NUMBER1";
$dataArray1['shortName'] = $name;
$jsonData1 = json_encode($dataArray1);
$url = "http://127.0.0.1:8080/dhis/";
$dhis2 = new DataElement($url, $username, $password);
try {
    $value = $dhis2->getPropertyValue("AMXirCh1l9O", "valueType1");
    echo "\n [ property ] is ".$value;
} catch (Exception $e)  {
    die($e->getMessage());
}
?>