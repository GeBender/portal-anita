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

class MetasRealizadasController extends Controller
{

    public $allow = 'Gerente';


    /**
     * Retorna array com metas estáticas realizadas de um tipo, por loja e em um mês
     *
     * @param int $metaTipo
     * @param int $ano
     * @param int $mes
     *
     * @return array
     */
    public function getRealizadasPorLoja($metaTipo, $ano, $mes)
    {
        $realizadas = $this->newSelect(array(
                'cache' => true,
                'fields' => array(
                        'MAX(atualizado)'
                ),
                'conditions' => array(
                        'ano = ' . $ano,
                        'mes = ' . $mes,
                        'tipo_id = ' . $metaTipo
                ),
               'options' => array('GROUP BY' => 'loja')
        ))->listAll();

        $realizadasPorLoja = array();
        foreach ($realizadas->result as $realizada) {
            $realizadasPorLoja[$realizada['loja']]['proporcional'] = $realizada['valor'];
            $realizadasPorLoja[$realizada['loja']]['absoluto'] = $realizada['absoluto'];
        }

        return $realizadasPorLoja;

    }


    /**
     * Retorna array com metas estáticas realizadas de um tipo, por loja e em um mês
     *
     * @param int $loja
     * @param int $ano
     * @param int $mes
     *
     * @return array
     */
    public function getRealizadasDaLoja($loja, $ano, $mes)
    {
        $realizadas = $this->newSelect(array(
                'cache' => true,
//        		'debug' => true,
                'fields' => array(
                        'MAX(atualizado)',
                        'tipo_id'
                ),
                'conditions' => array(
                        'ano = ' . $ano,
                        'mes = ' . $mes,
                        'loja = ' . $loja
                ),
               'options' => array('GROUP BY' => 'tipo_id')
        ))->listAll();

        $realizadasPorLoja = array();
        foreach ($realizadas->result as $realizada) {
            $realizadasPorLoja[$realizada['tipo_id']] = $realizada;
        }

        return $realizadasPorLoja;

    }


    public function atualiza($loja, $tipo, $proporcao, $realizado=false, $absoluto=false, $posicao=false, $mes=false, $ano=false)
    {
        ($mes === false) ? $mes = date('m') : false;
        ($ano === false) ? $ano = date('Y') : false;

        $sqlDelete = 'DELETE FROM metas_realizadas WHERE loja = ' . $loja . ' AND mes = ' . $mes . ' AND ano = ' . $ano . ' AND tipo_id = '.$tipo;
        DB::delete($sqlDelete);

        $sqlInsert = 'INSERT INTO metas_realizadas VALUES (false, '.$tipo.', ' . $loja . ', ' . $mes . ', ' . $ano . ', ' . (float) $proporcao . ', \''.$realizado.'\', \''.$absoluto.'\', \''.$posicao.'\', \'' . date('Y-m-d H:s:i') . '\')';
        DB::insert($sqlInsert);

    }


    public function atualiza_stiloa_card($loja, $tipo, $realizado, $mes=false, $ano=false)
    {
        if ($loja) {
            ($mes === false) ? $mes = date('m') : false;
            ($ano === false) ? $ano = date('Y') : false;

            $sqlDelete = 'DELETE FROM metas_realizadas_stiloa_card WHERE loja = ' . $loja . ' AND mes = ' . $mes . ' AND ano = ' . $ano . ' AND tipo_id = '.$tipo;
            //var_dump($sqlDelete);
            DB::delete($sqlDelete);

            $sqlInsert = 'INSERT INTO metas_realizadas_stiloa_card VALUES (false, '.$tipo.', '.$loja.', '.$mes.', '.$ano.', '.$realizado.',"'.date('Y-m-d H:s:i').'")';
            //var_dump($sqlInsert);
            DB::insert($sqlInsert);
        } else {
            var_dump('LOJA NÃO ENCONTRADA');
        }

    }

}