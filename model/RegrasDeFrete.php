<?php
Requirer::file('Core.Model');

class RegrasDeFreteModel extends Model
{

    public $table = "frete_regras";

    public $order = "id";

    public $direction = "ASC";

    public $pageSize = 100;

    public $belongsTo = array(
            "Localidades" => array(
                    "T" => "frete_localidades",
                    "PK" => "id",
                    "FK" => "localidade_id"
            )
    );


}
