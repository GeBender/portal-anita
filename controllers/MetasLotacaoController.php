<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework
 *
 * PHP version 5.4.12
 *
 * @category  Controller
 * @package   ClientApp
 * @author    Ge Bender <gesianbender@gmail.com>
 * @copyright 2014 - Cupcake Project
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 * @version   GIT: <git_id>
 * @link      http://cupcakephp.com.br
 */
Requirer::file('Core.Controller');

class MetasLotacaoController extends Controller
{

    public $allow = 'Gerente';


    public function getResultado($mes, $ano, $loja, $cargo=false)
    {
        $lotacao = null;
        $i = 0;
        $mes = (int) $mes;
        $ano = (int) $ano;

        while($lotacao === null && $i < 12) {
            $conditions = [
                "mes = '" . $mes . "'",
                "ano = '" . $ano . "'",
                "loja = '" . $loja . "'"
            ];

            if ($cargo !== false) {
                $conditions[] = "tipo_id IN(" . $cargo . ")";
            }

            $metas = $this->newSelect([
                'conditions' => $conditions
            ])->listAll();
            
            $lotacao = $metas->result[0]['executado'];
            $i++;
            $ano = ($mes == 1) ? ($ano - 1) : $ano;
            $mes = ($mes > 1) ? ($mes - 1) : 12;
        }
        return $metas->result;

    }


    public function getResultadoComTotal($mes, $ano, $loja, $cargo=false)
    {
        $lotacao = null;
        // $i = 0;
        $mes = (int) $mes;
        $ano = (int) $ano;

        // while($lotacao === null && $i < 12) {
            $conditions = [
                "mes = '" . $mes . "'",
                "ano = '" . $ano . "'",
                "loja = '" . $loja . "'"
            ];

            if ($cargo !== false) {
                $conditions[] = "tipo_id IN(" . $cargo . ")";
            }

            $metas = $this->newSelect([
                'fields' => ['SUM(executado) AS total'],
                'conditions' => $conditions
            ])->listAll();
            
            // $lotacao = $metas->result[0]['executado'];
            // $i++;
            // $ano = ($mes == 1) ? ($ano - 1) : $ano;
            // $mes = ($mes > 1) ? ($mes - 1) : 12;
        // }
        return $metas->result;

    }


    public function getLojasComCargo($cargos)
    {
        $lojas = $this->newSelect(array(
                'fields' => array(
                        'loja',
                        'executado',
                        'MAX(concat(ano,mes))'
                ),
                'conditions' => array(
                        'tipo_id IN(' . implode(',', $cargos) . ')',
                        'executado > 0'
                ),
                'options' => array(
                        'GROUP BY' => 'loja'
                )
        ))->listAll();

        return $lojas->result;

    }


    public function getMetas($mes, $ano, $campo = 'meta', $exclui = false)
    {
        $conditions = [
            'mes = \'' . $mes . '\'',
            'ano = \'' . $ano . '\'',
            $campo . ' > 0'
        ];

        if ($exclui !== false) {
            $conditions[] = "MetasCargos.id NOT IN ({$exclui})";
        } 

        $metas = $this->newSelect(array(
                'conditions' => $conditions
        ))->listAll();

        if (count($metas->result) < 1) {
            $udata = mktime(null, null, null, $mes, 1, $ano);
            $mesAnterior = ($udata - 86400);

            return $this->getMetas(date('m', $mesAnterior), date('Y', $mesAnterior));
        }

        return $this->organizaCargoLoja($metas->result);

    }


    public function organizaCargoLoja($metas)
    {
        $organizado = array();
        foreach ($metas as $meta) {
            $organizado[$meta['tipo_id']][$meta['loja']] = $meta;
        }

        return $organizado;

    }


    public function salvarTudo($meta, $campo)
    {
        $conditions = array(
                'mes = \'' . $meta['mes'] . '\'',
                'ano = \'' . $meta['ano'] . '\'',
                'loja = \'' . $meta['loja'] . '\'',
                'tipo_id = \'' . $meta['cargo'] . '\''
        );

        $check = $this->newSelect(array(
                'conditions' => $conditions
        ))->first();
        if ($check === false && (int) $meta[$campo] > 0) {
            $this->newCreate(array(
                    'fields' => array(
                            'mes',
                            'ano',
                            'loja',
                            'tipo_id',
                            $campo
                    ),
                    'values' => array(
                            $meta['mes'],
                            $meta['ano'],
                            $meta['loja'],
                            $meta['cargo'],
                            $meta[$campo]
                    )
            ))->run();
        } else {
            $this->newUpdate(array(
                    'fields' => array(
                            $campo . " = " . (int) $meta[$campo]
                    ),
                    'table' => 'metas_lotacao AS metasLotacao',
                    'conditions' => $conditions
            ))->run();
        }//end if

        return true;

    }


    public function getLotacaoMensal($mes, $ano)
    {
        $lotacao = $this->newSelect(array(
                'fields' => array(
                        'SUM(meta) meta',
                        'SUM(executado) executado'
                ),
                'conditions' => array(
                        'mes = \'' . $mes . '\'',
                        'ano = \'' . $ano . '\''
                ),
                'options' => array('GROUP BY' => 'loja')
        ))->listAll();

        $lotacaoLojas = array();
        foreach ($lotacao->result as $lotacaoLoja) {
            $lotacaoLojas[$lotacaoLoja['loja']] = $lotacaoLoja;
            $lotacaoLojas[$lotacaoLoja['loja']]['saldo'] = ($lotacaoLoja['meta'] - $lotacaoLoja['executado']);
        }

        return $lotacaoLojas;

    }

    public function getLestUpdateDaLoja($lojaId)
    {
    	$lotacao = $this->newSelect(array(
    			'fields' => array(
    					'SUM(executado) executado'
    			),
    			'conditions' => array(
    					'loja = \'' . $lojaId . '\''
    			),
    			'options' => array(
    					'LIMIT' => '1',
    					'ORDER BY' => 'ano DESC, mes',
    					'GROUP BY' => 'concat(ano,mes)',
    					'DIRECTION' => 'DESC')
    	))->listAll();

    	return (int) (count($lotacao->result)) ? $lotacao->result[0]['executado'] : 0;

    }


}