<?php 
//You must include KeyValue and Stack for this to work and DHISEngine, and OrganisationUnit
class OrganisationUnitsProcessor    {
    public static function getHashKey($structureStack1, $dataLine1) {
        $dataArray1 = $structureStack1->getElements();
        if (is_null($dataArray1)) return null;
        $hashKey = "";
        foreach ($dataArray1 as $keyValue1) {
            $orgUnitName = $keyValue1->get('name');
            if (is_null($orgUnitName)) {
                $column = $keyValue1->get('data-column');
                if (is_null($column)) throw new Exception("Hash Key: name or data-column must be set");
                $orgUnitName = $dataLine1->getValueAtColumn($column);
            }
            if (is_null($orgUnitName)) throw new Exception("Hash Key: column [ $column ] might not be in the data");
            $hashKey .= $orgUnitName;
        }
        //return md5($hashKey);
        return $orgUnitName;
    }
    private static function getOrganisationUnitIdHelper($url, $username, $password, $parentId, $structureStack1, $orgUnitArray1, $dataLine1, $csvlookp1, $replaceColumn) {
        $keyValue1 = null;
        //Terminating condition
        try {
            $keyValue1 = $structureStack1->pop();
        } catch (Exception $e)  {
            return $parentId; //This is the ID we were looking
        }
        if (is_null($keyValue1)) throw new Exception("Organisation Unit ID, returned null");
        //Extracting name 
        $orgUnitId = $keyValue1->get('name');
        $tOrgName = $orgUnitId;
        if (is_null($orgUnitId))    {
            //get column name
            $orgUnitId = $keyValue1->get('data-column');
            if (is_null($orgUnitId)) throw new Exception("Organisation Unit ID [$tOrgName] , name or data-column must be specified");
            //Fetch from the dataLine1
            $orgUnitId = $dataLine1->getValueAtColumn($orgUnitId);
            $tOrgName = $orgUnitId;
        }
        if (is_null($orgUnitId)) throw new Exception("Organisation Unit ID [$tOrgName], a column with this name might not be existing in your data");
        //Now performing lookup
        $datacolumn = $keyValue1->get('data-column');
        $lookup = $keyValue1->get('data-lookup');
        if (! is_null($datacolumn) && ! is_null($lookup) && (intval($lookup) !== 0))  {
            if (is_null($csvlookp1)) throw new Exception("Organisation Unit ID, lookup object was not initialized");
            if (is_null($replaceColumn)) throw new Exception("Organisation Unit ID, lookup replace column was not set");
            $replacingDataLine1 = $csvlookp1->getDataLine($orgUnitId, 0);
            if (is_null($replacingDataLine1)) throw new Exception("Organisation Unit ID, a replacing Row was not found");
            $orgUnitId = $replacingDataLine1->getValueAtColumn($replaceColumn);
            if (is_null($orgUnitId)) throw new Exception("Organisation Unit ID, a replacing Value was not found");
            $dataLine1->setValueAtColumn($datacolumn, $orgUnitId);
        }
        $orgUnitName = $orgUnitId; //Now we have actual name incase , wqe need for DHIS2 Lookup
        //Now Perform DHIS2.Lookup if this value is not UUID 
        $isuuid = $keyValue1->get('data-uuid');
        $organisationUnit1 = new OrganisationUnit($url, $username, $password);
        if (is_null($isuuid) || (intval($isuuid) === 0))    {
            $specialAttributeArray1 = array();
            $dataArray1 = $keyValue1->getArray();
            foreach ($dataArray1 as $key => $value) {
                if ($key == "name") continue;
                if ($key == "data-column") continue;
                if ($key == "data-lookup") continue;
                if ($key == "data-uuid") continue;
                if ($key == "parent") continue;
                $specialAttributeArray1[$key] = $value;
            }
            if (! is_null($parentId)) {
                $specialAttributeArray1['parent'] = array();
                $specialAttributeArray1['parent']['id'] = $parentId;
            }
            if (sizeof($specialAttributeArray1) == 0) $specialAttributeArray1 = null;
            $orgUnitId = $organisationUnit1->findSpecial($orgUnitName, $specialAttributeArray1);
            if (is_null($orgUnitId)) throw new Exception("Organisation Unit ID, could not extract ID from the DHIS2");
        } else {
            //Since this is uuid , we need to verify with this dhis2 server that this id does exists 
            $torgUnitId = $organisationUnit1->getPropertyValue($orgUnitId, "id");
            if ($torgUnitId != $orgUnitId) throw new Exception("OrganisationUnit ID, the ID [ $orgUnitId ] stated does not exists");
        }
        //Now we need this to the parent of the next level 
        return self::getOrganisationUnitIdHelper($url, $username, $password, $orgUnitId, $structureStack1, $orgUnitArray1, $dataLine1, $csvlookp1, $replaceColumn);
    }
    public static function getOrganisationUnitId($url, $username, $password, $structureStack1, & $orgUnitArray1, $dataLine1, $csvlookp1, $replaceColumn)  {
        //Process if already in orgUnitArray1 before moving to recursion
        $index = self::getHashKey($structureStack1, $dataLine1);
        $organisationUnitId = null;
        if (! is_null($index) && ! is_null($orgUnitArray1) && isset($orgUnitArray1[$index]))  {
            $organisationUnitId = $orgUnitArray1[$index];
        } else {
            //csvfile1 , must have been opened with searchColumn as index
            $organisationUnitId = self::getOrganisationUnitIdHelper($url, $username, $password, null, $structureStack1, $orgUnitArray1, $dataLine1, $csvlookp1, $replaceColumn);
            if (! is_null($index) && ! is_null($orgUnitArray1)) {
                $orgUnitArray1[$index] = $organisationUnitId;
            }
        }
        return $organisationUnitId;
    }
    private static function pushStructureInStackHelper($stack1, $orgUnitStructure1, $prefix = null) {
        //Terminating Condition
        if (is_null($orgUnitStructure1)) return $stack1;
        //Initially the stack will be empty
        if (is_null($stack1)) $stack1 = new Stack();
        //We need to make sure we push this structure 
        $keyValue1 = new KeyValue();
        $parentOrgUnitStructure1 = null;
        foreach ($orgUnitStructure1 as $key=>$value)    {
            if ($key == "parent") $parentOrgUnitStructure1 = $value; //this is an array
            else if (! is_null($prefix) && ($key == "data-column")) {
                $value = HeaderLine::getCorrectHeader(null, $value, $prefix);
                $keyValue1->put($key, $value);
            }   else {
                $keyValue1->put($key, $value);
            }
        }
        //Now Add this to stack
        $stack1->push($keyValue1);
        //Perform recursive call
        return self::pushStructureInStackHelper($stack1, $parentOrgUnitStructure1, $prefix);
    }
    public static function pushStructureInStack($orgUnitStructure1, $prefix = null)    {
        return self::pushStructureInStackHelper(null, $orgUnitStructure1, $prefix);
    }
}
?>