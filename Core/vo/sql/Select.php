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

class Select extends Sql
{

    public $fields = array();

    public $tables = array();

    public $joins = array();

    public $conditions = array();

    public $options = array();

    public $countField = "*";

    public $paginate = false;

    public $cache = false;


    /**
     * Seta valores basicos do select, baseado no model
     *
     * @param Model $model
     * @param array $attrs
     */
    public function __construct($model, $attrs=array())
    {
        $this->model = $model;
        $this->addModelFields();
        $this->addRelationship('belongsTo', $this->getRecursivityUp());
        $this->addRelationship('hasOne', $this->getRecursivityDown());
        $this->addTable($model->table, $model->name, $model->forceIndex);
        $this->addAttrs($attrs);
        $this->ResultSet = new ResultSet();
        $this->ResultSet->configModel($model);

        parent::__construct();

    }


    /**
     * Adiciona atributos direto pelo construct, todos
     *
     * @param array $attrs
     */
    public function addAttrs($attrs)
    {
        if (isset($attrs['clear']) === true) {
            $this->fields = array();
            $this->joins = array();
            $this->tables = array();
        }

        if (isset($attrs['fields']) === true) {
            $this->addFields($attrs['fields']);
        }

        if (isset($attrs['tables']) === true) {
            $this->addTables($attrs['tables']);
        }

        if (isset($attrs['table']) === true) {
            $this->tables[$attrs['table']] = $attrs['table'];
        }

        if (isset($attrs['joins']) === true) {
            $this->addJoins($attrs['joins']);
        }

        if (isset($attrs['conditions']) === true) {
            $this->addConditions($attrs['conditions']);
        }

        if (isset($attrs['options']) === true) {
            $this->addOptions($attrs['options']);
        }

        if (isset($attrs['debug']) === true) {
            $this->debug();
        }

        if (isset($attrs['cache']) === true) {
            $this->cache = true;
        }

        if (isset($attrs['paginate']) === true) {
            $this->paginate = $attrs['paginate'];
        }

    }


    /**
     * Adiciona os campos do Model
     */
    public function addModelFields()
    {
        foreach ($this->model->fields as $label => $field) {
            $this->addField($field, $label);
        }

    }


    /**
     * Adiciona dinamicamente os belongsTo do model
     *
     * @param string $type
     * @param int $recursivity
     */
    public function addRelationship($type, $recursivity)
    {
        if ($recursivity > 0) {
            $joins = array();
            foreach ($this->model->$type as $k => $relationship) {
                $joins[$k] = $relationship;
            }

            $joins = $this->addRecursiveRelationship($joins, $recursivity);
            $this->addJoins($joins);
        }

    }


    /**
     * Adiciona configuracoes de belongsTo recursivamente
     *
     * @param array $joins
     * @param int $recursivity
     *
     * @return array
     */
    public function addRecursiveRelationship($joins, $recursivity)
    {
        for ($recursivity; $recursivity > 1; $recursivity--) {
            foreach ($joins as $k => $join) {
                $model = Cupcake::usesModel($k);
                $joins = $this->addRecursiveRelationship(array_merge($joins, $model->belongsTo), ($recursivity - 1));
            }
        }

        return $joins;

    }


    /**
     * Retorna recursividade acima, seja do conf ou do model
     */
    public function getRecursivityUp()
    {
        if ($this->model->recursivityUp !== false) {
            return $this->model->recursivityUp;
        }

        return Cupcake::$conf['recursivityUp'];

    }


    /**
     * Retorna recursividade acima, seja do conf ou do model
     */
    public function getRecursivityDown()
    {
        if ($this->model->recursivityDown !== false) {
            return $this->model->recursivityDown;
        }

        return Cupcake::$conf['recursivityDown'];

    }


    public function paginate()
    {
        (isset($total["agrupados"]) === true) ? $this->ResultSet->agrupador = $total["agrupados"] : $this->ResultSet->agrupador = false;

        $this->paginate = true;
        $this->run();
        $this->ResultSet->total = DB::rowCount($this->model->db);

        return $this->ResultSet;

    }


    public function find()
    {
        $result = $this->listAll();
        if (isset($result->result[0]) === true) {
            return $result->result[0];
        }

    }


    public function listAll()
    {
        $this->paginate = false;
        $this->run();
        $this->ResultSet->total = count($this->ResultSet->result);

        return $this->ResultSet;

    }


    /**
     * Retorna apenas o primeiro registro
     */
    public function first()
    {
        $this->paginate = false;
        $this->run();
        $this->ResultSet->total = count($this->ResultSet->result);

        return (isset($this->ResultSet->result[0]) === true) ? $this->ResultSet->result[0] : false;

    }


    public function run()
    {
        $this->defineSelect();
        $this->ResultSet->setResult(DB::restore($this->command, $this->bindValues, $this->model->db));

        return $this->ResultSet;

    }


    public function getResult()
    {
        return $this->resultSet;

    }


    public function getPaginas()
    {
        return ceil($this->total / $this->pageSize);

    }


    /**
     * @param Array $field
     */
    public function setField($field)
    {
        $this->fields = array(
                $field
        );

    }


    public function setFields($fields)
    {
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


    /**
     * Adiciona os joins
     *
     * @param array $joins
     */
    public function addJoins($joins)
    {
        foreach ($joins as $k => $join) {
            if (is_int($k) === true) {
                $k = $join;
            }

            if (isset($join['PK']) === false) {
                $model = $this->getJoinModel($k, $join);
                $join = $this->validaJoin($model, $join);
            }

            $this->joins[$k] = $join;
            $this->addJoinFields($join);
        }

    }


    /**
     * Retorna a classe model do join
     *
     * @param string $k
     * @param array $join
     *
     * @return Model
     */
    public function getJoinModel($k, $join)
    {
        if (is_array($join) === true) {
            return Cupcake::usesModel($k);
        } else {
            return Cupcake::usesModel($join);
        }

    }


    /**
     * Valida e completa join com dados do model, se necess�rio
     *
     * @param Model $model
     * @param array $join
     *
     * @return array
     */
    public function validaJoin($model, $join)
    {
        if (is_array($join) === false) {
            $join = array($join => array());
        }

        if (isset($join['PK']) === false) {
            $join['PK'] = $model->PK;
        }

        if (isset($join['T']) === false) {
             $join['T'] = $model->table;
        }

        return $join;

    }


    /**
     * Adiciona os campos do join
     *
     * @param array $join
     */
    public function addJoinFields($join)
    {
        if (isset($join['fields']) === true) {
            $this->addFields($join['fields']);
        }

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


    public function addTable($table, $label, $forceIndex=false)
    {
        if ($forceIndex !== false) {
            $label .= ' force index (' . $forceIndex . ')';
        }

        $this->tables[$label] = $table;

    }


    public function addTables($tables)
    {
        foreach ($tables as $k => $table) {
            $this->tables[$k] = $table;
        }

    }


    /**
     * @param Array $options
     */
    public function addOptions($options)
    {
        $this->options = array_merge($this->options, $options);

    }


    public function addOption($k, $v)
    {
        $this->options[$k] = $v;

    }


    public function setOptions($options)
    {
        $this->options = $options;

    }


    /**
     * Monta o Select
     */
    public function defineSelect()
    {
        (count($this->fields) > 0) ? $fields = implode(", ", $this->fields) : $fields = "*";
        $tables = $this->joinTables();
        $options = $this->joinOptions();
        ($this->paginate === true) ? $foundRows = 'SQL_CALC_FOUND_ROWS ' : $foundRows = false;
        ($this->cache === true) ? $cache = 'SQL_CACHE ' : $cache = false;

        $this->command = "SELECT " . $cache . $foundRows . $fields . "
                             FROM " . implode(", ", $tables) . "
                                WHERE 1=1 ";
        (count($this->conditions) > 0) ? $this->command .= " AND (" . implode(") AND (", $this->conditions) . ") " : false;
        $this->command .= implode(" ", $options);

        if ($this->debug === true && Cupcake::isCupcakeer() === true) {
        	$this->prepareSql();
            dbg($this->command, false, 4);
        }

    }


    /**
     * Retorna o nome do campo
     * @param string $field
     * @return string
     */
    public function returnedFieldName($field)
    {
        $field = explode(".", $field);
        return $field[(count($field) - 1)];

    }


    public function joinTables()
    {
        foreach ($this->tables as $k => $v) {
            $tables[$k] = $v . " " . $k;
            if (count($this->joins) > 0) {
                $tables[$k] .= $this->joinJoins($k, $this->joins);
            }
        }

        return $tables;

    }


    public function joinJoins($table, $joins)
    {
        $return = '';
        foreach ($joins as $k => $join) {
            (isset($join["FK"]) === true) ? $FK = $join["FK"] : $FK = $table . "." . $join["PK"];
            (isset($join["conditions"]) === true) ? $conditions = " " . $join["conditions"] : $conditions = false;
            (isset($join["type"]) === true) ? $type = " " . $join["type"] : $type = false;
            $return .= $type . " JOIN " . $join["T"] . " AS " . $k . " ON " . $k . "." . $join["PK"] . "=" . $FK . $conditions;
        }

        return $return;

    }


    public function joinOptions()
    {
        $options[] = $this->defineGroup();
        $options[] = $this->defineHaving();
        $options[] = $this->defineOrder();
        $options[] = $this->defineDirection();
        ((bool) $this->paginate === true) ? $options[] = $this->defineLimit() : $options[] = false;

        return $options;

    }


    public function defineOrder()
    {
        if (isset($this->options["ORDER BY"]) === true) {
            $order = $this->options["ORDER BY"];
        } else if (isset($_POST["CupcakeOrder"]) === true) {
            $order = $_POST["CupcakeOrder"];
        } else if ((bool) $this->ResultSet->order === true) {
            $order = $this->model->name . "." . $this->ResultSet->order;
        } else {
            return false;
        }

        return "ORDER BY " . $order;

    }


    public function defineDirection()
    {
        if (isset($this->options["DIRECTION"]) === true) {
            $direction = $this->options["DIRECTION"];
        } else if (isset($_POST["CupcakeDirection"]) === true) {
            $direction = $_POST["CupcakeDirection"];
        } else if ((bool) $this->ResultSet->direction === true) {
            $direction = $this->ResultSet->direction;
        } else {
            return false;
        }

        return $direction;

    }


    public function defineGroup()
    {
        if (isset($this->options["GROUP BY"]) === true) {
            $group = $this->options["GROUP BY"];
        } else if (isset($_POST["CupcakeGroup"]) === true) {
            $group = $_POST["CupcakeGroup"];
        } else if ((bool) $this->ResultSet->group === true) {
            $group = $this->ResultSet->group;
        } else {
            return false;
        }

        return "GROUP BY " . $group;

    }


    public function defineHaving()
    {
        if (isset($this->options["HAVING"]) === true) {
            return "HAVING " . $this->options["HAVING"];
        }

    }


    public function defineLimit()
    {
        if (isset($this->options["LIMIT"]) === true) {
            $limit = $this->options["LIMIT"];
        } else if (isset($_POST["CupcakeLimit"]) === true) {
            $limit = $_POST["CupcakeLimit"];
        } else if ((bool) $this->ResultSet->pageSize === true) {
            $limit = $this->ResultSet->pageSize;
        } else {
            $limit = Cupcake::$conf["limit"];
        }

        (isset($_POST["CupcakePage"]) === true) ? $sqlPage = (($_POST["CupcakePage"] - 1) * $limit) : $sqlPage = 0;
        (isset($_POST["CupcakePage"]) === true) ? $page = $_POST["CupcakePage"] : $page = 1;

        $this->ResultSet->page = $page;
        $this->ResultSet->pageSize = $limit;
        $limit = "," . $limit;
        return "LIMIT " . $sqlPage . $limit;

    }


    public function setCountField($v)
    {
        $this->countField = $v;

    }


}
