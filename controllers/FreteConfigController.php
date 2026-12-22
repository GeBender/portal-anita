<?php
Requirer::file('Core.Controller');

class FreteConfigController extends Controller
{

    public $config = array();

    public $allowToAll = true;


    public function load()
    {
        $Select = $this->newSelect();
        $lista = $Select->listAll();

        unset($lista->result[0]["id"]);

        $this->config = $lista->result[0];

    }


    public function setCepDestino($cep)
    {
        $this->config["sCepDestino"] = $cep;

    }


    public function getCepDestino()
    {
        return $this->config["sCepDestino"];

    }


    public function setPeso($peso)
    {
        $this->config["nVlPeso"] = $peso;

    }


    public function setServicos($servicos)
    {
        $this->config["nCdServico"] = $servicos;

    }


    public function getConfig($config=false)
    {
        return $this->config;

    }


    public function converteTiposParaCodigos($tipos)
    {
        $tipos = explode(",", $tipos);
        $codigos = array("Encomenda PAC" => '04596', "Sedex" => '04553');
        $return = array();
        foreach ($tipos as $tipo) {
            $return[] = $codigos[$tipo];
        }

        $return = implode(",", $return);
        return $return;

    }


}