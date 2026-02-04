<?php 
require_once("api.php");
//  
class DHISEngine {
    /* Manipulates Schema fir DHIS2, ie DataElement etc 
    DataFormat: JSON
    */
    private $username;
    private $password;
    private $url; //ie play.dhis2.org/demo/api/26/dataElements or ../dataElements/
    protected function isArrayMatching($ruleArray1, $subjectArray1) {
        if (is_null($ruleArray1)) return true;
        $ismatch = true;
        foreach ($ruleArray1 as $index => $val) {
            if (! isset($subjectArray1[$index])) return false;
            if (is_array($val)) {
                //call recursively
                $ismatch = $ismatch && ($this->isArrayMatching($val, $subjectArray1[$index]));
            } else {
                if (is_array($subjectArray1[$index])) return false; //we need to make sure every-thing 
                if (trim($val) == trim($subjectArray1[$index])) {
                    $ismatch = true;
                } else {
                    $ismatch = false;
                }
            }
            if (! $ismatch) break; //since not matching and we are using AND Operation, do not waste your time
        }
        return $ismatch;
    }
    protected function json_escape($json)   {
        return "\"".str_replace("\"", "\\\"", $json)."\"";
    }
    public function __construct($url, $username, $password) {
        $url .= "/";
        $this->url = str_replace("//", "/", $url);
        //Now url ends with /
        $this->username = $username;
        $this->password = $password;
    }
    public function add($data)  {
        //return uuid 
        $result = Curl::execute($this->url, $this->username, $this->password, "POST", $data);
        $resultArr1 = json_decode($result, true);
        $uuid = false;
        if (is_null($resultArr1)) throw new Exception("Null Object were returned");
        if (! isset($resultArr1['httpStatus'])) throw new Exception("Error, httpStatus not set");
        $httpStatus = $resultArr1['httpStatus'];
        if (! isset($resultArr1['httpStatusCode'])) throw new Exception("Error, httpStatusCode not set");
        $httpStatusCode = $resultArr1['httpStatusCode'];
        if (! isset($resultArr1['status'])) throw new Exception("Error, status not set");
        $status = $resultArr1['status'];
        if (! isset($resultArr1['response'])) {
            throw new Exception("Error, [ $result ] response not set");
        }
        $response = $resultArr1['response'];
        if ($httpStatus == "Created")   {
            if (! isset($response['uid'])) throw new Exception("uid, not set");
            $uuid = $response['uid'];
        } else if ($httpStatus == "Conflict")   {
            //die("\nError Results \n $result \n");
            $message = "Error, [ $result ]  Unknow Error has occured , Perhaps Duplication";
            if (isset($response['errorReports']))   {
                $dt = null;
                foreach ($response['errorReports'] as $dtArr)   {
                    if (isset($dtArr['message']))   {
                        if (is_null($dt)) $dt = "";
                        $dt .= " ".$dtArr['message'];
                    }
                }
                if (! is_null($dt)) $message = $dt;
            }
            //var_dump($resultArr1['response']['importSummaries']);
           // die(json_encode($resultArr1['response']['importSummaries']));
            throw new Exception("Error, $message");
               
        } else if ($httpStatus == "OK") {
            //We assume Event , however might not be necessary, so do not return any error 
            $uuid = null;
            if (isset($resultArr1['response']) && isset($resultArr1['response']['importSummaries']))    {
                $summaryArr1 = $resultArr1['response']['importSummaries'];
                if ((sizeof($summaryArr1) == 1) && isset($summaryArr1[0]['reference']))  {
                    $uuid = $summaryArr1[0]['reference'];
                }
            }
            return $uuid;
        } else {
            throw new Exception("Error, [ $httpStatus ] , not defined");
        }
        return $uuid;
    }
    public function edit($uuid, $data)   {
        //return edited uuid
        $username = $this->username;
        $password = $this->password;
        $url = $this->url;
        $url .= $uuid;
        $data = $this->json_escape($data);
        $command = "curl -X PATCH -u \"$username:$password\" -H \"Content-Type: application/json\" \"$url\" -d $data";
        $resultArray1 = array();
        $commandCode = 0;
        ob_start(); //ob is Output Buffer
        exec($command, $resultArray1, $commandCode);
        ob_end_clean();
        if (sizeof($resultArray1) > 0) {
            $resultArr1 = json_decode($resultArray1[0], true);
            if (! isset($resultArr1['message'])) throw new Exception("Error, message not set, uid [ $uuid ] not found");
            throw new Exception("Error, ".$resultArr1['message']);
        }
        return $uuid;
    }
    public function delete($uuid) {
        $username = $this->username;
        $password = $this->password;
        $url = $this->url;
        $url .= $uuid;
        $command = "curl -X DELETE -u \"$username:$password\" -H \"Content-Type: application/json\" \"$url\"";
        $resultArray1 = array();
        $commandCode = 0;
        ob_start(); //ob is Output Buffer
        exec($command, $resultArray1, $commandCode);
        ob_end_clean();
        if (sizeof($resultArray1) < 1) throw new Exception("Error, Could not get results");
        $resultArr1 = json_decode($resultArray1[0], true);
        if (! isset($resultArr1['httpStatus'])) throw new Exception("Error, httpStatus not set");
        if ($resultArr1['httpStatus'] != "OK") {
            if (! isset($resultArr1['message'])) throw new Exception("Error, message not set, uid [ $uuid ] not found");
            throw new Exception("Error, ".$resultArr1['message']);
        }    
        return $uuid;
    }
    public function get($filter)    {
        //will be appended to url , this is json too
    }
    public function find($name)  {
        //return id given name
        $filterArray1 = array();
        $filterArray1['fields'] = "id";
        $filterArray1['filter'] = "name:eq:$name";
        $filterArray1['paging'] = "false";
        $result = Curl::execute($this->url, $this->username, $this->password, "GET", $filterArray1);
        $resultArr1 = json_decode($result, true);
        $uuid = false;
        if (is_null($resultArr1)) throw new Exception("Error, [$result] Null results returned");
        $count = 0;
        if (sizeof($resultArr1) != 1) throw new Exception("Error, None or Ambiguious results");
        $resourceArray1 = null;
        foreach ($resultArr1 as $resourceArray1) {}
        if (is_null($resourceArray1)) throw new Exception("Error 1, Invalid Resource Array");
        if (sizeof($resourceArray1) != 1) throw new Exception("Error, [ $name ] not found");
        $uuidArray1 = null;
        foreach ($resourceArray1 as $uuidArray1)    {}
        if (is_null($uuidArray1)) throw new Exception("Error 2, Invalid Resource Array");
        if (isset($uuidArray1['id'])) $uuid = $uuidArray1['id'];
        return $uuid;
    }
    public function findSpecial($name, $specialAttributeArray1)   {
        //Example in orgUnit we have duplicates , we can introduce special attribute to uniquilize this 
        //Example : specialAttributeArray1[level] = val;
        //          specialAttributeArray1['parent']['name']
        //    
        //return id given name
        $filterArray1 = array();
        $filterArray1['fields'] = "*,parent[id,name]";
        //$filterArray1['fields'] = "id,name,level,parent";
        $filterArray1['filter'] = "name:eq:$name";
        $filterArray1['paging'] = "false";
        $result = Curl::execute($this->url, $this->username, $this->password, "GET", $filterArray1);
        $resultArr1 = json_decode($result, true);
        $uuid = false;
        if (is_null($resultArr1)) throw new Exception("Error, [S1 [ $name ] : $result ] Null results returned");
        $count = 0;
        if (sizeof($resultArr1) != 1) throw new Exception("Error, None or Ambiguious results");
        $resourceArray1 = null;
        foreach ($resultArr1 as $resourceArray1) {}
        if (is_null($resourceArray1)) throw new Exception("Error, S1 Invalid Resource Array");
        //Now 
        $uuidArray1 = null;
        $matchcount = 0;
        foreach ($resourceArray1 as $uArray1)    {
            if ($this->isArrayMatching($specialAttributeArray1, $uArray1)) {
                
                $uuidArray1 = $uArray1;
                $matchcount++;
            }
        }
        if ($matchcount != 1) $uuidArray1 = null; //No Match or Possible Duplicate
        if (is_null($uuidArray1)) throw new Exception("Error, S2 [ $name ] Invalid Resource Array");
        if (isset($uuidArray1['id'])) $uuid = $uuidArray1['id'];
        return $uuid;
    }
    public function getPropertyValue($uuid, $property)  {
        $url = $this->url;
        $url .= $uuid;
        $result = Curl::execute($url, $this->username, $this->password, "GET", false);
        if (is_null($result)) throw new Exception("Error, No answer returned");
        $resultArr1 = json_decode($result, true);
        if (! isset($resultArr1[$property])) throw new Exception("Error, property [ $property ] not found");
        return $resultArr1[$property];
    }
}
?>