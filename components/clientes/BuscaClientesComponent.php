<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework.
 *
 * PHP version 5.4.12
 *
 * @category  Components
 * @package   ClientApp
 * @author    Ge Bender <gesianbender@gmail.com>
 * @copyright 2014 - Cupcake Project
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 * @version   GIT: <git_id>
 * @link      http://cupcakephp.com.br
 */
Requirer::file('Core.Component');

class BuscaClientesComponent extends Component
{


    /**
     * Prepara para o include do compoente
     *
     * @return void
     */
    public function work()
    {
        Cupcake::usesHelper("Form");

        $LojasController = $this->uses('Lojas');

        $prazoNegativacao = $this->Lojas->getListaPorPrazoDeNegativacao();
        $this->set("prazoNegativacao", $prazoNegativacao);

        $lojas = $this->Lojas->getListaSimples("saci_id");
        $this->set("lojas", $lojas);

        $this->set("tiposDeBusca", array(
                "aCadastrarSCPC" => "A cadastrar no SCPC",
                "aRetirarSCPC" => "A retirar do SCPC",
                "comRestricao" => "Com restrição interna",
                "pagas" => "Pagas",
                "vencidas" => "Vencidas",
                "emDia" => "Em dia"
        ));

    }


}
