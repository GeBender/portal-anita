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

class MetasDiasDeVendaController extends Controller
{

    public $allowToAll = true;


    /**
     * Torna o controller restrito
     */
    public function __construct()
    {
        parent::__construct();
        $this->restrito();

    }

    function getDiasDeVenda($mes, $ano, $loja)
    {
        $getDiasDeVenda = $this->newSelect(array(
                'cache' => true,
                'conditions' => [
                    "mes = {$mes}",
                    "ano = {$ano}",
                    "loja = {$loja}"
                ],
        ))->listAll();
        
        return (isset($getDiasDeVenda->result[0])) ? $getDiasDeVenda->result[0]['dias'] : cal_days_in_month(CAL_GREGORIAN, $mes, $ano);
    }

    /**
     * Salva a meta
     */
    public function salvar()
    {
        // $conditions = array(
        //         "MetasDeVenda.emp_id = '" . $this->request['loja'] . "'",
        //         "meta_semestre = '" . $this->request['semestre'] . "'",
        //         "meta_ano = '" . $this->request['ano'] . "'"
        // );

        // $check = $this->newSelect(array(
        //         'fields' => array(
        //                 'meta_id'
        //         ),
        //         'conditions' => $conditions
        // ))->first();

        // if ($check === false) {
        //     $this->newCreate(array(
        //             'fields' => array(
        //                     'meta_semestre',
        //                     'meta_ano',
        //                     'emp_id',
        //                     'meta',
        //                     'meta_referencia'
        //             ),
        //             'values' => array(
        //                     $this->request['semestre'],
        //                     $this->request['ano'],
        //                     $this->request['loja'],
        //                     (float) str_replace(',', '.', $this->request['crescimento']),
        //                     (float) $this->request['referencia']
        //             )
        //     ))->run();
        // } else {
        //     $this->newUpdate(array(
        //             'fields' => array(
        //                     "meta = " . (float) str_replace(',', '.', $this->request['crescimento']),
        //                     "meta_referencia = " . (float) $this->request['referencia']
        //             ),
        //             'table' => 'metas_de_venda AS metasDeVenda',
        //             'conditions' => $conditions
        //     ))->run();
        // }//end if

        // return '0;Meta de venda salva com sucesso.';

    }


    /**
     * Carrega uma meta, filtrando pelo requeste (get)
     */
    public function carregar()
    {
        // return $this->newSelect(array(
        //         'conditions' => array(
        //                 "MetasDeVenda.emp_id = '" . $this->request['emp_id'] . "'",
        //                 "meta_semestre = '" . $this->request['semestre'] . "'",
        //                 "meta_ano = '" . $this->request['ano'] . "'"
        //         ),
        //         'fields' => array(
        //                 'meta',
        //                 'meta_referencia'
        //         )
        // ))->first();

    }


}