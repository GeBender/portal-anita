<?php

class Helper
{


    public function returnStrAttrs($attr)
    {
        $strAttr = '';
        foreach ($attr as $k => $v) {
            $strAttr .= $k . "='".$v."'";
        }

        return $strAttr;

    }


    public function separaAttr($attr, $value)
    {
        if (isset($attr[$value]) === true) {
            $retorna = $attr[$value];
            unset($attr[$value]);
        } else {
            return false;
        }

    }


}
