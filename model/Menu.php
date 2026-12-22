<?php
Requirer::file('Core.Model');

class MenuModel extends Model
{

    public $table = "adm_menu";

    public $PK = 'menu_id';

    public $order = "menu_id";

    public $direction = "ASC";

    public $pageSize = 100;


    public function alvo($alvo)
    {
        if ($alvo === 'Mesma janela') {
            return "_self";
        } else if ($alvo === 'Nova janela') {
            return "_blank";
        } else if ($alvo === 'Pop-up') {
            return false;
        }

    }


}
