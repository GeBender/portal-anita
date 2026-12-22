<?php
Requirer::file('Core.Controller');

class MenuController extends Controller
{

    public $allowToAll = true;


    public function getMenu()
    {
        $menu = array(
                "Compras" => array(
                        "Início" => array(
                                "link" => Cupcake::url() . "compras",
                                "icone" => "icon-home"
                        ),
                        "Compras em aberto" => array(
                                "link" => Cupcake::url() . "compras/listar/0/Em+aberto",
                                "icone" => "icon-info-sign"
                        ),
                        "Compras feitas" => array(
                                "link" => Cupcake::url() . "compras/listar/0/Pedido+feito",
                                "icone" => "icon-folder-close"
                        )
                ),
                "E-commerce" => array(
                        "Fretes, preços e prazos" => array(
                                "link" => "fretes",
                                "icone" => "icon-plane"
                        )
                ),
                "Cobrança" => array(
                        "Início" => array(
                                "link" => Cupcake::url() . "crediario",
                                "icone" => "icon-home"
                        ),
                        "Mesa de crédito" => array(
                                "link" => Cupcake::url() . "clientes",
                                "icone" => "icon-eye-open"
                        ),
                        "A incluir no SPC" => array(
                                "link" => Cupcake::url() . "parcelas-do-crediario/protestaveis",
                                "icone" => "icon-bullhorn"
                        ),
                        "A retirar no SPC" => array(
                                "link" => Cupcake::url() . "parcelas-do-crediario/protestadas-pagas",
                                "icone" => "icon-thumbs-up"
                        )
                )
        );

        Auth::allow("menuCompras", array(
                "Suporte",
                "Administrador",
                "Comprador"
        ));
        Auth::allow("menuE-commerce", array(
                "Suporte",
                "Administrador",
                "E-commerce"
        ));
        Auth::allow("menuCobrança", array(
                "Suporte",
                "Administrador",
                "Cobrança"
        ));

        $this->set("menu", $menu);

    }


}
