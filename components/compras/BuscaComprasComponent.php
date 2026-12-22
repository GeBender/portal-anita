<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework.
 *
 * PHP version 5.4.12
 *
 * @category  Component
 * @package   ClientApp
 * @author    Ge Bender <gesianbender@gmail.com>
 * @copyright 2014 - Cupcake Project
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 * @version   GIT: <git_id>
 * @link      http://cupcakephp.com.br
 */
Requirer::file('Core.Component');

class BuscaComprasComponent extends Component
{


    /**
     * (non-PHPdoc)
     * @see Component::work()
     */
    public function work()
    {
        $FornecedoresController = $this->uses('Fornecedores');
        Cupcake::set("fornecedores", $this->Fornecedores->getListaSimplesSaci());

        $CompradoresController = $this->uses('Compradores');
        Cupcake::set("compradores", $this->Compradores->getListaSimples());

        $LojasController = $this->uses('Lojas');
        Cupcake::set("lojas", $this->Lojas->getListaSimplesCompras());

        $CentrosDeLucroController = $this->uses('CentrosDeLucro');
        Cupcake::set("grupos", $this->CentrosDeLucro->getListaAgrupada());
        Cupcake::set("cls", $this->CentrosDeLucro->getListaSimplesCentrosDeLucro());

        $ParametrosController = $this->uses('Parametros');
        Cupcake::set("status", $this->Parametros->getOptions(138, "ped_status"));

    }


}
