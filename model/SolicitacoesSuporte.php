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
class SolicitacoesSuporte
{

    public $tipos = array(
            array(
                    'tipo' => 'Equipamento com defeito',
                    'dica' => '- Verifique se o equipamento esta ligado e se existe energia na Tomada.<br/>
                                - Informe qual equipamento esta com problemas, exemplo CPU, Monitor, Impressora entre outros.<br/>
                                - Coloque o máximo de informações, até mesmo as que julgar desnecessário.',
                    'prazo' => '3 dias úteis',
            ),
            array(
                    'tipo' => 'Criação de e-mail',
                    'dica' => 'Informaçõe necessárias<br/>
                                - Nome Completo.<br/>
                                - Função.',
                    'prazo' => '3 dias úteis',
            ),
            array(
                    'tipo' => 'Criação de usuário no SACI',
                    'dica' => 'Informaçõe necessárias<br/>
                                - Nome Completo.<br/>
                                - Função.',
                    'prazo' => '3 dias úteis',
            ),
            array(
                    'tipo' => 'Sistema de Cameras',
                    'dica' => 'Informe:<br/>
                                - Quantidade de cameras com Defeito.<br/>
                                - Informar o Tipo do Defeito.<br/>
                                - Informar a localização do Defeito.<br/>
                                - Informar se é solicitação de instalação de novas câmeras (nesta situação o prazo de instalação indefinido).',
                    'prazo' => '7 dias úteis',
            ),
            array(
                    'tipo' => 'Sistema de Som',
                    'dica' => 'Informe:<br/>
                                - Informar o problema sendo o mais detalhado possível.<br/>
                                - Se a solicitação é de instalação de novos alto-falantes (neste situação o prazo de instalação indefinido)',
                    'prazo' => '7 dias úteis',
            ),
            array(
                    'tipo' => 'Erro no ECF',
                    'dica' => '- Confira se a impressora Fiscal está ligada e devidamente conectada ao computador.<BR/>
                                - Verifique se foi emitida Redução Z do dia anterior.<br/>
                                - Verifique se existem algum cupom Fical não finalizado.<br/>
                                - Desligue o computador e a Impressora Fiscal, ligue ambos após 10seg.<br/>
                                - Não resolvendo, descreve o problema na solicitação e ligue para o Suporte',
                    'prazo' => '1 dia útil'
            ),
            array(
                    'tipo' => 'Erro no PINPAD/TEF',
                    'dica' => '- Verifique se o PINPAD esta ligado.<br/>
                                - Se no Visor aparecer um monte de codigos e informações, desligue o PINPAD(apagar as letras do visor) e o Computador, ligue após 10 Seg.',
                    'prazo' => '1 dia útil'
            ),
            array(
                    'tipo' => 'Problemas com outros programas',
                    'dica' => '- Coloque o máximo de informações para agilizar o atendimento.<br/>
                                - Informe se o problema esta ocorrendo no WINDOWS.<br/>
                                - Não consegu abri um determinado programa.',
                    'prazo' => 'A definir'
            ),
            array(
                    'tipo' => 'Outros',
                    'dica' => false,
                    'prazo' => 'A definir'
            )
    );


    public function tipos()
    {
        return $this->tipos;

    }


}
