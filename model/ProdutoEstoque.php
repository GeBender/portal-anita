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


class ProdutoEstoque
{

    public function addFromSaciWS($estoque, $toAdd) {
        $cor = (string) $toAdd->grade_valor_1;
        $loja = (int) $toAdd->codigo_loja;
        $grade = (string) $toAdd->grade_valor_2;
        $area = (int) $toAdd->codigo_area;
        $quantidade = (((int) $toAdd->qtty - (int) $toAdd->qtty_reservada) / 1000);
        $quantidade = ($area === 1) ? $quantidade : 0;
        $codigoDeBarras = (int) $toAdd->codigo_barra_produto;

        if (isset($estoque[$cor]) === false) {
            $estoque[$cor] = [];
        }

        if (isset($estoque[$cor][$loja]) === false) {
            $estoque[$cor][$loja] = [];
        }

        $estoque[$cor][$loja][$grade]['cor'] = $cor;
        $estoque[$cor][$loja][$grade]['grade'] = $grade;
        $estoque[$cor][$loja][$grade]['quantidade'] = $quantidade;
        $estoque[$cor][$loja][$grade]['area'] = $area;
        $estoque[$cor][$loja][$grade]['codigo_barra'] = (int) $codigoDeBarras;
        $estoque[$cor][$loja][$grade]['preco'] = (float) ((int) $toAdd->preco / 100);
        $estoque[$cor][$loja][$grade]['preco_promocao'] = (float) ((int) $toAdd->preco_promocao / 100);
        $estoque[$cor][$loja][$grade]['label'] = $this->defineLabel($quantidade);
        $estoque[$cor][$loja][$grade]['reservado'] = 0;

        return $estoque;
    }

    public function defineLabel($quantidade) {
        if ($quantidade > 2) {
            return 'label-success';
        } elseif ($quantidade == 2) {
            return 'label-warning';
        } elseif ($quantidade == 1) {
            return 'label-important';
        } else {
            return false;
        }
    }

    public function getConsolidado($estoque, $ajuste) {
        $consolidado = [];
        foreach ($estoque as $loja => $estoqueLoja) {
            foreach ($estoqueLoja as $grade => $volumes) {
                if (!isset($consolidado[$volumes['codigo_barra']])) {
                    $consolidado[$volumes['codigo_barra']] = $volumes;
                    $consolidado[$volumes['codigo_barra']]['quantidade'] = 0;
                }
                $consolidado[$volumes['codigo_barra']]['quantidade'] += ($volumes['area'] === 1 && $loja !== '999') ? $volumes['quantidade'] : 0;
            }
        }

        foreach ($consolidado as $k => $quantidade) {
            $ajustado = ($consolidado[$k]['quantidade'] - $ajuste);
            $consolidado[$k]['quantidade'] = ($ajustado > 0) ? $ajustado : 0;
        }

        return $consolidado;
    }

    public function getJsonToPutEstoqueIntoFbits($estoque) {
        $toPut = [];
        foreach ($estoque as $sku => $volume) {
            $toPut[] = [
                "identificador" => $sku,
                "listaEstoque" => [
                    0 => [
                        "estoqueFisico" => $volume['quantidade'],
                        "estoqueReservado" => $volume['reservado'],
                        "centroDistribuicaoId" => $volume['area']
                    ]
                ]
            ];
        }

        return json_encode($toPut);
    }

}
