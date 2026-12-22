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

class CompradoresController extends Controller
{

    public $allowToAll = true;


    /**
     * Retorna lista simplificada de compradores
     *
     * @return array
     */
    public function getListaSimples()
    {
        $Select = $this->newSelect();
        $Select->addConditions(array(
                'cont_status = :status',
                'tp_usr_id = :tp_usr_id'
        ), array(
                ':status' => 1,
                'tp_usr_id' => '66'
        ));

        $lista = $Select->listAll();
        foreach ($lista->result as $linha) {
            $resultado[$linha["usr_id"]] = $linha["cont_nome"];
        }

        return $resultado;

    }


}