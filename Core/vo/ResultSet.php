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
class ResultSet
{

    public $model;

    public $order;

    public $direction;

    public $group;

    public $pageSize;

    public $page = 1;

    public $total;

    public $navigateQtd = 5;

    public $sql;

    public $agrupador;

    public $result = array();


    public function setResult($result)
    {
        $this->result = $result;
        ((bool) $this->total === true) ? $this->total = $this->total : $this->total = count($result);
        ((bool) $this->pageSize === true) ? $this->pageSize = $this->pageSize : $this->pageSize = $this->total;

    }


    /**
     * @param Model $Model
     */
    public function configModel($Model)
    {
        $this->order = $Model->order;
        $this->direction = $Model->direction;
        $this->group = $Model->group;
        $this->pageSize = $Model->pageSize;

    }


    public function getResult()
    {
        return $this->result;

    }


    public function tem()
    {
        return (bool) count($this->result);

    }


    public function getPages()
    {
        return ceil($this->total / $this->pageSize);

    }


    public function getPage()
    {
        return ($this->getPages() > 0) ? $this->page : 0;

    }


    public function getPageSize()
    {
        return ($this->pageSize < $this->getTotal()) ? $this->pageSize : $this->getTotal();

    }


    public function getTotal()
    {
        return $this->total;

    }


    public function getFirstRow()
    {
        $first = ((($this->page * $this->pageSize) + 1) - $this->pageSize);
        return ($first > $this->total) ? $this->total : $first;

    }


    public function getLastRow()
    {
        $last = ($this->pageSize * $this->page);
        return ($last > $this->total) ? $this->total : $last;

    }


    public function getPageIni()
    {
        $ini = ($this->getPage() - $this->getPaginateMargem());
        return ($ini > 1) ? $ini : 1;

    }


    public function getPaginateIni()
    {
        $ini = $this->getPageIni();

        $tamanho = $this->getPaginateTamanho();
        $corrigeTamanho = ($this->navigateQtd - $tamanho);
        $TamanhoCorrigido = ($ini - $corrigeTamanho);

        return ($TamanhoCorrigido > 1) ? $TamanhoCorrigido : 1;

    }


    public function getPageEnd()
    {
        $end = ($this->getPage() + $this->getPaginateMargem());
        ($end < $this->navigateQtd) ? $end = $this->navigateQtd : false;

        return ($end < $this->getPages()) ? $end : $this->getPages();

    }


    public function getPaginateEnd()
    {
        $end = $this->getPageEnd();
        return $end;

    }


    public function getPaginateTamanho()
    {
        $pageEnd = ($this->getPageEnd() - ($this->getPageIni() - 1));
        return $pageEnd;

    }


    public function getPaginateMargem()
    {
        return floor($this->navigateQtd / 2);

    }


    public function getAgrupador()
    {
        return $this->agrupador;

    }


    /**
     * Sintetiza dados a apenas um campo, sem indice
     *
     * @param array $campo
     */
    public function cleanResult($campo)
    {
        $cleanResult = array();
        foreach ($this->result as $result) {
            $cleanResult[] = $result[$campo];
        }

        $this->result = $cleanResult;

    }


}