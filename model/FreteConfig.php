<?php
Requirer::file('Core.Model');

class FreteConfigModel extends Model
{

    public $table = "frete_config";

    public $order = "id";

    public $direction = "ASC";

    public $pageSize = 1;


}
