<?php 
class DHIS2PushMultiple {
    public final static function execute($url, $username, $password, $action, $program, $prefix, $inputFolder, $organisationUnitBlock1,  $eventDateArray1, $eventDateLimits, $lookupFile, $lookupSearchColumn, $lookupReplaceColumn, $errorFile, $precision, $batch)    {
        //errorFolder
        $errorFolder = dirname($errorFile); //Path to the parameter 
        $errorFolder = $errorFolder.DIRECTORY_SEPARATOR;
        $errorFolder = str_replace("//", "/", $errorFolder); //Now ending with /
        //Now errorFile
        $errorFile = basename($errorFile);
        $cdir = scandir($inputFolder);
        $count = 0;
        foreach ($cdir as $key => $value)   {
            if (! in_array($value, array(".", "..", ".DS_STORE")))  {
                $filename = $inputFolder.DIRECTORY_SEPARATOR.$value; //registrationFile
                $filename = str_replace("//", "/", $filename);
                if (! is_dir($filename))    {
                    $count++;
                    echo "\n[Input File Number =>  $count ] : ****************  Working with file [] $filename ****************\n";
                    //Now Do the necessary work
                    $currentErrorFile = $errorFolder.$count."_".$errorFile;
                    DHIS2Push::execute($url, $username, $password, $action, $program, $prefix, $filename, $organisationUnitBlock1,  $eventDateArray1, $eventDateLimits, $lookupFile, $lookupSearchColumn, $lookupReplaceColumn, $currentErrorFile, $precision, $batch);
                    //Even if we are creating a schema, we need to do for all to make sure all dataElements are present
                    gc_collect_cycles();
                }
            }
        }
    }
}
?>