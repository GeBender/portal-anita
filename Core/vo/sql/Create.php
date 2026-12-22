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

class Create extends Sql
{

    public $fields = array();

    public $values = array();

    public $table;

    public $affected;


    /**
     * Inicia
     *
     * @param Model $model
     * @param array $options
     */
    public function __construct($model, $options)
    {
        $this->model = $model;
        $this->setTable($model->table);

        if (isset($options['fields']) === true) {
            $this->setFields($options['fields']);
        }

        if (isset($options['values']) === true) {
            $this->setValues($options['values']);
        }

        if (isset($options['debug']) === true) {
            $this->debug();
        }

        if (isset($options['mock']) === true) {
            $this->mock();
        }

        parent::__construct();

    }


    public function run($banco=false)
    {
        $this->defineSQL();

        if ($this->mock === false) {
            $this->affected = DB::insert($this->command, array(), $banco);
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


    public function setValue($value)
    {
        unset($this->values);
        $this->values = array($value);

    }


    public function setValues($values)
    {
        unset($this->values);
        $this->values = $values;

    }


    public function addValue($value)
    {
        $this->values[] = $value;

    }


    public function addValues($values)
    {
        $this->values = array_merge($this->values, $values);

    }


    public function defineSQL()
    {
        (count($this->fields) > 0) ? $fields = implode(", ", $this->fields) : $fields = "*";

        $this->command = 'INSERT INTO  ' . $this->table . ' ( ' . implode(', ', $this->fields) . ' ) VALUES ( \'' . implode('\',\'', $this->values) . '\' )';
        if ($this->debug === true) {
            $this->prepareSql();
        }

    }


}
