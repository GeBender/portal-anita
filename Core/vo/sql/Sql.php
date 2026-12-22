<?php

/**
 * CupcakePHP : Rapid and Tast Development Framework.
 *
 * PHP version 5.4.12
 *
 * @category  SQLs
 * @package   Core
 * @author    Ge Bender <gesianbender@gmail.com>
 * @copyright 2014 - Cupcake Project
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 * @version   GIT: <git_id>
 * @link      http://cupcakephp.com.br
 */
class Sql
{

    public $Helper;

    public $command;

    public $ResultSet;

    public $model;

    public $bindValues = array();

    public $debug = false;

    public $mock = false;


    public function __construct()
    {
        $this->Helper = Cupcake::usesHelper("Sql");

    }


    public function debug()
    {
        $this->debug = true;

    }


    public function undebug()
    {
        $this->debug = false;

    }


    public function mock()
    {
        $this->mock = true;

    }


    public function unmock()
    {
        $this->mock = false;

    }


    public function setBindValue($bindValue)
    {
        $this->setBindValues($bindValue);

    }


    public function setBindValues($bindValues)
    {
        $this->bindValues = $bindValues;

    }


    public function addBindValue($bindValue)
    {
        $this->addBindValues($bindValue);

    }


    public function addBindValues($bindValues)
    {
        $this->bindValues = array_merge($this->bindValues, $bindValues);

    }


    public function prepareSql()
    {
        foreach ($this->bindValues as $bind => $value) {
            $this->command = str_replace($bind, "'" . $value . "'", $this->command);
        }

    }


    public function getPK()
    {
        return $this->model->PK;

    }


}
