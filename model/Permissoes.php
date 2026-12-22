<?php
Requirer::file('Core.Model');

class PermissoesModel extends Model
{

    public $table = "adm_permissao";

    public $PK = 'per_id';

    public $order = "per_ordem";

    public $direction = "ASC";

    public $pageSize = 100;

    public $fields = array(
            "per_nome_singular",
            "per_icone"
    );

}
