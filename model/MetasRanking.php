<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework.
 *
 * PHP version 5.4.12
 *
 * @category  Model
 * @package   ClientApp
 * @author    Ge Bender <gesianbender@gmail.com>
 * @copyright 2014 - Cupcake Project
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 * @version   GIT: <git_id>
 * @link      http://cupcakephp.com.br
 */
Requirer::file('Core.Model');

class MetasRankingModel extends Model
{

    public $table = "metas_ranking";

    public $PK = 'id';

    public $order = "tipo_id";

    public $direction = "ASC";

    public $pageSize = false;

    public $fields = array(
            'mes',
            'ano',
            'loja',
            'meta',
            'tipo_id'
    );

    public $belongsTo = array(
            'MetasTipo' => array(
                    'FK' => 'tipo_id'
            )
    );


    /**
     * Agrupa resultSet por loja
     *
     * @param ResultSet $result
     *
     * @return array
     */
    public function agrupaPorLojaTipo($result)
    {
        $porLoja = array();
        foreach ($result as $row) {
            $porLoja[$row['loja']][$row['tipo_id']] = $row;
        }

        return $porLoja;

    }


    /**
     * Retorna a posio de uma loja no ranking
     *
     * @param array $array
     * @param string $key
     *
     * @return number
     */
    public function posicao($array, $key)
    {
        return (array_search($key, array_keys($array)) + 1);

    }


    public function getRealizadoTotal($metaTipo, $lojas)
    {
        if ($metaTipo['tipo'] === 'proporcional') {
            return $this->getRealizadoPonderado($metaTipo['id'], $lojas);
        } else {
            return (isset($metaTipo['totalRealizados']) === true) ? $metaTipo['totalRealizados'] : 0;
        }

    }


    public function getMetaTotal($metaTipo, $lojas)
    {
        if ($metaTipo['tipo'] === 'proporcional') {
            return $this->getMetaPonderada($metaTipo['id'], $lojas);
        } else {
            return (isset($metaTipo['totalMetas']) === true) ? $metaTipo['totalMetas'] : 0;
        }

    }


    public function getMetaPonderada($metaTipo, $lojas)
    {
        $somaRealizadosBase = $this->somaRealizadosBase($metaTipo, $lojas);
        if ($somaRealizadosBase > 0) {
            return (($this->somaMetasAbsolutas($metaTipo, $lojas) * 100) / $somaRealizadosBase);
        }

        return 0;

    }


    public function getRealizadoPonderado($metaTipo, $lojas)
    {
        $somaRealizadosBase = $this->somaRealizadosBase($metaTipo, $lojas);
        if ($somaRealizadosBase > 0) {
            return (($this->somaRealizadosAbsolutos($metaTipo, $lojas) * 100) / $somaRealizadosBase);
        }

        return 0;

    }


    public function somaRealizadosBase($metaTipo, $lojas)
    {
        $total = 0;
        foreach ($lojas as $loja) {
            $total += $this->getRealizadoBase($loja[$metaTipo]);
        }

        return $total;

    }


    public function somaMetasBase($metaTipo, $lojas)
    {
        $total = 0;
        foreach ($lojas as $loja) {
            $total += $this->getMetaBase($loja[$metaTipo]);
        }

        return $total;

    }


    public function somaMetasAbsolutas($metaTipo, $lojas)
    {
        $total = 0;
        foreach ($lojas as $loja) {
            $total += $this->getMetaAbsoluta($loja[$metaTipo]);
        }

        return $total;

    }


    public function somaRealizadosAbsolutos($metaTipo, $lojas)
    {
        $total = 0;
        foreach ($lojas as $loja) {
            $total += $this->getRealizadoAbsoluto($loja[$metaTipo]);
        }

        return $total;

    }


    public function getMetaAbsoluta($metaTipo)
    {
        return (($metaTipo['meta'] / 100) * $this->getRealizadoBase($metaTipo));

    }


    public function getRealizadoAbsoluto($metaTipo)
    {
        return (($metaTipo['realizado'] / 100) * $this->getRealizadoBase($metaTipo));

    }


    public function getRealizadoBase($metaTipo)
    {
        if (isset($metaTipo['absoluto']) === true && $metaTipo['realizado'] > 0) {
            return (($metaTipo['absoluto'] * 100) / $metaTipo['realizado']);
        }

        return 0;

    }


    public function getMetaBase($metaTipo)
    {
        return @(($this->getRealizadoBase($metaTipo) * $metaTipo['meta']) / $metaTipo['realizado']);

    }


    public function somaAbsolutas($metaTipo, $lojas)
    {
        $total = 0;
        foreach ($lojas as $loja) {
            $total += $loja[$metaTipo]['absoluto'];
        }

        return $total;

    }


    public function getTotalVendas($lojas)
    {
        $total = 0;
        foreach ($lojas as $loja) {
            $total += $loja[1]['realizado'];
        }

        return $total;

    }


    public function getTotalFixas($lojas)
    {
        $total = 0;
        foreach ($lojas as $loja) {
            $total += $loja[7]['absoluto'];
        }

        return $total;

    }


}
