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

class CompraGruposModel extends Model
{

    public $table = "compra_pedido_grupos";

    public $PK = 'grupo_id';

    public $order = "grupo_id";

    public $direction = "ASC";

    public $pageSize = 10000;

    public $fields = [
        'grupo_descricao AS cod_grupo',
        'CONCAT(SUBSTRING(grupo_descricao, 1, (LENGTH(grupo_descricao)-2)), \'00\') AS cod_departamento',
        'CONCAT(SUBSTRING(grupo_descricao, 1, (LENGTH(grupo_descricao)-3)), \'000\') AS cod_centro_lucro'
    ];

    public $belongsTo = array(
            'Compras',
            'GradesDeCompra'
    );

    public $hasMany = array(
            'CompraGrupoItens',
            'CompraGrupoLojas'
    );


    /**
     * Calcula o custo total
     *
     * @param float $v
     *
     * @return float
     */
    public function custoTotal($v)
    {
        return ($v["grupo_valor"] * $v["qtd_total"]);

    }


    /**
     * Calcula o valor total de venda
     *
     * @param float $v
     *
     * @return float
     */
    public function vendaTotal($v)
    {
        return ($v["grupo_valor_venda"] * $v["qtd_total"]);

    }


    /**
     * Calcula a margem de lucro
     *
     * @param float $valorVenda
     * @param float $valor
     *
     * @return string
     */
    public function margemDeLucro($valorVenda, $valor)
    {
        $v = number_format(((($valorVenda - $valor) * 100) / $valor), 2, ",", ".");
        return $v;

    }


    /**
     * Identifica as lojas de acordo com suas respectivas cidades
     *
     * @param string $v
     * @param array $lojas
     *
     * @return string
     */
    public function identificaLojasPorCidade($v, $lojas)
    {
        $lojasIds = explode(",", $v);
        $lojasIdentificadas = array();

        $lojas = $this->keyUp($lojas, "emp_id");
        foreach ($lojasIds as $lojaId) {
            @$lojasIdentificadas[$lojas[$lojaId]["cid_nome"]][] = ($lojas[$lojaId]["emp_sigla"]);
        }

        ksort($lojasIdentificadas);
        foreach ($lojasIdentificadas as $k => $lojaIdentificada) {
            sort($lojasIdentificadas[$k]);
            $lojasIdentificadas[$k] = implode(",", $lojasIdentificadas[$k]);
        }

        return $lojasIdentificadas;

    }


}
