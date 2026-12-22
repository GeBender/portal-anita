<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework.
 *
 * PHP version 5.4.12
 *
 * @category  Model
 * @package   Core
 * @author    Ge Bender <gesianbender@gmail.com>
 * @copyright 2014 - Cupcake Project
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 * @version   GIT: <git_id>
 * @link      http://cupcakephp.com.br
 */

class Model
{

    public $helpers = array();

    public $db;

    public $name;

    public $table;

    public $forceIndex = false;

    public $PK;

    public $FKs = array();

    public $fields = array();

    public $conditions;

    public $order;

    public $direction;

    public $pageSize;

    public $group;

    public $recursivityUp = false;

    public $recursivityDown = false;

    public $belongsTo = array();

    public $hasMany = array();

    public $hasOne = array();

    public $hasAndBelongsToMany = array();


    /**
     * Inicia recuperando os helpers já utilizados
     */
    public function __construct()
    {
        foreach ($this->helpers as $helper) {
            $this->$helper = Cupcake::usesHelper($helper);
        }

    }


    /**
     * identifica arrays por um valor, colocando ele no índice
     *
     * @param array $array
     * @param unknown $k
     * @return array
     */
    public function keyUp($array, $k)
    {
        $newArray = array();
        foreach ($array as $row) {
            $newArray[$row[$k]] = $row;
        }

        return $newArray;

    }


    /**
     * Identifica os dados
     *
     * @param string $ids
     * @param array $dados
     * @param string $separador
     *
     * @return array
     */
    public function identificaDados($ids, $dados, $separador = ",")
    {
        $ids = explode($separador, $ids);
        $identificados = array();

        foreach ($ids as $id) {
            if (isset($dados[$id]) === true) {
                $identificados[] = $dados[$id];
            } else {
                $identificados[] = "# Não especificado";
            }
        }

        return $identificados;

    }


    /**
     * Retorna uma data de um determinado formato
     *
     * @param string $data
     *
     * @return string
     */
    public function getWorkData($data)
    {
        $workdData = explode("/", $data);
        return $data[2] . $data[1] . $data[0];

    }


    /**
     * Concatena um determinado campo que foi buscado
     *
     * @param string $field
     * @param string $sep
     * @param array $dados
     * @param array $label
     *
     * @return array
     */
    public function groupConcat($field, $sep, $dados, $label=false)
    {
        $group = array();
        foreach ($dados->result as $dado) {
            ($label !== false) ? $group[] = $label[$dado[$field]] : $group[] = $dado[$field];
        }

        return implode($sep, $group);

    }


}