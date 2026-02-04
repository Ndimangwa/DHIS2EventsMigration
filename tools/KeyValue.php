<?php 
class KeyValue  {
    private $dataArray1;
    public function __construct()   {
        $this->dataArray1 = array();
    }
    public function put($key, $value)   {
        $this->dataArray1[$key] = $value;
    }
    public function get($key)   {
        if (! isset($this->dataArray1[$key])) return null;
        return $this->dataArray1[$key];
    }
    public function isAvailable($value) {
        $isAvailable = false;
        foreach ($this->dataArray1 as $dt)  {
            if ($dt == $value)  {
                $isAvailable = true;
                break;
            }
        }
        return $isAvailable;
    }
    public function getArray()  {
        return $this->dataArray1;
    }
    public function debug() {
        foreach ($this->dataArray1 as $key => $value)   {
            echo " [ $key ] ==> $value \n";
        }
    }
}
?>