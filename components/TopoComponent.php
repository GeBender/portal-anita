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

class TopoComponent extends Component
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
                    'link' => Cupcake::url(),
                    'icon' => 'fa-home',
                    'class' => ''
                ),
                'Pops' => array(
                    'link' => "https://tobelli.notion.site/Pops-e-Materiais-de-Apoio-d7b075f771dc4311a3223041e250f5b2?pvs=4",
                    'icon' => 'fa-info-circle',
                    'class' => ''
                ),
                'Manuais' => array(
                    'link' => "https://tobelli.notion.site/Pops-e-Materiais-de-Apoio-d7b075f771dc4311a3223041e250f5b2?pvs=4",
                    'icon' => 'fa-book',
                    'class' => ''
                ),
                'Documentos' => array(
                    'link' => Cupcake::url() . 'documentos',
                    'icon' => 'fa-files-o',
                    'class' => ''
                ),
                'Links úteis' => array(
                    'link' => "https://tobelli.notion.site/Links-teis-ec402a012f504b79a82e909cd95e6b3b",
                    'icon' => 'fa-link',
                    'class' => ''
                ),
                'Suporte' => array(
                    'link' => 'https://tobelli.tomticket.com',
                    'icon' => 'fa-life-ring',
                    'class' => ''
                ),
                'Admin Conteúdo' => array(
                    'link' => Cupcake::url() . 'conteudo',
                    'icon' => 'fa-cogs',
                    'class' => ''
                ),
            ),
            'Analytics' => array(
                'Vendas' => array(
                    'link' => Cupcake::url() . 'analytics/vendas',
                    'icon' => 'preto fa fa-line-chart black',
                    'class' => 'load-modal'
                ),
            ),
            'Estoque' => array(
                'Gerar Preços' => array(
                    'link' => Cupcake::url() . 'estoque/gera-precos',
                    'icon' => 'preto fa fa-ticket black',
                    'class' => 'load-modal'
                ),
                'Etiquetas' => array(
                    'link' => Cupcake::url() . 'estoque/etiquetas',
                    'icon' => 'fa-tags black',
                    'class' => 'load-modal'
                ),
                'Consultar' => array(
                    'link' => Cupcake::url() . 'estoque/consultar',
                    'icon' => 'fa-map-marker black',
                    'class' => 'load-modal'
                )
            ),
            'Compras' => array(
                'Início' => array(
                    'link' => Cupcake::url() . 'compras',
                    'icon' => 'icon-home',
                    'class' => 'load-modal'
                ),
                'Carteira de compras' => array(
                    'link' => Cupcake::url() . 'compras/carteira-de-compras',
                    'icon' => 'fa-briefcase',
                    'class' => 'load-modal'
                ),
                'Fluxo de caixa' => array(
                    'link' => Cupcake::url() . 'compras/fluxo-de-caixa',
                    'icon' => 'icon-retweet',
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
                ),
                'Criador de e-mails' => array(
                    'link' => Cupcake::url() . 'ecommerce/mailmkt',
                    'icon' => 'icon-envelope',
                    'class' => 'load-modal'
                ),
                'Produtos' => array(
                    'link' => Cupcake::url() . 'ecommerce/produtos',
                    'icon' => 'fa fa-archive black',
                    'class' => 'load-modal'
                )
            ),
            'Pessoal' => array(
                'Definições de saláio' => array(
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
                    'link' => Cupcake::url() . 'vendas/resultado-ranking/1,5',
                    'icon' => 'icon-align-justify',
                    'class' => 'load-modal'
                ),
                'Resultado sub-gerêcia' => array(
                    'link' => Cupcake::url() . 'vendas/resultado-ranking-sub/1,5',
                    'icon' => 'icon-align-justify',
                    'class' => 'load-modal'
                ),
                'Recuperação de pagamentos' => array(
                    'link' => Cupcake::url() . 'pessoal/recupera-pagmaentos',
                    'icon' => 'icon-book',
                    'class' => 'load-modal'
                )
            ),
            'Indicadores' => array(
                'Vendas' => array(
                    'link' => Cupcake::url() . 'vendas/planejamento-anual',
                    'icon' => 'icon-align-justify',
                    'class' => 'load-modal'
                ),
                'CP' => array(
                    'link' => Cupcake::url() . 'vendas/planejamento-anual-cp',
                    'icon' => 'icon-align-justify',
                    'class' => 'load-modal'
                ),
                'CJ' => array(
                    'link' => Cupcake::url() . 'vendas/planejamento-anual-cj',
                    'icon' => 'icon-align-justify',
                    'class' => 'load-modal'
                ),
                'Ativação' => array(
                    'link' => Cupcake::url() . 'vendas/planejamento-anual-ativacao',
                    'icon' => 'icon-align-justify',
                    'class' => 'load-modal'
                ),
                'Seguro' => array(
                    'link' => Cupcake::url() . 'vendas/planejamento-anual-seguro',
                    'icon' => 'icon-align-justify',
                    'class' => 'load-modal'
                ),
            ),
            'Vendas' => array(
                'Solicitação de pagamento' => array(
                    'link' => Cupcake::url() . 'solicita-pagamento',
                    'icon' => 'fa-shopping-cart black',
                    'class' => 'load-modal'
                ),
                'Ranking mensal' => array(
                    'link' => Cupcake::url() . 'vendas',
                    'icon' => 'icon-align-justify',
                    'class' => 'load-modal'
                ),
                'Ranking diáio' => array(
                    'link' => Cupcake::url() . 'vendas/hoje/0',
                    'icon' => 'icon-calendar',
                    'class' => 'load-modal'
                ),
                'Cartão Diário' => array(
                    'link' => Cupcake::url() . 'vendas/cartao-diario',
                    'icon' => 'fa-credit-card black preto',
                    'class' => 'load-modal'
                ),
                'Cartão Mensal' => array(
                    'link' => Cupcake::url() . 'vendas/cartao-mensal',
                    'icon' => 'fa-credit-card black preto',
                    'class' => 'load-modal'
                ),
                'Compras' => array(
                    'link' => Cupcake::url() . 'vendas/compras',
                    'icon' => 'fa-truck black',
                    'class' => 'load-modal'
                )
            ),
            'Cartão' => array(
                'Situação Cartão' => array(
                    'link' => Cupcake::url() . 'crediario/consultar-cartao',
                    'icon' => 'icon-credit-card',
                    'class' => 'load-modal'
                ),
                'Situação Cliente' => array(
                    'link' => Cupcake::url() . 'crediario/consultar-cliente',
                    'icon' => 'icon-user',
                    'class' => 'load-modal'
                ),
                // 'Aumentar limite' => array(
                //         'link' => Cupcake::url() . 'crediario/aumentar-limite',
                //         'icon' => 'fa-credit-card black preto',
                //         'class' => 'load-modal'),
                'Situação Fatura' => array(
                    'link' => Cupcake::url() . 'crediario/consultar-fatura',
                    'icon' => 'icon-barcode',
                    'class' => 'load-modal'
                ),
                'seguros' => array(
                    'link' => Cupcake::url() . 'vendas/consultar-seguro',
                    'icon' => 'icon-list',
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
                'Salvar cotas de compra' => array(
                    'link' => Cupcake::url() . 'compras-cota/editar',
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
            'Compras',
            'Gerente'
        ));
        Auth::allow('menuIntranet', array(
            'Compras',
            'Gerente',
            'Cobrança',
            'Sub-gerente',
            'E-commerce',
            'Crediáio',
            'Mesa de créito',
            'Pessoal'
        ));
        Auth::allow('menuEstoque', array(
            'Compras',
            'Gerente',
            'Cobrança',
            'Sub-gerente',
            'E-commerce',
            'Crediário',
            'Mesa de crédito',
            'Pessoal'
        ));
        Auth::allow('menuSistema', array(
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
            'Sub-gerente',
            'Pessoal'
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
        Auth::allow('menuCartão', array(
            'Crediário',
            'Mesa de crédito',
            'Gerente',
            'Cobrança'
        ));
        Auth::allow('menuPessoal', array(
            'Pessoal'
        ));

        Auth::deny('menuSuporte', 'Administrador');
        $this->set('menu', $menu);
    }
}
