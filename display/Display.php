<?php 
class Display   {
    public final static function correctWidthOfALabel($label, $size)    {
        $len = strlen($label);
        for ($i=$len; $i<$size; $i++) $label = " ".$label;
        return $label;
    }
    public final static function progress($index, $total, $precision, $width)   {
        //$index -- current index
        //$total --- last index
        //precision -- decimal precision
        //width -- total width , must be 4 above precision
        if ($precision < 0) $precision = 0;
        if ($width - $precision < 4) $width = $precision + 4;
        if ($total == 0) return 0;
        $label = round(($index * 100) / $total, $precision);
        $label .= "%";
        return Display::correctWidthOfALabel($label, $width);
    }
}
?>