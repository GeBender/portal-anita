<?php
Requirer::file('Core.Model');

class PrecosEPrazosModel extends Model
{

    public $table = "frete_precos_e_prazos";

    public $PK = 'id';

    public $order = "id";

    public $direction = "ASC";

    public $pageSize = 1000;

    public $belongsTo = array(
            "Localidades" => array(
                    "T" => "frete_localidades",
                    "PK" => "id",
                    "FK" => "localidade_id"
            )
    );

    public $fields = array(
            "ROUND(AVG(valor), 2) AS media"
    );


}
