<?php
Requirer::file('Core.Controller');

class PermissoesController extends Controller
{

    public $allowToAll = true;


    public function getItensDoMenu($menuId)
    {
        $Select = $this->newSelect();
        $Select->addConditions(array(
                "per_status = :per_status",
                "menu_id = :menu_id"
        ), array(
                ":per_status" => "Ativo",
                ":menu_id" => $menuId
        ));
        $Select->addJoins(array(
                "PerfilPermissao" => array(
                        "T" => "adm_tipo_permissao",
                        "PK" => "per_id",
                        "conditions" => "AND tp_usr_id = " . Cupcake::$userSession["tp_usr_id"]
                )
        ));
        $lista = $Select->listAll();
        return $lista->result;

    }


}
