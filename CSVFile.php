<?php 
/* 
Based on Commcare and DHIS2 
In DataLine if found --- then substitute it for empty
*/
class HeaderLine {
    private $line;
    private $dtArray;
    private $preservedDtArray;
    private $preservedIndexArray;
    private $indexArray;
    static $__CLONE_MODE = "__is_clone_mode__";
    private $translationArray; //Used while joining headers, keep link between new header names and older header names
    public function usePreservedDataArray() {
        //Swap Data
        $temp = $this->dtArray;
        $this->dtArray = $this->preservedDtArray;
        $this->preservedDtArray = $temp;
        //Swap Index Arrays
        $temp = $this->indexArray;
        $this->indexArray = $this->preservedIndexArray;
        $this->preservedIndexArray = $temp;
    }
    public final static function previewHeader($filename, $prefix)   {
        $file1 = fopen($filename, "r") or die("Could not open file for reading");
        $line = fgets($file1);
        if ($line === false) return null;
        fclose($file1);
        return (new HeaderLine($line, $prefix));
    }
    public final static function getCorrectHeader($dtArray, $header, $headerPrefix)  {
        //Header Line case.formid 
        $dataArray1 = explode(".", $header);
        $header = $dataArray1[sizeof($dataArray1) - 1]; //last indices 
        //Remove special character then 
        $header = preg_replace('/[^a-zA-Z0-9_]/', ' ', $header);
        $header = trim($header); //trim 1st before prepending
        if (! is_null($headerPrefix)) $header = $headerPrefix." ".$header;
        $header = str_replace("__", "_", $header);
        $header = str_replace("  ", " ", $header);
        return trim($header); 
    }
    public function renameHeader($oldHeader, $newHeader, $prefix = null)   {
        $oldHeader = HeaderLine::getCorrectHeader($this->dtArray, $oldHeader, $prefix);
        if (is_null($this->indexArray) || ! isset($this->indexArray[$oldHeader])) return;
        //Now continue with replacement 
        $index = $this->indexArray[$oldHeader];
        $newHeader = HeaderLine::getCorrectHeader($this->dtArray, $newHeader, $prefix);
        //unset($this->indexArray[$oldHeader]);
        //$this->indexArray[$newHeader] = $index;
        $indexArray1 = array();
        foreach ($this->indexArray as $hd => $indx) {
            if ($indx == $index) $hd = $newHeader;
            $indexArray1[$hd] = $indx;
        }
        $this->indexArray = $indexArray1;
        $this->dtArray[$index] = $newHeader;
    }
    private function constructDataStructure($line, $headerPrefix)  {
        $line = str_replace("\n", "", str_replace("\r", "", $line));
        $line = trim($line);
        $this->dtArray = null;
        $this->indexArray = null;
        $this->dtArray = array();
        $this->preservedDtArray = array();
        $this->preservedIndexArray = array();
        $this->indexArray = array();
        $lineArr = explode(",", $line);
        foreach ($lineArr as $dt)   {
            $index = sizeof($this->dtArray);
            $this->preservedDtArray[$index] = $dt;
            $this->preservedIndexArray[$dt] = $index; 
            $dt = HeaderLine::getCorrectHeader($this->dtArray, $dt, $headerPrefix);
            $this->dtArray[$index] = $dt;
            $this->indexArray[$dt] = $index;
        }
        $this->line = $line;
    }
    public function join($headerLine2, $column1, $column2, $index = 0)  {
        if (is_null($headerLine2)) return $this;
        $column1 = trim($column1);
        $column2 = trim($column2);
        //Alphabetical lookup array 
        $lkArr1 = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k', 'l', 'm', 'n', 'o', 'p', 'q', 'r', 's', 't', 'u', 'v', 'w', 'x', 'y', 'z'];
        //Join this headerLine using column1 as index , with headerLine2 using column2 as index 
        //index is the position in the lkArr1 0..25
        $headerLine1 = $this;
        $dataArray1 = $headerLine1->getArray();
        $dataArray2 = $headerLine2->getArray();
        $joinedArray1 = array();
        $translationArray1 = array();
        $joinedArray1[0] = $column1; //We will use naming of column1 -- This is the controlling key
        $translationArray1[$column1] = $column1; //It might look non-sense but let us proceed 
        $columnFound = false;
        foreach ($dataArray1 as $dt)    {
            $dt = trim($dt);
            if ($dt == $column1) {
                $columnFound = true;
                continue; //Already Added 
            }
            $joinedArray1[sizeof($joinedArray1)] = $dt;
            $translationArray1[$dt] = $dt;
        }
        if (! $columnFound) {
            var_dump($dataArray1);
            throw new Exception("\n [1] $column1 not found");
        }
        $index = $index % 26; // Since 0 .. 25
        $columnFound = false;
        foreach ($dataArray2 as $dt)   {
            $dt = trim($dt);
            if ($dt == $column2) {
                $columnFound = true;
                continue; //Shared column between 1 and 2 
            }
            $tdt = $dt;
            $tindex = $index;
            while (isset($translationArray1[$tdt]))  {
                $tdt = $lkArr1[$tindex].$dt;
                $tindex++;
                $tindex = $tindex % 26;
            }
            $joinedArray1[sizeof($joinedArray1)] = $tdt;
            $translationArray1[$tdt] = $dt;
        }
        if (! $columnFound) {
            var_dump($dataArray2);
            throw new Exception("\n [2] $column2 not found");
        }
        //Now building a new HeaderLine , you need also to assing a translationArray1 
        $line = "";
        for ($i=0; $i < sizeof($joinedArray1); $i++)    {
            if ($i == 0) $line = $joinedArray1[$i];
            else $line .= ",".$joinedArray1[$i];
        }
        $headerLine1 = new HeaderLine($line);
        $headerLine1->setTranslationArray($translationArray1);
        return $headerLine1;
    }
    public function update($dtArray)    {
        //We need to keep supplied headers only available in this Object 
        if (is_null($dtArray)) return;
        $updatedDataArray = array();
        foreach ($dtArray as $dt)   {
            $dt = HeaderLine::getCorrectHeader(['a b c d k h i'], $dt, null);
            $updatedDataArray[sizeof($updatedDataArray)] = $dt;
        }
        //Now we have updated Data Array 
        foreach ($this->indexArray as $key => $value)   {
            if (! in_array($key, $updatedDataArray)) $this->indexArray[$key] = null; //Delete Does not exists
        }
        //Drop completely the nulls 
        $line = "";
        $count = 0;
        foreach ($this->indexArray as $key => $value)   {
            if (! is_null($value)) {
                if ($count == 0) $line = $value;
                else $line .= ",".$value;
                $count++;
            }
        }
        return (new HeaderLine($line));
    }
    public static function getMergedHeaderLine($headerLine1, $headerLine2) {
        if (is_null($headerLine1)) return $headerLine2;
        if (is_null($headerLine2)) return $headerLine1;
        // Now perform merging 
        $commonIndexArray1 = $headerLine1->getIndicesArray();
        //Now Append from headerLine2 
        $indexArray2 = $headerLine2->getIndicesArray();
        foreach ($indexArray2 as $key => $val)  {
            if (isset($commonIndexArray1[$key])) continue;
            $commonIndexArray1[$key] = $val;
        }
        //Now you have commonIndexArray , you can do as sync
        $line = "";
        $count = 0;
        foreach ($commonIndexArray1 as $columnname => $colindex) {
            if (! is_null($colindex))   {
                if ($count == 0) $line = $columnname;
                else $line .= ",".$columnname;
                $count++;
            }
        }
        //Now we have a merged line 
        return (new HeaderLine($line));
    }
    public function __construct($line, $headerPrefix = null)  {
        if ($line == HeaderLine::$__CLONE_MODE) return;
        $this->constructDataStructure($line, $headerPrefix);
    }
    public function getTranslationArray()   {
        return $this->translationArray;
    }
    public function setTranslationArray($translationArray)   {
        $this->translationArray = $translationArray;
    }
    public function getLine()   {
        return $this->line;
    }
    public function setLine($line)  {
        $this->constructDataStructure($line);
    }
    public function getArray()  {
        return $this->dtArray;
    }
    public function getIndicesArray()   {
        //Now remove nulls on indexArray
        $indexArray = array();
        foreach ($this->indexArray as $key => $val) {
            //Only whose values are not null 
            if (! is_null($val))    $indexArray[$key] = $val;
        }
        return $indexArray;
    }
    public function setValueToIndexArray($header, $val)  {
        if (! $this->isColumnIndexAvailable($header)) return;
        $header = HeaderLine::getCorrectHeader($this->dtArray, $header, null);
        $this->indexArray[$header] = $val;
    }
    public function addNewValueToIndexArray($headerArray1)    {
        foreach ($headerArray1 as $header)  {
            $header = HeaderLine::getCorrectHeader($this->dtArray, $header, null);
            $index = sizeof($this->dtArray);
            $this->dtArray[$index] = $header;
            $this->indexArray[$header] = $index;
        }
    }
    public function isColumnIndexAvailable($header) {
        $header = HeaderLine::getCorrectHeader($this->dtArray, $header, null);
        return (! is_null($this->indexArray) && isset($this->indexArray[$header]) && ! is_null($this->indexArray[$header]));
    }
    public function getColumnIndexOf($header)    {
        if (! $this->isColumnIndexAvailable($header)) return null;
        $header = HeaderLine::getCorrectHeader($this->dtArray, $header, null);
        return $this->indexArray[$header];
    }
    public function assignData($line)   {
        $this->constructDataStructure($line);
    } 
    public function synchronize()   {
        //Make sure dtArray is dumped to the line 
        if (is_null($this->dtArray)) return;
        $line = "";
        $count = 0;
        $indexArray = $this->getIndicesArray();
        foreach ($indexArray as $columnname => $colindex) {
            if (! is_null($colindex) && isset($this->dtArray[$colindex]))   {
                if ($count == 0) $line = $columnname;
                else $line .= ",".$columnname;
                $count++;
            }
        }
        $this->line = $line;
        return $this;
    }
    public function cloneMe() {
        $dt1 = new HeaderLine(HeaderLine::$__CLONE_MODE);
        $this->synchronize(); // GEt the most up-to-date line
        $dt1->assignData($this->getLine());
        return $dt1;
    }
}
class DataLine   {
    private $line;
    private $dtArray;
    private $headerLine;
    static $__CLONE_MODE = "__is_clone_mode__";
    public function getHeaderLine()    {
        return $this->headerLine;
    }
    public final static function createDataLine($headerLine1, $defaultValue="0") {
        if (is_null($headerLine1)) throw new Exception("Empty Header can not be processed");
        $dtArray1 = $headerLine1->getArray(); // We need same size as headerLine 
        $line = $defaultValue;
        for ($i=1; $i < sizeof($dtArray1); $i++) $line .= ",".$defaultValue;
        return (new DataLine($line, $headerLine1));
    }
    private function constructDataStructure($line, $headerLine)  {
        $line = str_replace("\n", "", str_replace("\r", "", $line));
        $line = trim($line);
        $this->dtArray = null;
        $this->dtArray = array();
        $lineArr = explode(",", $line);
        foreach ($lineArr as $dt)   {
            $dt = trim($dt);
            if ($dt == "---") $dt = "";
            $this->dtArray[sizeof($this->dtArray)] = $dt;
        }
        $this->line = $line;
        $this->headerLine = $headerLine;
    }
    public function join($commonHeaderLine1, $dataLine2)    {
        /* We Assume the CSVFile join function has submitted dataLine2 and this having the same key column 
         */
        if (is_null($commonHeaderLine1)) return null;
        //DataLine2 can be null
        //Index -- 0 is the primary key column 
        $dataLine1 = $this;
        $translationArray1 = $commonHeaderLine1->getTranslationArray();
        if (is_null($translationArray1)) return null;
        $headerArray1 = $commonHeaderLine1->getArray();
        $line = "";
        $count = 0;
        foreach ($headerArray1 as $header) {
            //Doing test 
            if (! isset($translationArray1[$header]))   {
                echo "\nHeader : $header \n";
                var_dump($translationArray1);
                die("\nSTOP");
            }
            //End Test
            $originalHeader = $translationArray1[$header];
            $val = "";
            if ($header == $originalHeader) {
                //This must be in the 1st DataLine or if in 2nd DataLine, then it does not exists in dataLine1 
                $tval = $dataLine1->getValueAtColumn($originalHeader); //Check in 1st line
                if (is_null($tval) && ! is_null($dataLine2)) $tval = $dataLine2->getValueAtColumn($originalHeader); //Check in Second line
                if (! is_null($tval)) $val = $tval;  //Just Assign
            } else {
                //This must be in the 2nd DataLine only
                if (! is_null($dataLine2)) {
                    $tval = $dataLine2->getValueAtColumn($originalHeader);
                    if (! is_null($tval)) $val = $tval;
                }
            }
            //$dataArray1[$header] = $val;
            if ($count == 0) $line = $val;
            else $line .= ",".$val;
            $count++;
        }
        return (new DataLine($line, $commonHeaderLine1));
    }
    public function getUpdatedDataLine($oldDataArray1, $oldHeaderLine1, $newHeaderLine1)    {
        $oldIndexArray1 = $oldHeaderLine1->getIndicesArray();
        $newIndexArray1 = $newHeaderLine1->getIndicesArray();
        $newDataArray1 = array();
        foreach ($newIndexArray1 as $colname => $index) {
            $val = "";
            if (isset($oldIndexArray1[$colname]) && isset($oldDataArray1[$oldIndexArray1[$colname]])) $val = $oldDataArray1[$oldIndexArray1[$colname]];
            $newDataArray1[sizeof($newDataArray1)] = $val;
        }
        //Constructing line
        $line = $newDataArray1[0];
        for ($i=1; $i < sizeof($newDataArray1); $i++)   {
            $line .= ",".$newDataArray1[$i];
        }
        return (new DataLine($line, $newHeaderLine1));
    }
    public function __construct($line, $headerLine)  {
        if ($line == DataLine::$__CLONE_MODE) return $this;
        $this->constructDataStructure($line, $headerLine);
    }
    public function getLine()   {
        return $this->line;
    }
    public function setLine($line)  {
        $this->constructDataStructure($line);
    }
    public function getArray()  {
        return $this->dtArray;
    }
    public function assignData($line, $headerLine)   {
        $this->constructDataStructure($line, $headerLine);
    } 
    public function synchronize()   {
        //Make sure dtArray is dumped to the line 
        if (is_null($this->dtArray)) return;
        $line = "";
        //We need to be in sync with index array
        $indexArray = $this->headerLine->getIndicesArray();
        $count = 0;
        foreach ($indexArray as $columnname => $colindex)   {
            $dt = ""; //Assume this is a newly column
            if (! is_null($colindex) && isset($this->dtArray[$colindex]))   {
                $dt = $this->dtArray[$colindex];
            } 
            if ($count == 0) $line = $dt;
            else $line .= ",".$dt;
            $count++;
        }
        $this->line = $line;
        return $this;
    }
    public function getValueAtColumn($header)   {
        if (is_null($this->headerLine)) return null;
        $col = $this->headerLine->getColumnIndexOf($header);
        if (is_null($col)) return null;
        if (! isset($this->dtArray[$col])) return null;
        return $this->dtArray[$col];
    }
    public function setValueAtColumn($header, $value)   {
        if (is_null($this->headerLine)) return;
        $col = $this->headerLine->getColumnIndexOf($header);
        if (is_null($col)) return;
        if (! isset($this->dtArray[$col])) return;
        $this->dtArray[$col] = $value;
    }
    public function cloneMe()   {
        $dt1 = new DataLine(DataLine::$__CLONE_MODE, null);
        $dt1->assignData($this->getLine(), $this->headerLine);
        return $dt1;
    }
    public function update($headerLine1)    {
        if (is_null($headerLine1)) return $this;
        //Aim of this method , is to make sure we have exactly the size we want , according to headerLine 
        $headerArray1 = $headerLine1->getArray();
        $count = 0;
        $line = "";
        foreach ($headerArray1 as $header)  {
            $val = "";
            $tval = $this->getValueAtColumn($header);
            if (! is_null($tval)) $val = $tval;
            if ($count == 0) $line = $val;
            else $line .= ",".$val;
            $count++;
        }
        return (new DataLine($line, $headerLine1));
    }
}
class CSVFile {
    private $filename;
    private $dataLines;
    private $headerLine;
    private $controlIndexArray; //Custom Made Primary Key
    private $column;
    static $__CLONE_MODE = "__is_clone_mode_";
    private $dataHolder;
    private static function correctWidthOfALabel($label, $size)    {
        $len = strlen($label);
        for ($i=$len; $i<$size; $i++) $label = " ".$label;
        return $label;
    }
    public function putData($key, $value)   {
        if (is_null($this->dataHolder)) $this->dataHolder = array();
        $this->dataHolder[$key] = $value;
    }
    public function getData($key)   {
        if (is_null($this->dataHolder)) return null;
        if (! isset($this->dataHolder[$key])) return null;
        return $this->dataHolder[$key];
    }
    public function renameHeader($oldHeader, $newHeader, $prefix = null)    {
        if (! is_null($this->headerLine)) $this->headerLine->renameHeader($oldHeader, $newHeader, $prefix);
    }
    public function usePreservedHeaderLine() {
        $this->headerLine->usePreservedDataArray();
    }
    public function constructDataStructure($filename, $column, $headerPrefix)   {
        if (! file_exists($filename)) die("File does not exists");
        $this->column = $column;
        $this->dataLines = null;
        $this->dataLines = array();
        $file1 = fopen($filename, "r") or die("Could not open file for reading");
        $linenumber = 0;
        while (($line = fgets($file1)) !== false)   {
            if ($linenumber == 0)   {
                $this->headerLine = new HeaderLine($line, $headerPrefix);
                if (! is_null($column)) $this->controlIndexArray = array();
            } else {
                $index = sizeof($this->dataLines);
                $dataLine1 = new DataLine($line, $this->headerLine);
                $this->dataLines[$index] = $dataLine1;
                //Working with controlIndexArray 
                if (! is_null($column)) {
                    $key = $dataLine1->getValueAtColumn($column);
                    //if (! is_null($key)) $this->controlIndexArray[$key] = $index; //Preserve Primary Key
                    if (! is_null($key))    {
                        if (! isset($this->controlIndexArray[$key])) $this->controlIndexArray[$key] = array();
                        //Now Append value on this key 
                        $this->controlIndexArray[$key][sizeof($this->controlIndexArray[$key])] = $index;
                    }
                }
            }
            $linenumber++;
        }
        fclose($file1);
        $this->filename = $filename;
    }
    public function assignData($filename, $dataLines, $headerLine)  {
        $this->filename = $filename;
        $this->dataLines = $dataLines;
        $this->headerLine = $headerLine;
        $this->controlIndexArray = null;
        if (! is_null($this->column))   {
            //controlIndexArray correction 
            $this->controlIndexArray = array();
            for ($i = 0; $i < sizeof($dataLines); $i++) {
                $dataLine1 = $dataLines[$i];
                $key = $dataLine1->getValueAtColumn($this->column);
                if (! is_null($key))    {
                    //$this->controlIndexArray[$key] = $i;
                    if (! isset($this->controlIndexArray[$key])) $this->controlIndexArray[$key] = array();
                    //Now Append value on this key
                    $this->controlIndexArray[$key][sizeof($this->controlIndexArray[$key])] = $i;
                }
            }
        }
        return $this;
    }
    public static function appendCSVFilesMemorySensitive($filename1, $filename2)    {
        //Make sure you do not have two copies of the CSVFiles Objects simultaneous
        $csvFile1 = new CSVFile($filename1);
        $headerLine1 = $csvFile1->getHeaderLine();
        $csvFile1 = null; 
        gc_collect_cycles();
        $csvFile1 = new CSVFile($filename2);
        $headerLine2 = $csvFile1->getHeaderLine();
        $csvFile1 = null;
        gc_collect_cycles();
        echo "Create Merged Header\n";
        $mergedHeaderLine1 = HeaderLine::getMergedHeaderLine($headerLine1, $headerLine2);
        if (is_null($mergedHeaderLine1)) return null;
        $dataLines = array();
        //Start with 1st file
        echo "Merge First File\n";
        $csvFile1 = new CSVFile($filename1);
        $dataLineSet1 = $csvFile1->getDataLines();
        foreach ($dataLineSet1 as $dataLine1)   {
            $dataLines[sizeof($dataLines)] = $dataLine1->getUpdatedDataLine($dataLine1->getArray(), $csvFile1->getHeaderLine(), $mergedHeaderLine1);
        }
        $csvFile1 = null;
        gc_collect_cycles();
        echo "Merge Second File\n";
        //Moving to 2nd file
        $csvFile1 = new CSVFile($filename2);
        $dataLineSet1 = $csvFile1->getDataLines();
        foreach ($dataLineSet1 as $dataLine1)   {
            $dataLines[sizeof($dataLines)] = $dataLine1->getUpdatedDataLine($dataLine1->getArray(), $csvFile1->getHeaderLine(), $mergedHeaderLine1);
        }
        $csvFile1 = null;
        gc_collect_cycles();
        echo "Create Merged file\n";
        //create a new CSVFile 
        $csvFile1 = new CSVFile(CSVFile::$__CLONE_MODE);
        $csvFile1->assignData(null, $dataLines, $mergedHeaderLine1);
        return $csvFile1;
    }
    public static function appendCSVFiles($csvFile1, $csvFile2) {
        if (is_null($csvFile1)) return $csvFile2;
        if (is_null($csvFile2)) return $csvFile1;
        //Merge HeaderLines 
        $mergedHeaderLine1 = HeaderLine::getMergedHeaderLine($csvFile1->getHeaderLine(), $csvFile2->getHeaderLine());
        if (is_null($mergedHeaderLine1)) return null;
        //Appending
        $dataLineSet1 = $csvFile1->getDataLines();
        $dataLineSet2 = $csvFile2->getDataLines();
        //
        $dataLines = array();
        //Append 1st Array
        foreach ($dataLineSet1 as $dataLine1)   {
            $dataLines[sizeof($dataLines)] = $dataLine1->getUpdatedDataLine($dataLine1->getArray(), $csvFile1->getHeaderLine(), $mergedHeaderLine1);
        }
        //Append 2nd Array
        foreach ($dataLineSet2 as $dataLine1)   {
            $dataLines[sizeof($dataLines)] = $dataLine1->getUpdatedDataLine($dataLine1->getArray(), $csvFile2->getHeaderLine(), $mergedHeaderLine1);
        }
        //create a new CSVFile 
        $newCSVFile1 = new CSVFile(CSVFile::$__CLONE_MODE);
        $newCSVFile1->assignData(null, $dataLines, $mergedHeaderLine1);
        return $newCSVFile1;
    }
    public function __construct($filename, $column = null, $headerPrefix = null)  {
        if ($filename == CSVFile::$__CLONE_MODE) return;
        $this->constructDataStructure($filename, $column, $headerPrefix);
    }
    public function getFilename()   {
        return $this->filename;
    }
    public function setFilename($filename)  {
        $this->filename = $filename;
    }
    public function getHeaderLine() { 
        return $this->headerLine;
    }
    public function setHeaderLine($headerLine1) {
        $this->headerLine = $headerLine1;
    }
    public function getDataLines()  {
        return $this->dataLines;
    }
    public function setDataLines($dataLines)    {
        $this->dataLines = $dataLines;
    }
    public function getControlIndexArray()  {
        return $this->controlIndexArray;
    }
    public function setControlIndexArray($controlIndexArray)    {
        $this->controlIndexArray = $controlIndexArray;
    }
    public function getColumn() {
        return $this->column;
    }
    public function setColumn($column)  {
        $this->column = $column;
    }
    public function removeColumnFromTheList($header)    {
        //We just Need to Assign the value of the header to null 
        if (is_null($header)) return null;
        $this->headerLine->setValueToIndexArray($header, null);
    }
    public function addNewColumnsInTheList($headerArray1)   {
        if (is_null($headerArray1)) return;
        $this->headerLine->addNewValueToIndexArray($headerArray1);
    }
    public function updateHeaders($headerArray) {
        $this->headerLine->update($headerArray);
    }
    public function update($headerLine1) {
        if (is_null($headerLine1)) return $this;
        $csvfile1 = new CSVFile(CSVFile::$__CLONE_MODE);
        //Restore filename 
        $csvfile1->setFilename($this->filename);
        $csvfile1->setControlIndexArray($this->controlIndexArray);
        //column we need to verify with the headerLine1 
        if (! is_null($headerLine1->isColumnIndexAvailable($this->column))) $csvfile1->setColumn($this->column);
        //We need to set the headerLine 
        $csvfile1->setHeaderLine($headerLine1);
        $this->headerLine = $headerLine1;
        $dataLines = array();
        foreach ($this->dataLines as $dataLine1)    {
            $dataLine1 = $dataLine1->update($headerLine1);
            $dataLines[sizeof($dataLines)] = $dataLine1;
        }
        //Update Also the current object 
        $this->dataLines = $dataLines;
        $csvfile1->setDataLines($dataLines);
        return $csvfile1;
    }
    public function getDataLine($primaryValue, $index = 0)  {
        if (is_null($this->controlIndexArray)) return null;
        if (! isset($this->controlIndexArray[$primaryValue])) return null; //Does not exists
        $dataLine1 = null;
        if (! isset($this->controlIndexArray[$primaryValue][$index])) 
            $index = sizeof($this->controlIndexArray[$primaryValue]) - 1;
        if (! isset($this->dataLines[$this->controlIndexArray[$primaryValue][$index]])) return null;
        $dataLine1 = $this->dataLines[$this->controlIndexArray[$primaryValue][$index]];
        return $dataLine1;
    }
    public function getSelectedDataLines($primaryValue) {
        if (is_null($this->controlIndexArray)) return null;
        if (! isset($this->controlIndexArray[$primaryValue])) return null;
        $dataLines = array();
        foreach ($this->controlIndexArray[$primaryValue] as $index => $position)    {
            if (isset($this->dataLines[$position])) {
                $dataLines[sizeof($dataLines)] = $this->dataLines[$position];
            }
        }
        if (sizeof($dataLines) == 0) $dataLines = null;
        return $dataLines;
    }
    public function join($csvfile2, $index = 0) {
        if (is_null($csvfile2)) return $this;
        $csvfile1 = $this;
        if (is_null($csvfile1->getColumn())) throw new Exception("CSVFile.join : Column were not set in the first file");
        if (is_null($csvfile2->getColumn())) throw new Exception("CSVFile.join : Column were not set in the second file");
        $commonHeaderLine1 = $csvfile1->getHeaderLine()->join($csvfile2->getHeaderLine(), $csvfile1->getColumn(), $csvfile2->getColumn(), $index);
        if (is_null($commonHeaderLine1)) throw new Exception("CSVFile.join : Result to Empty or Null Header");
        //We need to join dataLine2 into dataLine1 , the rule is dataLine1 all rows will have to be present, dataLine2 not necessary
        //Use dataLine1 search matched key into dataLine2 
        $commonDataLines = array();
        $dataLines1 = $csvfile1->getDataLines();
        $length = sizeof($dataLines1);
        $count = 0;
        $label = $count.".00000000%";
        $label = self::correctWidthOfALabel($label, 16);
        echo "\n\r".$label;
        foreach ($dataLines1 as $dataLine1) {
            $keyValue = trim($dataLine1->getValueAtColumn($csvfile1->getColumn()));
            if (is_null($keyValue)) {
                echo "?";
                continue;
            }
            //Now Look for corresponding dataLine2 
            $dataLine2 = $csvfile2->getDataLine($keyValue, 0); //Not can be null too
            //join now 
            $commonDataLine1 = $dataLine1->join($commonHeaderLine1, $dataLine2);
            if (is_null($commonDataLine1)) throw new Exception("CSVFile.join : Result to Empty or Null Data");
            //Save in Array 
            $commonDataLines[sizeof($commonDataLines)] = $commonDataLine1;
            $count++;
            //Display Percentage
            $label = round(($count * 100)/ $length, 8);
            $label = $label."%";
            $label = self::correctWidthOfALabel($label, 16);
            echo "\r".$label;
        }
        //Now what do we do with this Object?
        $csvfile1 = new CSVFile(CSVFile::$__CLONE_MODE);
        //Restore basic things 
        $csvfile1->setFilename($this->filename);
        $csvfile1->setControlIndexArray($this->controlIndexArray);
        if (! is_null($commonHeaderLine1->isColumnIndexAvailable($this->column))) $csvfile1->setColumn($this->column);
        $this->headerLine = $commonHeaderLine1;
        $csvfile1->setHeaderLine($commonHeaderLine1);
        $this->dataLines = $commonDataLines;
        gc_collect_cycles();
        $csvfile1->setDataLines($commonDataLines);
        return $csvfile1;
    }
    public function replace($headerArray1, $lookupTable1, $replaceColumn)  {
        //Note :: The lookupTable1 has a findColumn as a key 
        $dataLines = $this->dataLines;
        $length = sizeof($dataLines);
        $count = 0;
        echo "\r".Display::progress($count, $length, 6, 16);
        foreach ($dataLines as $dataLine1)  {
            //Now replace each header 
            foreach ($headerArray1 as $header)  {
                //Extracting value
                $val = $dataLine1->getValueAtColumn($header);
                //Get this record from the lookupTable 
                $tempDataLine1 = $lookupTable1->getDataLine($val, 0);
                if (is_null($tempDataLine1)) continue;
                //Now the value to be replaced
                $val = $tempDataLine1->getValueAtColumn($replaceColumn);
                if (is_null($val)) continue;
                //Now do the actual replacement 
                //if there are quotes we need to remove 
                $val = trim(str_replace("\"", "", $val));
                $dataLine1->setValueAtColumn($header, $val);
            }
            $count++;
            echo "\r".Display::progress($count, $length, 6, 16);
        }
        return $count;
    }
    public function save()  {
       //Saving Mode 
        $fout1 = fopen($this->filename, "w") or die("Could not open file for writing");
        //Writing Header
        $headerLine1 = $this->headerLine->synchronize();
        $lineToWrite = $headerLine1->getLine();
        $lineToWrite .= "\n";
        fwrite($fout1, $lineToWrite) or die("Could not write headers");
        //Now Writing Data
        if (is_null($this->dataLines)) die("Empty data");
        $count = 1;
        foreach ($this->dataLines as $dataLine1)    {
            $count++;
            $dataLine1 = $dataLine1->synchronize();
            $lineToWrite = $dataLine1->getLine();
            $lineToWrite .= "\n";
            fwrite($fout1, $lineToWrite) or die("Could not write data at line $count");
        }
        fclose($fout1);
    }
}
?>
