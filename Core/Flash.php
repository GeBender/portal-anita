<?php

class Flash
{


    public static function setAlert($msg)
    {
        $_SESSION["FlashMessages"]["alert"] = $msg;

    }


    public static function alert()
    {
        if (isset($_SESSION["FlashMessages"]["alert"]) === true) {
            echo "<script>\$(document).ready(function() { CupcakeAlert('{$_SESSION["FlashMessages"]["alert"]}'); }); </script>";
             unset($_SESSION["FlashMessages"]["alert"]);
        }

    }


}
