<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework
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

class CentrosDeLucroController extends Controller
{

    public $allowToAll = true;


    /**
     * Seleciona os centros de lucro
     *
     * @return array
     */
    public function getCentrosDeLucro()
    {
        $Select = $this->newSelect();
        $Select->addCondition("no LIKE '%0000'");

        $centrosDeLucro = $Select->listAll();
        return $centrosDeLucro->result;

    }


    public function getAll()
    {
        $Select = $this->newSelect();
        $centrosDeLucro = $Select->listAll();
        return $centrosDeLucro->result;

    }



    /**
     * Seleciona um centro de lucro
     *
     * @param int $id
     *
     * @return array
     */
    public function getCentroDeLucro($id)
    {
        $Select = $this->newSelect();
        $Select->addCondition('no = ' . $id);
        $centrosDeLucro = $Select->listAll();

        if (isset($centrosDeLucro->result[0]) === true) {
            return $centrosDeLucro->result[0];
        }

        return false;

    }


    /**
     * Seleciona os departamentos
     *
     * @return array
     */
    public function getDepartamentos()
    {
        $Select = $this->newSelect();
        $Select->addConditions(array(
                "no LIKE '%00'",
                "no NOT LIKE '%0000'"
        ));

        $departamentos = $Select->listAll();
        return $departamentos->result;

    }


    /**
     * Seleciona os departamentos de um centro de lucro
     *
     * @return array
     */
    public function getDepartamentosDoCentroDeLucro($cl)
    {
        $departamentos = $this->newSelect(array(
                'conditions' => array(
                        'no LIKE \'%00\'',
                        'no NOT LIKE \'%0000\'',
                        'LENGTH(no) = ' . strlen($cl),
                        'no LIKE \'' . substr($cl, 0, (strlen($cl) - 3)) . '%\''
                )
        ))->listAll();

        return $departamentos->result;

    }


    /**
     * Retorna lista agrupada
     * @return Array
     */
    public function getListaAgrupada()
    {
        $agrupadores = $this->listAgrupadores();

        $Select = $this->newSelect();
        $return = array();
        foreach ($agrupadores as $agrupador) {
            $subgrupos = $this->listSubGrupos($agrupador["cod_centro_de_lucro"], $agrupador["nome"]);
            foreach ($subgrupos as $subgrupo) {
                $return[$agrupador["nome"]][$subgrupo["cod_departamento"]] = $subgrupo["nome"];
            }
        }

        return $return;

    }


    /**
     * Retornoa a lista por departamentos
     * @return array
     */
    public function getListaSimplesDepartamentos()
    {
        $lista = $this->getDepartamentos();
        $return = array();
        foreach ($lista as $item) {
            $return[$item['cod_departamento']] = $item['nome'];
        }

        return $return;

    }


    /**
     * Retorna a lista por centros de lucro
     * @return array
     */
    public function getListaSimplesCentrosDeLucro()
    {
        $lista = $this->getCentrosDeLucro();
        $return = array();
        foreach ($lista as $item) {
            $return[$item['cod_departamento']] = ucfirst(strtolower($item['nome']));
        }

        return $return;

    }

    public function getListaSimplesAll()
    {
        $lista = $this->getAll();
        $return = array();
        foreach ($lista as $item) {
            $return[preg_replace('/0+$/', '', $item['cod_grupo'])] = ucfirst(strtolower($item['nome']));
        }

        return $return;

    }

    /**
     * Lista agrupadores
     */
    public function listAgrupadores()
    {
        $Select = $this->newSelect();
        $Select->setConditions(array(
                "bits = :bits",
                "no NOT LIKE :no1",
                "no LIKE :no2"
        ), array(
                ":bits" => "0",
                ":no1" => "%99",
                "no2" => "%0000"
        ));

        $lista = $Select->listAll();
        $lista = $this->normalizaNomes($lista);
        return $lista->result;

    }


    /**
     * Lista subgrupos
     * @param int $grupoId
     * @param string $grupoNome
     *
     * @return array
     */
    public function listSubGrupos($grupoId, $grupoNome)
    {
        $Select = $this->newSelect();
        $Select->setConditions(array(
                "bits = :bits",
                "no NOT LIKE :no1",
                "no NOT LIKE :no2",
                "no LIKE :no3"
        ), array(
                ":bits" => "0",
                ":no1" => "%99",
                "no2" => "%0000",
                "no3" => substr($grupoId, 0, 1) . "%"
        ));

        $lista = $Select->listAll();
        $lista = $this->normalizaNomes($lista);
        $lista = $this->tiraRedundancia($lista, $grupoNome);

        return $lista->result;

    }


    /**
     * Padroniza formatacao dos nomes
     *
     * @param Select $lista
     *
     * @return Select
     */
    public function normalizaNomes($lista)
    {
        foreach ($lista->result as $k => $v) {
            $lista->result[$k]['nome'] = ucfirst(strtolower(trim($lista->result[$k]['nome'])));
        }

        return $lista;

    }


    /**
     * Tira a redundancia da lista
     *
     * @param Select $lista
     * @param string $grupoNome
     *
     * @return Select
     */
    public function tiraRedundancia($lista, $grupoNome)
    {
        foreach ($lista->result as $k => $v) {
            $lista->result[$k]["nome"] = str_replace($grupoNome, "", $lista->result[$k]["nome"]);
            $lista->result[$k]["nome"] = str_replace(" - ", "", $lista->result[$k]["nome"]);
            $lista->result[$k]["nome"] = str_replace("-", "", $lista->result[$k]["nome"]);
            $lista->result[$k]["nome"] = str_replace("  ", " ", $lista->result[$k]["nome"]);
        }

        return $lista;

    }


}
