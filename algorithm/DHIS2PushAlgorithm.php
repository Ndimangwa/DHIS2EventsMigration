 <?php 
class DHIS2Push     {
    public static $NUM = 3;
    public static $DATETIME = 6;
    public static $DATE = 7;
    public static $TEXT = 11;
    public static $LONGTEXT = 14;
    public final static function getResourceNameFromFilename($filename, $prefix) {
        $filename = $prefix." ".$filename;
        //ie health.screening.csv must be health_screening_csv
       // return strtolower(str_replace(",", "_", str_replace(" ", "_", str_replace(".", "_", $filename))));
       return trim(strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', $filename)));
    }
    public final static function getProperDateTimeFormat($time) {
        //Input format is yyyy-mm-dd hh:mm:ss
        //Output format is yyyy-mm-ddThh:mm:ss.000 
        $time = str_replace(" ", "T", trim($time));
        return $time.".000";
    }
    public final static function convertDateTimeToDateOnly($time)  {
       //Input format is yyyy-mm-dd hh:mm:ss
        //Output format is yyyy-mm-dd
        $time = str_replace(" ", "%", $time);
        $timeArr = explode("%", $time);
        return $timeArr[0]; 
    }
    public final static function adjustValueTypes($valueTypeDataLine1, $countTextDataLine1, $countNumberDataLine1, $countDateDataLine1, $precision) {
        $headerLine1 = $valueTypeDataLine1->getHeaderLine();
        if (is_null($headerLine1)) throw new Exception("Error, Empty headerline");
        $headerArray1 = $headerLine1->getArray();
        foreach ($headerArray1 as $header)  {
            $max = 0;
            $dataType = 0;
            $notext = intval($countTextDataLine1->getValueAtColumn($header));
            $nonumber = intval($countNumberDataLine1->getValueAtColumn($header));
            $nodate = intval($countDateDataLine1->getValueAtColumn($header));
            $total = $notext + $nonumber + $nodate;
            if ($total == 0) continue; //Nothing to do as you will result in division by zero
            //percentage 
            $notext = ($notext * 100) / $total;
            $nonumber = ($nonumber * 100) / $total;
            $nodate = ($nodate * 100) / $total;
            //echo "\n[total, notext, nonumber, nodate, precision] = [$total, $notext, $nonumber, $nodate, $precision]";
            //Comparison 
            if ($notext >= $precision)  {
                if ($notext > $max) {
                    $dataType = DHIS2Push::$TEXT;
                    $max = $notext;
                }
            }
            if ($nonumber >= $precision)    {
                if ($nonumber > $max)  {
                    $dataType = DHIS2Push::$NUM;
                    $max = $nonumber;
                }
            }
            if ($nodate >= $precision)  {
                if ($nodate > $max)    {
                    $dataType = DHIS2Push::$DATE;
                    $max = $nodate;
                }
            }
            //Now do.update
            if ($dataType != 0) {
                //Assign Changes 
                $valueTypeDataLine1->setValueAtColumn($header, $dataType);
            }
        }
        return $valueTypeDataLine1;
    }
    private static function createSchema($url, $username, $password, $program, $prefix, $inputFile, $precision)  {
        $createdDate = "2001-01-01"; //Fix a date before any push of data
        //Type Array
        $valueTypeArray1 = array();
        $valueTypeArray1[DHIS2Push::$NUM] = "NUMBER";
        $valueTypeArray1[DHIS2Push::$DATETIME] = "DATE"; //Issues with Datetime in DHIS2
        $valueTypeArray1[DHIS2Push::$DATE] = "DATE";
        $valueTypeArray1[DHIS2Push::$TEXT] = "TEXT";
        $valueTypeArray1[DHIS2Push::$LONGTEXT] = "LONG_TEXT";
        //step 3: Create Program if exists, else based on TrackedEntityAttribute which are not mapped then map
        echo "\nWorking with Program Creation\n";
        $program1 = new Program($url, $username, $password);
        $programId = null;
        try {
            $programId = $program1->find($program);
            //We need to proceed to check if trackedEntityAttributes were all previous added
        } catch (Exception $e)  {
            //Now we have to create it
            $programStructureArray1 = array();
            $programStructureArray1['name'] = $program;
            $programStructureArray1['shortName'] = substr($program, 0, 50);
            $programStructureArray1['created'] = $createdDate;
            $programStructureArray1['version'] = "2";
            $programStructureArray1['programType'] = "WITHOUT_REGISTRATION";
            //Now we can add 
            $programId = $program1->add(json_encode($programStructureArray1));
        }
        if (is_null($programId)) throw new Exception("Algorithm, ProgramId Could not be found");
       //Now open the Object
       $csvfile1 = new CSVFile($inputFile, null, $prefix);

        //EVENT PART--BEGIN
        //BEGIN PROCESSING EVENTS [] FOLLOWUPS
        $headerLine1 = $csvfile1->getHeaderLine();
		if (is_null($headerLine1)) throw new Exception("Algorithm, Empty HeaderLine were returned");
		$valueTypeDataLine1 = DataLine::createDataLine($headerLine1, DHIS2Push::$NUM); //Initialized
        $dataLines = $csvfile1->getDataLines();
		if (is_null($dataLines)) throw new Exception("Algorithm, Empty DataLines were returned");
		$headerArray1 = $headerLine1->getArray();
		if (sizeof($headerArray1) == 0) throw new Exception("Algorithm, Empty Headers were returned");
		$datasize = sizeof($dataLines);
		$count = 0;
		//We will use these three counters to decide, if the above precision we may correct the valueTypeDataLine1 at the end 
		$countTextDataLine1 = DataLine::createDataLine($headerLine1, 0);
	    $countNumberDataLine1 = DataLine::createDataLine($headerLine1, 0);
		$countDateDataLine1 = DataLine::createDataLine($headerLine1, 0);
		echo "\nWorking: DataElement DataTypes\n";
		echo "\r".Display::progress($count, $datasize, 6, 16);
		foreach ($dataLines as $dataLine1)  {
			$count++;
			echo "\r".Display::progress($count, $datasize, 6, 16);
			foreach ($headerArray1 as $header)  {
				$dataValue = $dataLine1->getValueAtColumn($header);
				if (is_null($dataValue)) $dataValue = "";
				$dataValue = trim($dataValue);
				if ($dataValue == "" || $dataValue == "---") continue; //Do not count skip to judge 
				$dataValueType = DHIS2Push::$NUM; //We might have empty
                //NUM->DATETIME->DATE->TEXT 
				if (is_numeric($dataValue)) {
				    $dataValueType = DHIS2Push::$NUM;
				    $countNumberDataLine1->setValueAtColumn($header, intval($countNumberDataLine1->getValueAtColumn($header)) + 1);
				} else if (DateAndTime::isTime($dataValue))    {
				    $dataValueType = DHIS2Push::$DATETIME;
				    $countDateDataLine1->setValueAtColumn($header, intval($countDateDataLine1->getValueAtColumn($header)) + 1);
				} else if (DateAndTime::isDate($dataValue))   {
				    $dataValueType = DHIS2Push::$DATE;
				    $countDateDataLine1->setValueAtColumn($header, intval($countDateDataLine1->getValueAtColumn($header)) + 1);
				} else {
				    $dataValueType = DHIS2Push::$TEXT;
				    $countTextDataLine1->setValueAtColumn($header, intval($countTextDataLine1->getValueAtColumn($header)) + 1);
				}
				//Now update
                if ($dataValueType > $valueTypeDataLine1->getValueAtColumn($header)) $valueTypeDataLine1->setValueAtColumn($header, $dataValueType);
			}
		}
		//Now do Adjustments based on precision
        $valueTypeDataLine1 = DHIS2Push::adjustValueTypes($valueTypeDataLine1, $countTextDataLine1, $countNumberDataLine1, $countDateDataLine1, $precision);
		//Array to help putting things properly
        //Step 2: Creating TrackedEntityAttribute if exists 
		//We need to cache id and type
        $dataElementArray1 = array();
		$count = 0;
		$datasize = sizeof($headerArray1);
		echo "\nWorking: DataElement Creation\n";
		echo "\r".Display::progress($count, $datasize, 6, 16);
		foreach ($headerArray1 as $header)  {
            $count++;
			echo "\r".Display::progress($count, $datasize, 6, 16);
			$dataElement1 = new DataElement($url, $username, $password);
			$dataElementId = null;
			try {
				$dataElementId = $dataElement1->find($header);
				//Now found, perhaps on the future we need to examine the dataTypes
            } catch (Exception $e)  {
				//Not Available, better we create it now
                $dataArray1 = array();
                $dataArray1['name'] = $header;
                $tname = substr($header, 0, 50);
                if (strlen($header) > 50) $tname = substr($header, strlen($header) - 50, 50);
                $dataArray1['shortName'] = $tname;
                $dataArray1['created'] = $createdDate;
                $dataArray1['aggregationType'] = "NONE";
                $dataArray1['domainType'] = "TRACKER";
				$valueType = $valueTypeDataLine1->getValueAtColumn($header);
				$dataArray1['valueType'] = $valueTypeArray1[$valueType];
				if ($valueType == DHIS2Push::$NUM) $dataArray1['aggregationType'] = "SUM";
				//Now perform Add 
				$dataElementId = $dataElement1->add(json_encode($dataArray1));
			}
			if (is_null($dataElementId)) throw new Exception("Algorithm, DataElement Id Could not be found");
			$index = sizeof($dataElementArray1);
			$dataElementArray1[$index] = array();
			$dataElementArray1[$index]['id'] = $dataElementId;
			$dataElementArray1[$index]['type'] = $valueTypeArray1[$valueTypeDataLine1->getValueAtColumn($header)];
		}
	    //step 3: Create Program if exists, else based on TrackedEntityAttribute which are not mapped then map
        echo "\nWorking with ProgramStage Creation\n";
        $programStage1 = new ProgramStage($url, $username, $password);
		$programStageId = null;
		try {
			$programStageId = $programStage1->find($program);
			//We need to proceed to check if trackedEntityAttributes were all previous added
        } catch (Exception $e)  {
			//Now we have to create it
            $programStructureArray1 = array();
            $programStructureArray1['name'] = $program;
            $programStructureArray1['programStageDataElements'] = array();
			foreach ($dataElementArray1 as $ds1) {
				$id = $ds1['id'];
				$valueType = $ds1['type'];
				$index = sizeof($programStructureArray1['programStageDataElements']);
				$programStructureArray1['programStageDataElements'][$index] = array();
                $programStructureArray1['programStageDataElements'][$index]['sortOrder'] = $index;
                $programStructureArray1['programStageDataElements'][$index]['created'] = $createdDate;
				$programStructureArray1['programStageDataElements'][$index]['displayInReports'] = "true";
				$programStructureArray1['programStageDataElements'][$index]['dataElement'] = array();
				$programStructureArray1['programStageDataElements'][$index]['dataElement']['id'] = $id;
			}
			//Now we can add 
			$programStageId = $programStage1->add(json_encode($programStructureArray1));
		}
		if (is_null($programStageId)) throw new Exception("Algorithm, ProgramStageId Could not be found");
        //We need to add this programStage to program
        $linkUrl = $url."/api/programs/".$programId."/programStages/".$programStageId;
        $linkUrl = str_replace("//", "/", $linkUrl);
        $dhis2 = new DHISEngine($linkUrl, $username, $password);
        try {
            //No data to submit, it will always throw the error, however the work will have been done 
            $dhis2->add(false);
        } catch (Exception $e)  {

        }
        $csvfile1 = null;
        //END PROCESSING EVENTS [] FOLLOWUPS
        //EVENT PART--END
    }
    private static function isAllColumnsExistingInFiles($prefix, $folderName, $listOfAllFiles, $listOfColumns, $listOfFilesToExculde) {
        $isAvailable = true;
        if (is_null($folderName)) $folderName = "";
        foreach ($listOfAllFiles as $key=> $value)  {
            if (! in_array($value, $listOfFilesToExculde))  {
                $filename = $folderName.DIRECTORY_SEPARATOR.$value;
                $filename = str_replace("//", "/", $filename);
                $filename = trim($filename);
                if (! is_dir($filename))    {
                    $headerLine1 = HeaderLine::previewHeader($filename, $prefix);
                    if (is_null($headerLine1)) throw new Exception("$filename might be an empty file");
                    $lookArray1 = $headerLine1->getArray();
                    if (is_null($lookArray1)) throw new Exception("$filename, File found but with empty header");
                    foreach ($listOfColumns as $column) {
                        $found = false;
                        foreach ($lookArray1 as $refColumn) {
                            if ($column == $refColumn)  {
                                $found = true; break;
                            }
                        }
                        $isAvailable = $isAvailable && $found;
                        if (! $isAvailable) {
                            var_dump($lookArray1);
                            throw new Exception("$column  is not found in $filename");
                        }
                    }
                }
            }
        }
        return $isAvailable;
    }
    private static function buildLookupFile($prefix, $trackColumn, $orgUnit, $csvfile1, $orgUnitFile, $lookupFile, $lookupSearchColumn, $lookupReplaceColumn)    {
        if (! is_null($orgUnitFile))    {
            //Now join the orgUnitFile to lookupCSVFile1 
            echo "\nBuilding Lookup Files [ Join with Organisation Unit File ]\n";
            $csvfile1->join(new CSVFile($orgUnitFile, $trackColumn, $prefix), 0);
        }
        //Stage 2 do lookups 
        if (! is_null($lookupFile))   {
            if (is_null($lookupSearchColumn) || is_null($lookupReplaceColumn)) throw new Exception("LookupSearchColumn or LookupReplaceColumn can not be empty");
            $headerArray1 = array();
            $headerArray1[0] = $orgUnit;
            echo "\nBuilding Lookup File [ Replace with Actual Organisation Units ]\n";
            $count = $csvfile1->replace($headerArray1, new CSVFile($lookupFile, $lookupSearchColumn, $prefix), $lookupReplaceColumn);
        }
        //Add Headers 
        //Remain with only 
        //trackColumn,orgUnit,trackedEntityInstance,trackedEntity,enrollment
        //Maintain trackColumn and orgUnit
        $updateHeaderArray1 = array();
        $updateHeaderArray1[0] = $trackColumn;
        $updateHeaderArray1[1] = $orgUnit;
        $csvfile1->updateHeaders($updateHeaderArray1);
        //Now we need to add three more additional headers
        $updateHeaderArray1 = array();
        $updateHeaderArray1[0] = "trackedEntityInstance";
        $updateHeaderArray1[1] = "trackedEntity";
        $updateHeaderArray1[2] = "enrollment";
        $updateHeaderArray1[3] = "program";
        $updateHeaderArray1[4] = "estimatedDate";
        $updateHeaderArray1[5] = "url"; //We need to save which server we were talking
        $csvfile1->addNewColumnsInTheList($updateHeaderArray1);
        return $csvfile1;
    }
    private static function processEmptyData($valueType, $datavalue)  {
        date_default_timezone_set("Africa/Dar_es_Salaam");
        $systemdate = date("Y-m-d");
        if (is_null($datavalue)) $datavalue = "";
        if ($datavalue == "")   {
            if ($valueType == "NUMBER") {
                $datavalue = 0;
            } else if ($valueType == "DATE")    {
                $datavalue = $systemdate;
            } else if ($valueType == "DATETIME")    {
                $datavalue = $systemdate." 00:00:00";
            }
        }
        //Perform Now Type Adjustments
        if (($valueType == "NUMBER") && ! is_numeric($datavalue))   {
            $datavalue = 0;
        } else if (($valueType == "DATE") && (! (DateAndTime::isDate($datavalue))))   {
            if (DateAndTime::isTime($datavalue))   {
                //Date Time convert here 
                try {
                    $datavalue = (new DateAndTime($datavalue))->getDateString();
                } catch (Exception $e)  {
                    $datavalue = $systemdate;
                }
            } else {
                $datavalue = $systemdate;
            }
        }
        return $datavalue;
    }
    private static function getValue($valueType, $datavalue)  {
        //Make sure value matches the required type 
        //TEXT, DATE and NUMBER
        // In DATE and NUMBER is where complications are 
        date_default_timezone_set("Africa/Dar_es_Salaam");
        $systemdate = date("Y-m-d");
        if ($valueType == "TEXT") return $datavalue; 
        if ($valueType == "DATE")   {
            if (! (DateAndTime::isDate($datavalue)))
                $datavalue = $systemdate; //We need to save ourselves earlier
        } else if ($valueType == "NUMBER")  {
            if (! is_numeric($datavalue))   {
                $datavalue = 0;
            } 
            $datavalue = intval($datavalue); //To avoid things like 06 , 0000
        } else {
            throw new Exception("Could not understand this value type");
        }
        return $datavalue;
    }
    private static function getEnrollmentPath($folder)   {
        $filename = time();
        $filename = $folder.DIRECTORY_SEPARATOR.$filename.".csv";
        $filename = str_replace("//", "/", $filename);
        return $filename;
    }
    public static function verifyDataElements($url, $username, $password, $prefix, $inputFile)  {
        //Step 1: Open CSVFile
        $csvfile1 = new CSVFile($inputFile, $prefix);
        //Step 2: Get HeaderLine
        $headerLine1 = $csvfile1->getHeaderLine();
        //Step 3: Iterate through header
        $dataElement1 = new DataElement($url, $username, $password);
        $blnVerified = true;
        foreach ($headerLine1->getArray()   as $header) {
            $dataElementId = null;
            try {
                $dataElementId = $dataElement1->find($header);
            } catch (Exception $e)  { $dataElementId = null; }
            if (is_null($dataElementId)) throw new Exception("Could not Verify header [ $header ], not in the original server");
        }
        //Step 4: Check one header at a time
        return $blnVerified;
    }
    public static function updateDataElements($prefix, $inputFile, $lookupFile, $lookupSearchColumn, $lookupReplaceColumn)    {
        /*
        Will update original file dataElements to names which are available in DHIS2 
        Example, in file we can have : Sadaka ya Konference while in the DHIS2 we have Sadaka Ya Conference 
        Will return the csvfile1 with the correct headers 
        */
        //Step 1: Open CSVFile
        $csvfile1 = new CSVFile($inputFile, $prefix);
        //Step 2: Get HeaderLine 
        $headerLine1 = $csvfile1->getHeaderLine();
        //Step 3: Open lookup file with searchColumn as index 
        $csvlookp1 = null;
        if (! is_null($lookupFile)) {
            if (is_null($lookupSearchColumn) || is_null($lookupReplaceColumn)) throw new Exception("LookupSearchColumn or LookupReplaceColumn can not be empty");
            $csvlookp1 = new CSVFile($lookupFile, $lookupSearchColumn, $prefix);
        }
        if (! is_null($csvlookp1))  {
            //Step 4: Iterate in headerLine replacing headers 
            foreach ($headerLine1->getArray() as $oldheader)   {
                $replacingDataLine1 = $csvlookp1->getDataLine($orgUnitId, 0);
                $newheader = $replacingDataLine1->getValueAtColumn($oldheader);
                if (is_null($newheader)) continue; //Not necessary all headers to be replaced 
                //Now Update 
                $csvfile1->renameHeader($oldheader, $newheader, $prefix);
            }
            //Step 5: Return the csvfile1
        }
        return $csvfile1;
    }
    private static function pushData($url, $username, $password, $program, $prefix, $inputFile, $organisationUnitBlock1, $eventDateArray1, $eventDateLimits, $lookupFile, $lookupSearchColumn, $lookupReplaceColumn, $errorFile, $batch)    {
        //Step 0 : Time settings
        $systemdate = EventDate::getCurrentDate();
        //Step 1: Verify if $trackColumn do exists in all files , before wasting much of your time
        //Step 2: Get programId 
        $program1 = new Program($url, $username, $password);
        $programId = $program1->find($program);
        if (is_null($programId)) throw new Exception("Reference Program were not found, check the name used while CREATE_SCHEMA");
        $programStage1 = new ProgramStage($url, $username, $password);
        $programStageId = $programStage1->find($program); //Same name as program
        if (is_null($programStageId)) throw new Exception("Reference ProgramStage were not found, check the name used while CREATE_SCHEMA");
        //Step 3: Open inputFile and do lookups
        $csvfile1 = new CSVFile($inputFile, null, $prefix); 
        //do lookup
        $csvlookp1 = null;
        if (! is_null($lookupFile)) {
            if (is_null($lookupSearchColumn) || is_null($lookupReplaceColumn)) throw new Exception("LookupSearchColumn or LookupReplaceColumn can not be empty");
            $csvlookp1 = new CSVFile($lookupFile, $lookupSearchColumn, $prefix);
        }
        //Step 4: Initialize error file
        $errorCSVFile1 = new CSVFile(CSVFile::$__CLONE_MODE);
        $errorDataLines = array(); //Those which will fail we will add in this array
        //Step 5: Build necessary data Structure and caching of data
        $organisationUnitArray1 = array();
        $dataElementArray1 = array();
        $headerLine1 = $csvfile1->getHeaderLine();
        $headerArray1 = $headerLine1->getArray();
        $dataLines = $csvfile1->getDataLines();
        $datasize = sizeof($dataLines);
        $successCount = 0;
        $orgUnitErrorCount = 0;
        $dataElementErrorCount = 0;
        //BEGIN EVENT
        echo "\nPushing EVENTs Data\n";
        //BEGIN.00001
        $eventsArray1 = array();
        $eventsArray1['events'] = array();
        //Step 10.1 Get programStageId from file as well build followupCSVFile1 for this file [using trackColumn as a key]
        $programStage1 = new ProgramStage($url, $username, $password);
        $programStageId = $programStage1->find($program);
        if (is_null($programStageId)) throw new Exception("Reference Program Stage [ $programStageName ] could not be fetched");
        //Step 10.2 Use lookupCSVFile1 as a controller, for each dataLines in lookupCSVFile1 
        $count = 0;
        echo "\r".Display::progress($count, $datasize, 6, 16);
        $pendingDataSubmission = false;
        //
        $progresslabel = "";
        $progresscount = 0;
        $possibleDataLinesContainingErrors1 = array();
        foreach ($dataLines as $dataLine1)  {
            $count++;
            $progresslabel = Display::progress($count, $datasize, 6, 16);
            if (($count % $batch) == 0) {
                $pendingDataSubmission = true;
            }
            //clear the whole line
            //echo "\r                                                                                ";
            //echo "\r".$progresslabel;
            //Working with orgUnit , now fetch from lookupDataLine1 
            $organisationUnitId = null;
            //Now getting the Stack
            $organisationStructureStack1 = OrganisationUnitsProcessor::pushStructureInStack($organisationUnitBlock1, $prefix);
            try {
                //The Algorithm will take care of the caching of organisationUnits
                //The Algorithm will pass organisationUnitArray1 as a reference and not as a value
                $organisationUnitId = OrganisationUnitsProcessor::getOrganisationUnitId($url, $username, $password, $organisationStructureStack1, $organisationUnitArray1, $dataLine1, $csvlookp1, $lookupReplaceColumn);
                if (is_null($organisationUnitId)) throw new Exception("Algorithm, The OrganisationUnitsProcessor returned null");
                //We need to make , this organisationUnit is registered in the program
                $linkUrl = $url."/api/programs/".$programId."/organisationUnits/".$organisationUnitId;
                $linkUrl = str_replace("//", "/", $linkUrl);
                $dhis2 = new DHISEngine($linkUrl, $username, $password);
                try {
                    //It will always throw exception, whether linked or not
                    //if already linked it will not duplicate
                    //No data to submit
                    $dhis2->add(false);
                } catch (Exception $e)  {
                     //Always it will land here, do not worry
                }
            } catch (Exception $e)  {
                //die($e->getMessage());
                $errorDataLines[sizeof($errorDataLines)] = $dataLine1;
                $orgUnitErrorCount++;
                continue;
            }
           //End.OrganisationUnits
            //Perhaps null were not stored
            if (is_null($organisationUnitId)) continue;
            //Already Sorted Organisation Units , 
            //EventDate : Algorithm will take care of currentDate, and all dates as specified with the corresponding blocks as well as applying proper limits
            $recordedEventDate = EventDate::getEventDate($eventDateArray1, $eventDateLimits, $dataLine1, $prefix);
            $eventArray1 = array();
            $eventArray1['program'] = $programId;
            $eventArray1['programStage'] = $programStageId;
            $eventArray1['status'] = "COMPLETED";
            //$eventArray1['enrollment'] = $enrollmentId;
            //$eventArray1['enrollmentStatus'] = "ACTIVE";
            $eventArray1['orgUnit'] = $organisationUnitId;
            //$eventArray1['trackedEntityInstance'] = $trackedEntityInstanceId;
            $eventArray1['eventDate'] = $recordedEventDate;
            //$eventArray1['dueDate'] = $systemdate;
            $eventArray1['storedBy'] = $username;
            $dataValuesArray1 = array();
            foreach ($headerArray1 as $header)   {
                $datavalue = $dataLine1->getValueAtColumn($header);
                $dataElementId = null;
                $valueType = null;
                if (isset($dataElementArray1[$header])) {
                    $dataElementId = $dataElementArray1[$header]['id'];
                    $valueType = $dataElementArray1[$header]['type'];
                } else {
                    //Now Proceed from here
                    $dataElement1 = new DataElement($url, $username, $password);
                    $dataElementId = $dataElement1->find($header);
                    //Now set , even if not found so to save time next time 
                    $dataElementArray1[$header] = array();
                    $dataElementArray1[$header]['id'] = $dataElementId;
                    $dataElementArray1[$header]['type'] = "TEXT";
                    if (is_null($dataElementId)) continue;
                    //Extract valueType 
                    $valueType = $dataElement1->getPropertyValue($dataElementId, "valueType");
                    $dataElementArray1[$header]['type'] = $valueType;
                }
                //Now dealing with empties
                $datavalue = self::processEmptyData($valueType, $datavalue);
                //Now make sure the value matches the submitted value
                $datavalue = self::getValue($valueType, $datavalue);
                //Now prepare dataValues
                $index = sizeof($dataValuesArray1);
                $dataValuesArray1[$index] = array();
                $dataValuesArray1[$index]['dataElement'] = $dataElementId;
                $dataValuesArray1[$index]['value'] = $datavalue;
            }
            $eventArray1['dataValues'] = $dataValuesArray1;
            $possibleDataLinesContainingErrors1[sizeof($possibleDataLinesContainingErrors1)] = $dataLine1;
            $eventsArray1['events'][sizeof($eventsArray1['events'])] = $eventArray1;
            //count progrescount
            $progresscount++;
            echo "\r".$progresslabel." [ $progresscount of $batch ]";
            if ($pendingDataSubmission) {
                $event1 = new Event($url, $username, $password);
                echo "\r                                                                                ";
                try {
                    $event1->add(json_encode($eventsArray1));
                    echo "\rSUCCESS";
                } catch (Exception $e)  {
                    //Need to process failed lines
                    //For debuging purpose execute die
                    //$errorDataLines[sizeof($errorDataLines)] = $dataLine1;
                    echo "\rSOME FAILED";
                }
                $eventsArray1['events'] = null;
                $eventsArray1['events'] = array();
                $pendingDataSubmission = false;
                $eventLinesCount = 0; //Initialize
                $possibleDataLinesContainingErrors1 = null;
                $possibleDataLinesContainingErrors1 = array(); //re-initialize
                $progresscount = 0;
            }
        }
        if (sizeof($eventsArray1['events']) > 0)    {
            //Submit remaining
            $event1 = new Event($url, $username, $password);
            try {
                $event1->add(json_encode($eventsArray1));
            } catch (Exception $e)  {
                //Need to process failed lines
                //For debuging purpose execute die
                //die($e->getMessage());
            }
            $eventsArray1 = null;
           $possibleDataLinesContainingErrors1 = null; //We have finished , flush this error
           $progresscount=0;
        }
        //end.step.10.2
        //Step 10.3 Flush the followupCSVFile1 created in 10.1 above
       //END.00001
        //Step.10: We need to save error file
        $errorCSVFile1->assignData($errorFile, $errorDataLines, $csvfile1->getHeaderLine());
        $errorCSVFile1->usePreservedHeaderLine(); //We need to use preseved HeaderLine while saving 
        $errorCSVFile1->save();
        $errorCSVFile1 = null; 
    }
    public final static function execute($url, $username, $password, $action, $program, $prefix, $inputFile, $organisationUnitBlock1,  $eventDateArray1, $eventDateLimits, $lookupFile, $lookupSearchColumn, $lookupReplaceColumn, $errorFile, $precision, $batch)    {
        if ($batch <= 0) throw new Exception("Error, batch must be greater than zero");
        //we need to have time with us 
        if (! is_null($lookupSearchColumn)) $lookupSearchColumn = HeaderLine::getCorrectHeader(null, $lookupSearchColumn, $prefix);
        if (! is_null($lookupReplaceColumn)) $lookupReplaceColumn = HeaderLine::getCorrectHeader(null, $lookupReplaceColumn, $prefix);
        if ($action == "CREATE_SCHEMA") {
            self::createSchema($url, $username, $password, $program, $prefix, $inputFile, $precision);
        } else if ($action == "PUSH_DATA")  {
            self::pushData($url, $username, $password, $program, $prefix, $inputFile, $organisationUnitBlock1, $eventDateArray1, $eventDateLimits, $lookupFile, $lookupSearchColumn, $lookupReplaceColumn, $errorFile, $batch);
        } else {
            throw new Exception("Unknown Action");
        }
    }
}
?>
