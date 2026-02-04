<?php 
require_once("tools/Stack.php");
require_once("tools/KeyValue.php");
require_once("colors/Colors.php");
require_once("dhis2/DHISEngine.php");
require_once("dhis2/Program.php");
require_once("dhis2/ProgramStage.php");
require_once("dhis2/ProgramStageSection.php");
require_once("dhis2/DataElement.php");
require_once("dhis2/TrackedEntityAttribute.php");
require_once("dhis2/OrganisationUnit.php");
require_once("dhis2/Event.php");
require_once("dhis2/Enrollment.php");
require_once("dhis2/TrackedEntityInstance.php");
require_once("dhis2/TrackedEntity.php");
require_once("CSVFile.php");
require_once("dhis2/OrganisationUnitsProcessor.php");
require_once("dates/EventDate.php");
require_once("display/Display.php");
require_once("algorithm/DHIS2PushAlgorithm.php");
require_once("algorithm/DHIS2PushMultipleAlgorithm.php");
//Begin Code
if ((sizeof($argv) == 2) && ($argv[1] == "-h" || $argv[1] == "--help")) {
    echo "\n**************************************************************************************************************************";
    echo "\n************************************************DHIS2PushApp**************************************************************";
    echo "\n** This Program will push data from CSV File whose first row contains headings to DHIS2. During Execution you have to - **";
    echo "\n** -supply two things, which are 1: Parameters File and 2: Action [Either CREATE_SCHEMA or PUSH_DATA]                   **";
    echo "\n**                                                                                                                      **";
    echo "\n** Syntanx is: php -d memory_limit 14000M DHIS2PushApp.php --parameters-file <file> --action <[CREATE_SCHEMA|PUSH_DATA]>**";
    echo "\n**                                                                                                                      **";
    echo "\n** --parameters-file: The file contains, parameters to be submitted to the algorithm                                    **";
    echo "\n** --action: What the algorithm is supposed to do. Either CREATE_SCHEMA or PUSH_DATA                                    **";
    echo "\n**                                                                                                                      **";
    die("\n**************************************************************************************************************************\n");
}
if (sizeof($argv) < 5) die("\nWrong Syntanx!!!! Kindly use \"php DHIS2PushApp.php --help\"\n");
//Dealing with variables 
$username = null;
$password = null;
$host = null;
$action = null;
$prefix = "";
$program = null;
$inputFolder = null;
$eventDateArray1 = null;
$eventDateLimits = null;
//Dates Limits
$lookupFile = null;
$lookupSearchColumn = null;
$lookupReplaceColumn = null;
$precision = 100;
$batch = 100;
$errorFile = null;
$organisationUnitBlock1 = null;//Now Extracting variables
//====================
$parametersFile = null;
$workingFolder = null;
for ($i = 1; $i < sizeof($argv) - 1; $i = $i + 2)  {
    $control = $argv[$i];
    $data = $argv[$i+1];
    if (is_null($parametersFile) && ($control == "--parameters-file"))  {
        $parametersFile = $data;
    } else if (is_null($action) && ($control == "--action"))    {
        $action = $data;
    }
}
//Checking parametersFile
if (is_null($parametersFile)) die("\nParameters file was not supplied");
if (! file_exists($parametersFile)) die("\nParameters file does not exists");
$contentOfFile = file_get_contents($parametersFile);
$parametersArray1 = null;
try {
    $parametersArray1 = json_decode($contentOfFile, true); //Loading in Array
} catch (Exception $e)  {
    die($e->getMessage());
}
if (is_null($parametersArray1)) die("\nParameters Array could not be initialized");
//Extracting 
if (isset($parametersArray1['working-folder'])) $workingFolder = $parametersArray1['working-folder'];
if (is_null($workingFolder)) $workingFolder = dirname($parametersFile); //Path to the parameter 
$workingFolder = $workingFolder.DIRECTORY_SEPARATOR;
$workingFolder = str_replace("//", "/", $workingFolder); //It will now ends with /
//Continue getting data
if (isset($parametersArray1['support-files']) && isset($parametersArray1['support-files']['lookup-data']))  {
    $sublock1 = $parametersArray1['support-files']['lookup-data'];
    if (isset($sublock1['lookup-file'])) $lookupFile = $sublock1['lookup-file'];
    if (isset($sublock1['lookup-search-column'])) $lookupSearchColumn = $sublock1['lookup-search-column'];
    if (isset($sublock1['lookup-replace-column'])) $lookupReplaceColumn = $sublock1['lookup-replace-column'];
}
if (isset($parametersArray1['username'])) $username = $parametersArray1['username'];
if (isset($parametersArray1['password'])) $password = $parametersArray1['password'];
if (isset($parametersArray1['host'])) $host = $parametersArray1['host'];
if (isset($parametersArray1['prefix'])) $prefix = $parametersArray1['prefix'];
if (isset($parametersArray1['program'])) $program = $parametersArray1['program'];
if (isset($parametersArray1['error-file'])) $errorFile = $workingFolder.$parametersArray1['error-file'];
if (isset($parametersArray1['input-folder'])) $inputFolder = $workingFolder.$parametersArray1['input-folder'];
if (isset($parametersArray1['precision']) && is_numeric($parametersArray1['precision'])) $precision = intval($parametersArray1['precision']);
if (isset($parametersArray1['batch']) && is_numeric($parametersArray1['batch'])) $batch = intval($parametersArray1['batch']);
if (isset($parametersArray1['event-date'])) $eventDateArray1 = $parametersArray1['event-date'];
if (isset($parametersArray1['org-unit-structure'])) $organisationUnitBlock1 = $parametersArray1['org-unit-structure'];
if (isset($parametersArray1['event-date-limits']))  $eventDateLimits = $parametersArray1['event-date-limits'];

//Checking variables 
if (is_null($username)) die("\nUsername was not initialized");
if (is_null($password)) die("\nPassword was not initialized");
if (is_null($host)) die("\nHostname was not initialized");
if (is_null($action)) die("\nAction was not initialized");
if (is_null($program)) die("\nProgram was not initialized");
if (is_null($inputFolder)) die("\nInput Folder was not initialized");
if (is_null($organisationUnitBlock1)) die("\nOrganisation Unit Structure is not initialized");
if (is_null($eventDateArray1)) die("\nEvent Date Structure is not initialized");
if (! is_null($lookupFile) && is_null($lookupSearchColumn)) die("\nLookup Search Column was not initialized");
if (! is_null($lookupFile) && is_null($lookupReplaceColumn)) die("\nLookup Replace Column was not initialized");
if (is_null($errorFile)) die("\nError file was not specified");
//Validating the action
if (! ($action == "CREATE_SCHEMA" || $action == "PUSH_DATA")) die("\nAction allowed values [CREATE_SCHEAM , PUSH_DATA]");
//Now run the Algorithm 
try {
  //DHIS2Push::execute($host, $username, $password, $action, $program, $prefix, $inputFile, $orgUnit, $orgUnitSearchCriteriaArray1, $eventDate, $lookupFile, $lookupSearchColumn, $lookupReplaceColumn, $errorFile, $precision, $batch);   
    DHIS2PushMultiple::execute($host, $username, $password, $action, $program, $prefix, $inputFolder, $organisationUnitBlock1,  $eventDateArray1, $eventDateLimits, $lookupFile, $lookupSearchColumn, $lookupReplaceColumn, $errorFile, $precision, $batch);
} catch (Exception $e)  {
    die($e->getMessage());
}
echo "\n workingFolder = $workingFolder \n";
echo "\nDone Successful";
?>