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

class ComprasModel extends Model
{

    public $table = "compra_pedidos";

    public $PK = 'ped_id';

    public $order = "ped_data_entrega";

    public $direction = "DESC";

    public $pageSize = 50;

    public $fields = array(
            "Compras.ped_id",
            "ped_talao",
            "ped_data_entrega",
            "marca_id",
            "ped_etiqueta",
            "Compras.usr_id",
            "ped_status"
    );

    public $belongsTo = array(
            'Compradores'
    );

    public $hasMany = array(
            'CompraGrupos',
            'CompraDatas'
    );

    public $comprado;


    /**
     * Identifica os compradores
     * @param string $ids
     * @param array $compradores
     *
     * @return string
     */
    public function identificaCompradores($ids, $compradores)
    {
        $compradoresIds = explode(",", $ids);
        $compradoresIdentificados = array();

        foreach ($compradoresIds as $compradorId) {
            $compradoresIdentificados[] = ($compradores[$compradorId]);
        }

        return implode(",", $compradoresIdentificados);

    }


    /**
     * Completa a variavel de comprados com todos os meses do semestre
     *
     * @param array $mesesBase
     * @param int $ano
     */
    public function completaSemestre($mesesBase, $ano)
    {
        $acumulado = 0;
        foreach ($mesesBase as $mes) {
            if (isset($this->comprado[$mes . '/' . $ano]) === false) {
                $this->comprado[$mes . '/' . $ano] = array(
                        'itens' => '0',
                        'valor' => '0',
                        'mes' => $mes . '/' . $ano,
                        'acumulado' => $acumulado
                );
            } else {
                $acumulado += $this->comprado[$mes . '/' . $ano]['valor'];
                $this->comprado[$mes . '/' . $ano]['acumulado'] = $acumulado;
            }
        }

        ksort($this->comprado);

    }


}
