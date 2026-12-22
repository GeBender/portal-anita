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

Requirer::file("Core.vo.sql.Sql");
Requirer::file("Core.vo.ResultSet");

class Update extends Sql
{

    public $fields = array();

    public $table;

    public $conditions = array();

    public $affected;


    public function __construct($model, $options)
    {
        $this->model = $model;
        $this->setTable($model->table);

        if (isset($options['fields']) === true) {
            $this->setFields($options['fields']);
        }

        if (isset($options['table']) === true) {
            $this->setTable($options['table']);
        }

        if (isset($options['conditions']) === true) {
            $this->setConditions($options['conditions']);
        }

        if (isset($options['debug']) === true) {
            $this->debug();
        }

        if (isset($options['mock']) === true) {
            $this->mock();
        }

        parent::__construct();

    }


    public function run()
    {
        $this->defineSQL();

        if ($this->mock === false) {
            $this->affected = DB::update($this->command, $this->bindValues);
        }

        return $this->affected;

    }


    public function getResult()
    {
        return $this->affected;

    }


    public function setTable($table)
    {
        $this->table = $table;

    }


    public function setField($field)
    {
        unset($this->fields);
        $this->fields = array($field);

    }


    public function setFields($fields)
    {
        unset($this->fields);
        $this->fields = $fields;

    }


    public function addField($field)
    {
        $this->fields[] = $field;

    }


    public function addFields($fields)
    {
        $this->fields = array_merge($this->fields, $fields);

    }


    public function setCondition($condition)
    {
        unset($this->conditions);
        $this->conditions = array($condition);

    }


    public function setConditions($conditions)
    {
        unset($this->conditions);
        $this->conditions = $conditions;

    }


    public function addCondition($condition)
    {
        $this->conditions[] = $condition;

    }


    public function addConditions($conditions)
    {
        $this->conditions = array_merge($this->conditions, $conditions);

    }


    public function defineSQL()
    {
        (count($this->fields) > 0) ? $fields = implode(", ", $this->fields) : $fields = "*";

        $this->command = "UPDATE ".$this->table."
                             SET ".$fields."
                                WHERE 1=1 ";
        (count($this->conditions) > 0) ? $this->command .= " AND (".implode(") AND (", $this->conditions).") " : false;

        if ($this->debug === true) {
            $this->prepareSql();
            dbg($this->command);
        }

    }


}
