<?php 
class EventDate {
    //Format of Date 2001-01-23
    public static $dateFormat = "/^\d{4}-\d{2}-\d{2}$/"; 
    public static $dateAndTimeFormat = "/^\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}:\d{2}$/";
    public static function getCurrentDate() {
        date_default_timezone_set("Africa/Dar_es_Salaam");
        return date("Y-m-d"); //ie 2011-09-23
    }
    public final static function convertDateTimeToDateOnly($time)  {
        //Input format is yyyy-mm-dd hh:mm:ss
         //Output format is yyyy-mm-dd
         $time = str_replace(" ", "%", $time);
         $timeArr = explode("%", $time);
         return $timeArr[0]; 
     }
    public static function formatDate($dt)  {
        //put in format yyyy-mm-dd 
        $formattedDate = null;
        try {
            $formattedDate = (new DateAndTime($dt))->getDateString();
        } catch (Exception $e)  {

        }
        return $formattedDate;
    }
    public static function getEventDate($eventDateArray1, $eventDateLimits, $dataLine1, $prefix = null)   {
        /*
        eventDateArray1 : Containes rules 
            eventDateArray1[i]['column'] = "colname"; the lower index 'i' get the priority
        eventDateLimits : Contains allowable date ranges
            $eventDateLimits['lower-limit'] = "2001-01-13";
            $eventDateLimits['upper-limit'] = "2009-12-31"
            $eventDateLimits['default-date'] = "2017-01-01"

        RETURN: eventDate , might be null , but this is very rarely
        */
        if (is_null($dataLine1)) throw new Exception("Event Date, Empty or null dataLine submitted");
        //Step 1: Initialize the variables 
        $eventDate = self::getCurrentDate();
        $lowerLimit = null;
        $upperLimit = null;
        $defaultDate = null;
        if (! is_null($eventDateLimits))    {
            if (isset($eventDateLimits['lower-limit'])) $lowerLimit = $eventDateLimits['lower-limit'];
            if (isset($eventDateLimits['upper-limit'])) $upperLimit = $eventDateLimits['upper-limit'];
            if (isset($eventDateLimits['default-date'])) {
                $defaultDate = $eventDateLimits['default-date'];
                $eventDate = $defaultDate;
            }
        }
        if (is_null($eventDateArray1)) return $eventDate;
        //Step 2: Working with eventDateArray1 
        foreach ($eventDateArray1 as $eventDateBlock1)  {
            if (! isset($eventDateBlock1['column'])) continue;
            $column = $eventDateBlock1['column'];
            //Note : prefix can be null
            $column = HeaderLine::getCorrectHeader(null, $column, $prefix);
            //Already got column name in dataLine1 
            $tEventDate = $dataLine1->getValueAtColumn($column);
            if (is_null($tEventDate)) continue; //This means does not exists
            //Now we need to make sure tEventDate aligns with the allowable format 
            $tEventDate = self::formatDate($tEventDate);
            if (is_null($tEventDate)) continue;
            //Now we need to check the range if alligns 
            if ((is_null($lowerLimit) || ($tEventDate > $lowerLimit)) && (is_null($upperLimit) || ($tEventDate < $upperLimit)))   {
                //Need to update and break this loop
                $eventDate = $tEventDate;
                break;
            }
        } 
        return $eventDate;
    }
}
?>