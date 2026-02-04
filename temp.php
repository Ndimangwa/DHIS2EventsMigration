<?php 
class Father {
    public function showMe()    {
        echo "\nIt is me your Father\n";
    }
}
class Child extends Father {
    public function doFavour()  {}
    public function showMe()    {
        echo "\nI have my own space now\n";
    }
}
$child1 = new Child();
$child1->showMe();
?>