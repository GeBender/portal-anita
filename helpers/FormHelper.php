<?php
Requirer::file('Core.Helper');

class FormHelper extends Helper
{

    /**
     * @param Array $values
     * @param Array $attr
     * @param Bool $useKeys
     */
    public $values = array();

    public $selecteds = array();

    public $attr = array();

    public $ignoreValues = false;

    public $empty = false;


    public function Select($attr)
    {
        if (isset($attr["values"]) === true) {
            $this->values = $attr["values"];
            unset($attr["values"]);
        }

        if (isset($attr["selecteds"]) === true) {
            $this->selecteds = $attr["selecteds"];
            unset($attr["selecteds"]);
        }

        if (isset($attr["ignoreValues"]) === true) {
            $this->ignoreValues = $attr["ignoreValues"];
            unset($attr["ignoreValues"]);
        }

        if (isset($attr["empty"]) === true) {
            $this->empty = $attr["empty"];
            unset($attr["empty"]);
        }

        $return = "";
        $return = "<select {$this->returnStrAttrs($attr)}>";
        if ($this->empty !== false) {
            $return .= "<option value=''>{$this->empty}</option>";
        }

        $return .= $this->selectOptions($this->values);

        $return .= "</select>";
        return $return;

    }


    public function selectOptions($values)
    {
        $return = '';
        $groups = false;
        foreach ($values as $k => $v) {
            if (is_array($v) === true) {
                if (isset($groups) === true) {
                    $return .= "</optgroup>";
                }

                $groups = true;
                $return .= "<optgroup label='{$k}'>";
                $return .= $this->selectOptions($v);
            } else {
                ($this->ignoreValues === false) ? $value = "value='{$k}'" : $value = false;
                ($this->isSelected($k, $v) === true) ? $selected = "selected" : $selected = false;
                $return .= "<option {$value} {$selected}>{$v}</option>";
            }
        }

        return $return;

    }


    public function isSelected($k=array(), $v=false)
    {
        if (in_array($k, $this->selecteds) === true) {
            return true;
        } else if (in_array($v, $this->selecteds) === true) {
            return true;
        } else {
            return false;
        }

    }


    public function wasPosted($id)
    {
        if (isset($_POST["formId"]) === true) {
            if ($_POST["formId"] === $id) {
                return true;
            }
        }

        return false;

    }


}
