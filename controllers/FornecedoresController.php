<?php
Requirer::file('Core.Controller');

class FornecedoresController extends Controller
{

    public $allowToAll = true;


    public function getListaSimplesSaci($field = 'sname')
    {
        $sql = "SELECT no AS id,
                    $field AS nome
                     FROM vend
                    WHERE accno1 = :accno1
                    ORDER BY $field";
        $bindValues = array(":accno1" => '02.17.03');

        $resultado = array();
        $retorno = DB::restore($sql, $bindValues, 2);
        foreach ($retorno as $linha) {
            $resultado[$linha["id"]] = $linha["nome"];
        }

        return $resultado;

    }


    public function getFornecedor($id)
    {
        $sql = 'SELECT no AS id,
                    sname AS nome
                     FROM vend
                    WHERE no = :id
                    ORDER BY sname';
        $bindValues = array(":id" => $id);

        $retorno = DB::restore($sql, $bindValues, 2);
        return $retorno[0];

    }


}
