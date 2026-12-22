<?php
Requirer::file('Core.Model');

class LocalidadesModel extends Model
{

    public $table = "frete_localidades";

    public $PK = 'id';

    public $order = "faixa_ini";

    public $direction = "ASC";

    public $pageSize = 100;

    public $hasMany = array(
            "PrecosEPrazos"
    );


}
