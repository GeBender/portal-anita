<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework.
 *
 * PHP version 5.4.12
 *
 * @category  Helpers
 * @package   SQL
 * @author    Ge Bender <gesianbender@gmail.com>
 * @copyright 2014 - Cupcake Project
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 * @version   GIT: <git_id>
 * @link      http://cupcakephp.com.br
 */

Requirer::file('Core.Helper');
Requirer::file('Core.vo.sql.Select');
Requirer::file('Core.vo.sql.Update');
Requirer::file('Core.vo.sql.Create');
Requirer::file('Core.vo.sql.Delete');

class SqlHelper extends Helper
{

    public $select = array();


    public function inteiro($v)
    {
        return str_replace("_", "", NoInjection::sql($v));

    }


    public function unixDate($v)
    {
        $v = explode("-", NoInjection::sql($v));
        return mktime(null, null, null, $v[1], $v[2], $v[0]);

    }


    public function options($v)
    {
        foreach ($v as $k => $row) {
            $v[$k] = NoInjection::sql($row);
        }

        if (count($v) > 1) {
            $v = implode("','", $v);

            return " IN ('{$v}')";
        } else {
            return "= '".NoInjection::sql($v[0])."'";
        }

    }


    public function bool($v)
    {
        ((bool) $v === true) ? $v = "=1" : $v = "(IS NULL)";
        return $v;

    }


    public function toFloat($v)
    {
        $v = str_replace(".", "", $v);
        $v = str_replace(",", ".", $v);

        return $v;

    }


}
