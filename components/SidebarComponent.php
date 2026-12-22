<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework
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

class SidebarComponent extends Component
{


    /**
     * Monta o menu
     *
     * @return void
     */
    public function work()
    {
        $menu = array(
                'Intranet' => array(
                        'Início' => array(
                                'link' => Cupcake::url() . '',
                                'icon' => 'black fa fa-home',
                                'class' => 'load-modal'
                        ),
                        'Pops' => array('link' => Cupcake::url() . 'pops',
                                'icon' => 'icon-home',
                                'class' => ''),
                        'Manuais' => array('link' => Cupcake::url() . 'pops',
                                'icon' => 'icon-home',
                                'class' => ''),
                        'Suporte' => array('link' => 'https://tobelli.tomticket.com',
                                'icon' => 'icon-home',
                                'class' => '')
                ),
                'Compras' => array(
                        'Início' => array(
                                'link' => Cupcake::url() . 'compras',
                                'icon' => 'icon-home',
                                'class' => 'load-modal'
                        ),
                        'Fluxo de caixa' => array(
                                'link' => Cupcake::url() . 'vendas/fluxo-de-caixa',
                                'icon' => 'icon-tasks',
                                'class' => 'load-modal'
                        ),
                        'Plano de vendas' => array(
                                'link' => Cupcake::url() . 'vendas/plano-de-vendas',
                                'icon' => 'icon-tasks',
                                'class' => 'load-modal'
                        ),
                        'Liquidação' => array(
                                'link' => Cupcake::url() . 'vendas/liquidacao',
                                'icon' => 'icon-fire',
                                'class' => 'load-modal'
                        ),
                        'Metas de venda' => array(
                                'link' => Cupcake::url() . 'vendas/metas',
                                'icon' => 'icon icon-blue icon-arrowthick-n',
                                'class' => 'load-modal'
                        ),
                        'Compras por pares' => array(
                                'link' => Cupcake::url() . 'compras/por-pares',
                                'icon' => 'icon-tags',
                                'class' => 'load-modal'
                        ),
                        'Compras em aberto' => array(
                                'link' => Cupcake::url() . 'compras/listar/0/Em+aberto',
                                'icon' => 'icon-info-sign',
                                'class' => 'load-modal'
                        ),
                        'Compras feitas' => array(
                                'link' => Cupcake::url() . 'compras/listar/0/Pedido+feito',
                                'icon' => 'icon-folder-close',
                                'class' => 'load-modal'
                        ),
                        'Compras (antigo)' => array(
                                'link' => Cupcake::url() . 'app/compras.php?menu_id=21',
                                'icon' => 'icon-exclamation-sign',
                                'target' => 'compras-antigo'
                        )
                ),
                'E-commerce' => array(
                        'Fretes, preços e prazos' => array(
                                'link' => Cupcake::url() . 'fretes',
                                'icon' => 'icon-plane',
                                'class' => 'load-modal'
                        )
                ),
                'Pessoal' => array(
                        'Definições de salário' => array(
                                'link' => Cupcake::url() . 'pessoal/definicoes-ranking',
                                'icon' => 'icon-cog',
                                'class' => 'load-modal'
                        ),
                        'Definições de lotação' => array(
                                'link' => Cupcake::url() . 'metas-ranking/define-lotacao/',
                                'icon' => 'icon-cog',
                                'class' => 'load-modal'
                        ),
                        'Resultado gerência' => array(
                                'link' => Cupcake::url() . 'vendas/resultado-ranking',
                                'icon' => 'icon-align-justify',
                                'class' => 'load-modal'
                        ),
                        'Resultado sub-gerência' => array(
                                'link' => Cupcake::url() . 'vendas/resultado-ranking-sub',
                                'icon' => 'icon-align-justify',
                                'class' => 'load-modal'
                        ),
                        'Recuperação de pagamentos' => array(
                                'link' => Cupcake::url() . 'pessoal/recupera-pagmaentos',
                                'icon' => 'icon-book',
                                'class' => 'load-modal'
                        )
                )
                ,
                'Vendas' => array(
                        'Ranking' => array(
                                'link' => Cupcake::url() . 'vendas',
                                'icon' => 'icon-align-justify',
                                'class' => 'load-modal'
                        ),
                        'Resultado do dia' => array(
                                'link' => Cupcake::url() . 'vendas/hoje',
                                'icon' => 'icon-calendar',
                                'class' => 'load-modal'
                        )
                ),
                'Crediário' => array(
                        'Início' => array(
                                'link' => Cupcake::url() . 'crediario/consultar-cliente',
                                'icon' => 'icon-home',
                                'class' => 'load-modal'
                        )
                ),
                'Cobrança' => array(
                        'Início' => array(
                                'link' => Cupcake::url() . 'crediario',
                                'icon' => 'icon-home',
                                'class' => 'load-modal'
                        ),
                        'Listas SMS' => array(
                                'link' => Cupcake::url() . 'sms',
                                'icon' => 'icon-comment',
                                'class' => 'load-modal'
                        ),
                        'Mesa de crédito' => array(
                                'link' => Cupcake::url() . 'autorizacoes-de-credito/pendentes',
                                'icon' => 'icon-eye-open',
                                'class' => 'load-modal'
                        ),
                        'A incluir no SPC' => array(
                                'link' => Cupcake::url() . 'parcelas-do-crediario/protestaveis',
                                'icon' => 'icon-bullhorn',
                                'class' => 'load-modal'
                        ),
                        'A retirar no SPC' => array(
                                'link' => Cupcake::url() . 'parcelas-do-crediario/protestadas-pagas',
                                'icon' => 'icon-thumbs-up',
                                'class' => 'load-modal'
                        )
                ),
                'Suporte' => array(
                        'Painel Cupcake' => array(
                                'link' => 'cupcake',
                                'icon' => 'icon-warning-sign',
                                'class' => 'load-modal'
                        )
                ),
                'Sistema' => array(
                        'Metas do ranking' => array(
                                'link' => Cupcake::url() . 'vendas/define-metas',
                                'icon' => 'icon-cog',
                                'class' => 'load-modal'
                        ),
                        'Salvar resultados' => array(
                                'link' => Cupcake::url() . 'vendas/salva-resultados',
                                'icon' => 'icon-cog',
                                'class' => 'load-modal'
                        ),
                        'Importar resultado de seguros' => array(
                                'link' => Cupcake::url() . 'vendas/importar-resultado-de-seguros',
                                'icon' => 'icon-cog',
                                'class' => 'load-modal'
                        ),
                        'Metas de lotação' => array(
                                'link' => Cupcake::url() . 'metas-ranking/metas-lotacao/?mes=' . date('m') . '&ano=' . date('Y'),
                                'icon' => 'icon-cog',
                                'class' => 'load-modal'
                        ),
                        'Meus dados' => array(
                                'link' => '#',
                                'icon' => 'icon-user',
                                'class' => 'nao-tem'
                        ),
                        'Sair' => array(
                                'link' => Cupcake::url() . 'sair ',
                                'icon' => 'icon-off',
                                'class' => 'load-modal'
                        )
                )
        );

        Auth::allow('menuCompras', array(
                'Compras'
        ));
        Auth::allow('menuIntranet', array(
                'Compras',
                'Gerente',
                'Cobrança',
                'Sub-gerente',
                'E-commerce',
                'Crediário',
                'Mesa de crédito',
                'Pessoal'
        ));
        Auth::allow('menuVendas', array(
                'Gerente',
                'Cobrança',
                'Compras',
                'Sub-gerente'
        ));
        Auth::allow('menuE-commerce', array(
                'E-commerce'
        ));
        Auth::allow('menuCobrança', array(
                'Cobrança'
        ));
        Auth::allow('menuGerente', array(
                'Gerente',
                'Cobrança',
                'Sub-gerente'
        ));
        Auth::allow('menuCrediário', array(
                'Crediário',
                'Mesa de crédito',
                'Gerente',
                'Cobrançaa'
        ));
        Auth::allow('menuPessoal', array(
                'Pessoal'
        ));

        Auth::allowAllProfiles('menuSistema');
        Auth::deny('menuSuporte', array('Administrador', 'menuE-commerce', ''));

        $this->set('menu', $menu);

    }


}
