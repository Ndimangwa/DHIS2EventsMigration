<?php 
class DateAndTime   {
    static $dateFormat1 = "\d{4}-\d{2}-\d{2}";
    static $dateFormat2 = "\d{1,2}\/\d{1,2}\/\d{4}";
    static $timeFormat1 = "\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}:\d{2}";
    private $day;
    private $month;
    private $year;
    private $hour;
    private $minute;
    private $second;
    public function getDay()    { return $this->day; }
    public function getMonth()  { return $this->month; }
    public function getYear()   { return $this->year; }
    public function getHour()   { return $this->hour; }
    public function getMinute() { return $this->minute; }
    public function getSecond() { return $this->second; }
    private static function getDateFormats()   {
        return array(self::$dateFormat1, self::$dateFormat2);
    }
    private static function getTimeFormats()   {
        return array(self::$timeFormat1);
    }
    private static function correctWidth($val, $width) {
        $val = "".$val;
        for ($i=strlen($val); $i < $width; $i++) $val = "0".$val;
        return $val;
    }
    public static function isDate($str1)    {
        $isdate = false;
        foreach (self::getDateFormats() as $format1)    {
            $format1 = "/^".$format1."$/";
            $isdate = $isdate || (preg_match($format1, $str1) === 1);
            if ($isdate) break;
        }
        return $isdate;
    }
    public static function isTime($str1)    {
        $istime = false;
        foreach (self::getTimeFormats() as $format1)    {
            $format1 = "/^".$format1."$/";
            $istime = $istime || (preg_match($format1, $str1) === 1);
            if ($istime) break;
        }
        return $istime;
    }
    public function getDateString() {
        //return 2019-05-21
        $dtString1 = DateAndTime::correctWidth($this->year, 4);
        $dtString1 .= "-".DateAndTime::correctWidth($this->month, 2);
        $dtString1 .= "-".DateAndTime::correctWidth($this->day, 2);
        return $dtString1;
    }
    private function processDateFormat1($format1)   {
        //2019-05-21
        $dtArray1 = explode("-", $format1);
        if (sizeof($dtArray1) != 3) throw new Exception("[ DateAndTime , format = 1] , $format1 error in format");
        $this->year = $dtArray1[0];
        $this->month = $dtArray1[1];
        $this->day = $dtArray1[2];
    }
    private function processDateFormat2($format1)   {
        //20/05/2019 or 21/9/2017 or 7/11/2018
        $dtArray1 = explode("/", $format1);
        if (sizeof($dtArray1) != 3) throw new Exception("[ DateAndTime, format = 2 ], $format1 error in format");
        $this->year = $dtArray1[2];
        $this->month = $dtArray1[1];
        $this->day = $dtArray1[0];
    }
    private function processTimeFormat1($format1)   {
        //2019-11-23 59:59:01
        $format1 = str_replace(" ", "%", $format1);
        $dtArray1 = explode("%", $format1);
        if (sizeof($dtArray1) != 2) throw new Exception("[ DateAndTime , format [dt] ], $format1 error in format");
        $this->processDateFormat1($dtArray1[0]);
        $dtArray1 = explode(":", $dtArray1[1]);
        if (sizeof($dtArray1) != 3) throw new Exception("[ DateAndTime , format [dt:2 ], $format1 error in format");
        $this->hour = $dtArray1[0];
        $this->minute = $dtArray1[1];
        $this->second = $dtArray1[2];
    }
    public function __construct($dtString1) {
        if (! (DateAndTime::isDate($dtString1) || DateAndTime::isTime($dtString1))) throw new Exception("[ DateAndTime ], $dtString1 invalid Date or Time format");
        $this->hour = 0;
        $this->minute = 0;
        $this->second = 0;
        if (preg_match('/^'.DateAndTime::$dateFormat1.'$/', $dtString1) === 1)   {
            $this->processDateFormat1($dtString1);
        } else if (preg_match('/^'.DateAndTime::$dateFormat2.'$/', $dtString1) === 1)   {
            $this->processDateFormat2($dtString1);
        } else if (preg_match('/^'.DateAndTime::$timeFormat1.'$/', $dtString1) === 1)   {
            $this->processTimeFormat1($dtString1);
        } else {
            throw new Exception("[ DateAndTime ], $dtString1 Could not make DateAndTime Object");
        }
    }
}
?>