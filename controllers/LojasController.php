<?php

/**
 * CupcakePHP : Rapid and Tast Development Framework.
 *
 * PHP version 5.4.12
 *
 * @category  Controller
 * @package   ClientApp
 * @author    Ge Bender <gesianbender@gmail.com>
 * @copyright 2014 - Cupcake Project
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 * @version   GIT: <git_id>
 * @link      http://cupcakephp.com.br
 */
Requirer::file('Core.Controller');

class LojasController extends Controller
{

    public $allowToAll = true;

    public $excludeRanking = array(
        36,
        0,
        50,
        20,
        3,
        7
    );


    /**
     * Retorna uma lista de lojas agrupadas por um id, somente com nome
     *
     * @param string $chave
     * @param string $campo
     * @return multitype:Ambigous <mixed>
     */
    public function getListaSimples($chave = "emp_id", $campo = 'emp_nome')
    {
        $lojas = $this->newSelect(array(
            'conditions' => array(
                'emp_status IN (\'Ativo\', \'Extra\')'
            )
        ))->listAll();

        $resultado = array();
        foreach ($lojas->result as $loja) {
            $resultado[$loja[$chave]] = $loja[$campo];
        }

        return $resultado;
    }

    public function getListaSimplesCompras($chave = "emp_id", $campo = 'emp_nome')
    {
        $lojas = $this->newSelect(array(
            'conditions' => array(
                "emp_status_compra = 'Ativo'"
            ),
            'debug' => true
        ))->listAll();

        $resultado = array();
        foreach ($lojas->result as $loja) {
            $resultado[$loja[$chave]] = $loja[$campo];
        }

        return $resultado;
    }


    public function getPorGrupo($grupos)
    {
        $conditions = [
            'emp_status IN (\'Ativo\',\'Extra\')',
            'emp_data <= \'' . date('Y-m-d') . '\''
        ];

        if ($grupos !== "0") {
            $conditions[] = 'emp_grupo IN(' . $grupos . ')';
        } else {
            $conditions[] = 'emp_grupo NOT IN( 0,4 )';
        }

        $lojas = $this->newSelect([
            'conditions' => $conditions
        ])->listAll();

        return $lojas->result;
    }


    /**
     * Retorna uma loja
     *
     * @param int $id
     * @param string $chave
     *
     * @return array
     */
    public function getLoja($id, $chave = "emp_id")
    {
        $loja = $this->newSelect(array(
            'conditions' => array(
                'emp_status = \'Ativo\'',
                $chave . ' = ' . $id
            )
        ))->listAll();

        return $loja->result[0];
    }

    public function getLojaPorIdStiloACard($id)
    {
        $loja = $this->newSelect(array(
            'conditions' => array(
                "id_stiloa_card = " . $id
            )
        ))->listAll();

        return $loja->result[0];
    }



    /**
     * Retorna uma lista de lojas agrupadas por um id
     *
     * @param string $chave
     * @return multitype:Ambigous <mixed>
     */
    public function getLista($chave = "emp_id")
    {
        $lojas = $this->newSelect(array(
            'conditions' => array(
                'emp_status = \'Ativo\''
            )
        ))->listAll();

        $resultado = array();
        foreach ($lojas->result as $loja) {
            $resultado[$loja[$chave]] = $loja;
        }

        return $resultado;
    }


    /**
     * Retorna uma lista de lojas agrupadas por um id, excluindo algumas
     *
     * @param string $chave
     * @return multitype:Ambigous <mixed>
     */
    public function getListaRanking($mes, $ano, $grupo = '1,5')
    {
        $conditions = array(
            'emp_status = \'Ativo\'',
            'emp_data <= \'' . $ano . '-' . $mes . '-01\''
        );

        // $grupo = ($grupo === '1') ? '1,5' : $grupo;
        // $grupo = ($grupo === '2') ? '2,6' : $grupo;

        if ($grupo !== '0') {
            $conditions[] = 'emp_grupo IN(' . $grupo . ')';
        }

        $lojas = $this->newSelect(array(
            'conditions' => $conditions
        ))->listAll();

        $resultado = array();
        foreach ($lojas->result as $loja) {
            $resultado[$loja['saci_id']] = $loja;
        }

        return $resultado;
    }


    public function getSiglasPorCidade()
    {
        $Sql = $this->newSelect();
        $Sql->addCondition("emp_status = 'Ativo'");

        $lojas = $Sql->listAll();
        return $lojas;
    }


    public function getListaPorPrazoDeNegativacao()
    {
        $sql = "SELECT emp_nome,
                       emp_prazo_negativacao,
                       CONCAT(emp_prazo_negativacao, ' dias') AS label
                  FROM crm_empresa
                 WHERE emp_status = :emp_status
              GROUP BY emp_prazo_negativacao";
        $bindValues = array(
            ":emp_status" => 'Ativo'
        );

        $resultado = array();
        $retorno = DB::restore($sql, $bindValues);
        foreach ($retorno as $linha) {
            $resultado[$linha["emp_prazo_negativacao"]] = $linha["label"];
        }

        return $resultado;
    }


    public function getIdsPeloPrazoDeNegativacao($prazoNegativacao)
    {
        $sql = "SELECT GROUP_CONCAT(saci_id SEPARATOR ',') AS ids
                  FROM crm_empresa
                 WHERE emp_status = :emp_status
                   AND emp_prazo_negativacao = :prazoNegativacao
              GROUP BY emp_prazo_negativacao";
        $bindValues = array(
            ":emp_status" => 'Ativo',
            ":prazoNegativacao" => $prazoNegativacao
        );

        $retorno = DB::restore($sql, $bindValues);
        return explode(",", $retorno[0]["ids"]);
    }


    public function getLojasEPrazosDeNegativacao($chave = "saci_id")
    {
        $sql = "SELECT {$chave} AS id, emp_prazo_negativacao
                  FROM crm_empresa
                 WHERE emp_status = :emp_status";
        $bindValues = array(
            ":emp_status" => 'Ativo'
        );

        $resultado = array();
        $retorno = DB::restore($sql, $bindValues);
        foreach ($retorno as $linha) {
            $resultado[$linha["id"]] = $linha["emp_prazo_negativacao"];
        }

        return $resultado;
    }
}
