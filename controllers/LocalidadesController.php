<?php
Requirer::file('Core.Controller');

class LocalidadesController extends Controller
{

    public $allowToAll = true;


    public function getLocalidades()
    {
        $Select = $this->newSelect();
        $Select->addFields(array("id", "regiao", "estado", "localidade", "faixa_ini"));
        $Select->addOptions(array("ORDER BY" => "id", "DIRECTION" => "ASC"));
        $localidades = $Select->listAll();

        $localidadesSimples = array();
        foreach ($localidades->result as $localidade) {
            (isset($localidade["estado"]) === true) ? $estado = $localidade["estado"]." - " : false;
            $localidadesSimples[$localidade["regiao"]][$localidade["id"].';'.$localidade["faixa_ini"]] = $estado.$localidade["localidade"];
        }

        return $localidadesSimples;

    }


    public function getLocalidadesSimples()
    {
        $Select = $this->newSelect();
        $Select->addFields(array("id", "estado", "regiao", "localidade", "faixa_ini"));
        $Select->addOptions(array("ORDER BY" => "id", "DIRECTION" => "ASC"));
        $Select->addConditions(array("estado <> ''", "localidade NOT LIKE 'Todo o estado %'"));
        $localidades = $Select->listAll();

        $localidadesSimples = array();
        foreach ($localidades->result as $localidade) {
            $localidadesSimples[$localidade["regiao"] . " - " . $localidade["estado"]][$localidade["faixa_ini"]] = $localidade["estado"] . " - " . $localidade["localidade"];
        }

        return $localidadesSimples;

    }


    public function localizaPelaFaixa($faixaIni, $faixaFim)
    {
        $Select = $this->newSelect();

        $Select->addFields(array("id", "regiao", "estado", "localidade", "(faixa_fim-faixa_ini) AS intervalo"));
        $Select->addConditions(array(":faixa_ini BETWEEN faixa_ini AND faixa_fim", ":faixa_fim BETWEEN :faixa_ini AND :faixa_fim", "localidade NOT LIKE 'Todo o estado%'", "localidade NOT LIKE 'Distrito Federal%'"), array(":faixa_ini" => $faixaIni, ":faixa_fim" => $faixaFim));
        $Select->addOptions(array("ORDER BY" => "(faixa_fim-faixa_ini)", "DIRECTION" => "ASC", "LIMIT" => '1'));
        $localidades = $Select->paginate();

        return $localidades;

    }


    public function localizaPeloCEP($cep)
    {
        return $this->localizaPelaFaixa($cep, $cep);

    }


}
