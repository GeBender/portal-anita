<?php
Requirer::file('Core.Controller');

class UsuariosController extends Controller
{

    public $allowToAll = true;


    public function getToLogin($login, $senha)
    {
        $sql = "SELECT usr_id,
                       cont_nome,
                       cont_etiqueta,
                       cont_usr_login,
                       cont_email,
                       emp_id,
                       adm_usuario.tp_usr_id,
                       tp_usr_nome,
                       tp_usr_index,
                       cont_lojas,
                       cont_centros_lucro
                  FROM adm_usuario
                  JOIN adm_user_tipo ON adm_usuario.tp_usr_id = adm_user_tipo.tp_usr_id
                 WHERE cont_usr_login = :login
                   AND cont_usr_senha = PASSWORD(:senha)
                   AND cont_status = :status";

        $bindValues = array(
                ":login" => $login,
                ":senha" => $senha,
                ":status" => true);
        $resultado = array();

        $retorno = DB::restore($sql, $bindValues);
        if (isset($retorno[0]) === true) {
            return $retorno[0];
        } else {
            return false;
        }

    }


    public function getToLoginPeloId($id)
    {
        $sql = "SELECT usr_id,
                       cont_nome,
                       cont_etiqueta,
                       cont_email,
                       cont_usr_login,
                       emp_id,
                       adm_usuario.tp_usr_id,
                       tp_usr_nome,
                       tp_usr_index,
                       cont_lojas,
                       cont_centros_lucro
                  FROM adm_usuario
                  JOIN adm_user_tipo ON adm_usuario.tp_usr_id = adm_user_tipo.tp_usr_id
                 WHERE usr_id = :id
                   AND cont_status = :status";

        $bindValues = array(
                ":id" => $id,
                ":status" => true);
        $resultado = array();

        $retorno = @DB::restore($sql, $bindValues);
        if (isset($retorno[0]) === true) {
            return $retorno[0];
        } else {
            return false;
        }

    }


}
