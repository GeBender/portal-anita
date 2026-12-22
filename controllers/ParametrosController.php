<?php
Requirer::file('Core.Controller');

class ParametrosController extends Controller
{

    public $allowToAll = true;


    public function getOptions($per_id, $param_campo)
    {
        $sql = "SELECT param_opcoes
                  FROM adm_parametro
                 WHERE per_id = :per_id
                   AND param_campo = :param_campo";

        $bindValues = array(
                ":per_id" => $per_id,
                ":param_campo" => $param_campo
                );
        $resultado = array();

        $retorno = DB::restore($sql, $bindValues);
        $options = explode(",", $retorno[0]["param_opcoes"]);

        return $options;

    }


}
