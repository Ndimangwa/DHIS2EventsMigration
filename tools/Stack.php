<?php 
class Stack {
    public function getElements()   {
        if ($this->top == 0) return null;
        $dataArray1 = array();
        for ($i = ($this->top - 1); $i >= 0; $i--)  {
            $dataArray1[sizeof($dataArray1)] = $this->dataArray1[$i];
        }
        return $dataArray1;
    }
    private $dataArray1;
    private $top; //Alway point to the next availale location
    public function __construct()   {
        $this->dataArray1 = array();
        $this->top = 0;
    }
    public function push($obj1) {
        $this->dataArray1[$this->top] = $obj1;
        $this->top++;
    }
    public function pop()   {
        if ($this->top == 0) throw new Exception("Stack: Empty Stack");
        $this->top--;
        return $this->dataArray1[$this->top];
    }
    public function viewTop()   {
        if ($this->top == 0) throw new Exception("Stack: Empty Stack");
        return $this->dataArray1[$this->top - 1];
    }
    //We assume we have an object which support debug
    public function debug()  {
        if ($this->top == 0) throw new Exception("Stack: Empty Stack");
        for ($i = ($this->top - 1); $i >= 0; $i--)  {
            $obj1 = $this->dataArray1[$i];
            if (is_object($obj1)) {
                echo "++\n"; $obj1->debug();
            }
        }
    }
    //We assume we have normal values 
    public function getHashKey()    {
        if ($this->top == 0) throw new Exception("Stack: Empty Stack");
        $hashKey = "";
        for ($i = ($this->top - 1); $i >= 0; $i--)  {
            $obj1 = $this->dataArray1[$i];
            if (! is_object($obj1)) {
                $hashKey .= $obj1;
            }
        }
        if ($hashKey == "") $hashKey = null;
        //$hashKey = md5($hashKey);
        return $hashKey;
    }
}
?>