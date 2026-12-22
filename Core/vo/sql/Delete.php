<?php
Requirer::file("Core.vo.sql.Sql");
Requirer::file("Core.vo.ResultSet");

class DvlopDelete extends Sql
{

    public $tables = array();

    public $joins = array();

    public $conditions = array();


    public function __construct($model)
    {
        $this->model = $model;
        $this->addTable($model->table, $model->name);
        $this->ResultSet = new ResultSet();
        $this->ResultSet->configModel($model);

        parent::__construct();

    }


    public function run()
    {
        $this->defineDelete();
        $this->ResultSet->setResult(DB::delete($this->command, $this->bindValues, $this->model->db));

        return $this->ResultSet;

    }


    public function getResult()
    {
        return $this->resultSet;

    }


    public function addJoins($joins)
    {
        $this->joins = array_merge($this->joins, $joins);

    }


    public function addConditions($conditions, $bindValues = array())
    {
        $this->conditions = array_merge($this->conditions, $conditions);
        $this->addBindValues($bindValues);

    }


    public function addCondition($condition, $bindValue = array())
    {
        $this->conditions[] = $condition;
        $this->addBindValues($bindValue);

    }


    public function setCondition($condition, $bindValue = array())
    {
        $this->conditions = array();
        $this->addCondition($condition, $bindValue);

    }


    public function setConditions($conditions, $bindValues = array())
    {
        $this->conditions = array();
        $this->addConditions($conditions, $bindValues);

    }


    public function addTable($table, $label)
    {
        $this->tables[$label] = $table;

    }


    public function defineDelete()
    {
        $tables = $this->joinTables();

        $this->command = "DELETE FROM " . implode(", ", $tables) . "
                                WHERE 1=1 ";
        (count($this->conditions) > 0) ? $this->command .= " AND (" . implode(") AND (", $this->conditions) . ") " : false;

        if ($this->debug === true) {
            $this->prepareSql();
            dbg($this->command, false, 3);
        }

    }


    public function joinTables()
    {
        foreach ($this->tables as $k => $v) {
            $tables[$k] = $v;
            if (isset($this->joins[$k]) === true) {
                $tables[$k] .= $this->joinJoins($k, $this->joins[$k]);
            }
        }

        return $tables;

    }


    public function joinJoins($table, $joins)
    {
        $return = '';

        foreach ($joins as $k => $join) {
            (isset($join["FK"]) === true) ? $FK = $join["FK"] : $FK = $table . "." . $join["PK"];
            (isset($join["conditions"]) === true) ? $conditions = " " . $join["conditions"] : false;
            (isset($join["type"]) === true) ? $type = " " . $join["type"] : false;

            $return .= $type . " JOIN " . $join["T"] . " AS " . $k . " ON " . $k . "." . $join["PK"] . "=" . $FK . $conditions;
        }

        return $return;

    }


}
