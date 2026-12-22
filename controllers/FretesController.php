<?php
Requirer::file('Core.Controller');

class FretesController extends Controller
{

    public $allow = "E-commerce";


    public function __construct()
    {
        Cupcake::set("no_visible_elements", false);
        parent::__construct();

    }


    public function index()
    {
        $this->restrito();
        $this->usesElementBusca();

        $this->uses("RegrasDeFrete");
        $this->set("regras", $this->RegrasDeFrete->getRegras());

        $this->uses("Localidades");
        $this->set("localidades", $this->Localidades->getLocalidades());

        $this->render('fretes.index');

    }


    public function usesElementBusca()
    {
        Cupcake::usesHelper("Form");

        $this->uses("Localidades");
        $this->set("consultaLocalidades", $this->Localidades->getLocalidadesSimples());

    }


    public function sqlFretesFbits()
    {
        set_time_limit(0);
        $filename = "server/php/files/fretesFbits.csv";

        Cupcake::save("sqlFretesFbits.sql");

        $handle = fopen($filename, "r");
        $conteudo = fread($handle, filesize($filename));
        $conteudo = explode("\n", $conteudo);
        $i = 0;

        echo "TRUNCATE frete_precos_e_prazos;\n\n";
        foreach ($conteudo as $row) {
            $i++;
            $data = explode(";", $row);
            $data[5] = $this->Sql->toFloat($data[5]);

            $localidade = $this->defineLocalidade($data[1], $data[2]);
            echo "INSERT INTO frete_precos_e_prazos (id, localidade_id, tipo, faixa_ini, faixa_fim, peso_ini, peso_fim, valor, prazo, valor_original, prazo_original) VALUES ({$i}, '{$localidade["id"]}', '{$data[0]}', '{$data[1]}', '{$data[2]}', '{$data[3]}', '{$data[4]}', '{$data[5]}', '{$data[11]}', '{$data[5]}', '{$data[11]}');\n";
            flush();
        }

        fclose($handle);

    }


    public function defineLocalidade($faixaIni, $faixaFim)
    {
        $this->uses("Localidades");
        $localidades = $this->Localidades->localizaPelaFaixa($faixaIni, $faixaFim);

        if (isset($localidades->result[0]) === true) {
            return $localidades->result[0];
        } else {
            $select->listAll();
            die();
        }

    }


    public function atualizarTudo()
    {
        set_time_limit(0);

        $this->uses("Localidades");
        $localidades = $this->Localidades->listAll();

        $this->uses("PrecosEPrazos");
        $desatualizados = $this->PrecosEPrazos->temDesatualizados();

        if (isset($desatualizados) === false) {
            $this->PrecosEPrazos->desatualizaTudo();
        }

        $this->atualizaLocalidades($localidades, true);
        header("location:" . Cupcake::url() . "fretes/");

    }


    public function salvar()
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');
        $this->usesPlugin("PhpToExcel");

        $this->uses("Localidades");
        $localidades = $this->Localidades->listAll();

        $this->uses("PrecosEPrazos");
        $Select = $this->PrecosEPrazos->newSelect();

        $this->PhpToExcel->setHeader(array(
                "ID" => "string",
                "CEP_INICIAL" => "string",
                "CEP_FINAL" => "string",
                "PESO_INICIAL" => "string",
                "PESO_FINAL" => "string",
                "VALOR_FRETE" => "string",
                "VALOR_PRECO" => "string",
                "VALOR_PESO" => "string",
                "DATA_INICIAL" => "string",
                "DATA_FINAL" => "string",
                "VOLUME_MAXIMO" => "string",
                "PRAZO_ENTREGA" => "string",
                "PESO_CUBADO" => "string"
        ));

        foreach ($localidades->result as $localidade) {
            $Select->setConditions(array(
                    "localidade_id = :localidade_id",
                    "status = :status"
            ), array(
                    ":status" => 1,
                    ":localidade_id" => $localidade["id"]
            ));
            $lista = $Select->listAll();
            foreach ($lista->result as $data) {
                $this->PhpToExcel->addRow(array(
                        $data["tipo"],
                        $data["faixa_ini"],
                        $data["faixa_fim"],
                        number_format($data["peso_ini"], 2, ".", ""),
                        number_format($data["peso_fim"], 2, ".", ""),
                        number_format($data["valor"], 2, ",", ""),
                        "NULL",
                        "NULL",
                        "NULL",
                        "NULL",
                        "NULL",
                        $data["prazo"],
                        "NULL"
                ));
            }
        }//end foreach

        $this->PhpToExcel->render("precos-e-prazos-" . date("Ymd"), "xlsx");

    }


    public function atualizaLocalidades($localidades, $soDesatualizados = false)
    {
        $this->uses("PrecosEPrazos");
        $this->uses("FreteConfig");
        $this->FreteConfig->load();

        foreach ($localidades->result as $localidade) {
        	$precosEPrazos = $this->PrecosEPrazos->getPorLocalidade($localidade["id"], $soDesatualizados);
        	foreach ($precosEPrazos->result as $precoEPrazo) {
        		$this->FreteConfig->setCepDestino($precoEPrazo["faixa_ini"]);
                $pesos = $this->PrecosEPrazos->getPesosOrdenados($precoEPrazo["pesos"]);
                
                foreach ($pesos as $peso) {
                    
                	$this->FreteConfig->setServicos($this->FreteConfig->converteTiposParaCodigos($precoEPrazo["tipos"]));

                    $this->FreteConfig->setPeso(($peso / 1000));
                    $precoEPrazo["peso_ini"] = $peso;

                    $correio = $this->buscaCorreio();
                    
                    foreach ($correio->CalcPrecoPrazoResult->Servicos->cServico as $servicoCorreio) {
                        $this->PrecosEPrazos->atualizaPelosCorreios($precoEPrazo, $servicoCorreio);
                    }
                }
            }
        }

    }


    public function atualizaCEP($cep)
    {
        $this->uses("PrecosEPrazos");

        $this->uses("FreteConfig");
        $this->FreteConfig->load();
        $this->FreteConfig->setCepDestino($cep);

        $this->uses("Localidades");
        $localidades = $this->Localidades->localizaPeloCEP($cep);

        foreach ($localidades->result as $localidade) {
            $precosEPrazos = $this->PrecosEPrazos->getPorLocalidade($localidade["id"]);
            foreach ($precosEPrazos->result as $precoEPrazo) {
                $pesos = $this->PrecosEPrazos->getPesosOrdenados($precoEPrazo["pesos"]);
                foreach ($pesos as $peso) {
                    $this->FreteConfig->setServicos($this->FreteConfig->converteTiposParaCodigos($precoEPrazo["tipos"]));

                    $this->FreteConfig->setPeso(($peso / 1000));
                    $precoEPrazo["peso_ini"] = $peso;

                    $correio = $this->buscaCorreio();
                    foreach ($correio->CalcPrecoPrazoResult->Servicos->cServico as $servicoCorreio) {
                        $this->PrecosEPrazos->atualizaPelosCorreios($precoEPrazo, $servicoCorreio);
                    }
                }
            }
        }

    }


    public function atualizar()
    {
        set_time_limit(0);
        $cep = str_replace("-", "", $this->identificaParametro("cep", 1));
        $this->atualizacEP($cep);

        header("location:" . Cupcake::url() . "fretes/busca-por-cep/" . $cep);

    }


    public function buscaPorCEP()
    {
        $this->usesElementBusca();
        (isset($_POST["cep"]) === true) ? $cep = $_POST["cep"] : $cep = $this->identificaParametro("cep", 1);
        $cep = str_replace("-", "", $cep);

        if ($cep === false) {
            header("location:" . Cupcake::url() . "fretes");
        }

        $this->uses("Localidades");
        $localidade = $this->Localidades->localizaPeloCep($cep);
        $this->set("localidade", $localidade->result[0]);

        $this->uses("FreteConfig");
        $this->FreteConfig->load();
        $this->FreteConfig->setCepDestino($cep);

        $returnCorreios = $this->buscaCorreio();

        $endereco = $this->buscaEndereco($cep);
        $this->set("endereco", $endereco);

        $this->uses("PrecosEPrazos");
        $this->uses("RegrasDeFrete");
        $correios = array();
        $interno = array();
        foreach ($returnCorreios->CalcPrecoPrazoResult->Servicos->cServico as $servicoCorreio) {
            $precosEPrazos = $this->PrecosEPrazos->consultaCEP($cep, $servicoCorreio->Codigo, 600);
            $correios[$precosEPrazos["tipo"]] = $servicoCorreio;
            $interno[$precosEPrazos["tipo"]] = $precosEPrazos;
            $interno[$precosEPrazos["tipo"]]["regras"] = $this->RegrasDeFrete->getRegrasAplicadas($cep, $precosEPrazos["tipo"]);

            if ($servicoCorreio->Erro === '0') {
                $testaValor = $this->RegrasDeFrete->aplicarValor($cep, $precosEPrazos["tipo"], $this->Sql->toFloat($servicoCorreio->Valor));

                (number_format($testaValor, 2, ".", "") !== number_format($precosEPrazos["valor"], 2, ".", "")) ? $validaValor = false : $validaValor = true;
                $interno[$precosEPrazos["tipo"]]["testaValor"] = $testaValor;
                $interno[$precosEPrazos["tipo"]]["validaValor"] = $validaValor;

                $testaPrazo = $this->RegrasDeFrete->aplicarPrazo($cep, $precosEPrazos["tipo"], $servicoCorreio->PrazoEntrega);
                ((string) $testaPrazo !== $precosEPrazos["prazo"]) ? $validaPrazo = false : $validaPrazo = true;

                $interno[$precosEPrazos["tipo"]]["testaPrazo"] = $testaPrazo;
                $interno[$precosEPrazos["tipo"]]["validaPrazo"] = $validaPrazo;

                $interno[$precosEPrazos["tipo"]]["precoMedio"] = false;
            } else {
                $testaValor = $this->PrecosEPrazos->getValorMedioDoEstado($precosEPrazos["localidade_id"], $servicoCorreio->Codigo, $precosEPrazos["peso_ini"]);
                ($testaValor !== $precosEPrazos["valor"]) ? $validaValor = false : $validaValor = true;
                $interno[$precosEPrazos["tipo"]]["testaValor"] = $testaValor;
                $interno[$precosEPrazos["tipo"]]["validaValor"] = $validaValor;

                $testaPrazo = $this->PrecosEPrazos->getPrazoMedioDoEstado($precosEPrazos["localidade_id"], $servicoCorreio->Codigo, $precosEPrazos["peso_ini"]);
                ($testaPrazo !== $precosEPrazos["prazo"]) ? $validaPrazo = false : $validaPrazo = true;
                $interno[$precosEPrazos["tipo"]]["testaPrazo"] = $testaPrazo;
                $interno[$precosEPrazos["tipo"]]["validaPrazo"] = $validaPrazo;

                $interno[$precosEPrazos["tipo"]]["precoMedio"] = true;
            }//end if

            if ($interno[$precosEPrazos["tipo"]]["status"] !== '1') {
                $interno[$precosEPrazos["tipo"]]["valor"] = 0;
                $interno[$precosEPrazos["tipo"]]["prazo"] = 0;
            }

            ($validaPrazo === false || $validaValor === false) ? $interno[$precosEPrazos["tipo"]]["atualizado"] = false : $interno[$precosEPrazos["tipo"]]["atualizado"] = true;
        }//end foreach

        $this->set("correios", $correios);
        $this->set("interno", $interno);

        $this->render('fretes.buscaPorCep');

    }


    public function buscaCorreio()
    {
    	Requirer::file('Core.WebService');
        WebService::intermitente(10);
        WebService::connect('http://ws.correios.com.br/calculador/CalcPrecoPrazo.asmx?WSDL');

        $erro = "999";
        while ($erro == "999") {
            $configs = $this->FreteConfig->getConfig();
            
            $response = WebService::getResponse("CalcPrecoPrazo", $configs);
            if (is_array($response->CalcPrecoPrazoResult->Servicos->cServico) === false) {
                $response->CalcPrecoPrazoResult->Servicos->cServico = array(
                        $response->CalcPrecoPrazoResult->Servicos->cServico
                );
            }

            $erro = false;
            foreach ($response->CalcPrecoPrazoResult->Servicos->cServico as $servico) {
                if ($servico->Erro === "999") {
                    $erro = $servico->Erro;
                }
            }

            $cep = $this->FreteConfig->getCepDestino();
            if ($erro === "999") {
                $this->FreteConfig->setCepDestino($cep + 10);
                $configs = $this->FreteConfig->getConfig();
            }
        }//end while

        return $response;

    }


    public function buscaEndereco($cep)
    {
        Requirer::file('Core.WebService');
        WebService::intermitente(10);
        WebService::connect('https://apps.correios.com.br/SigepMasterJPA/AtendeClienteService/AtendeCliente?wsdl');

        $configs = array(
                "cep" => $cep
        );
        $response = WebService::getResponse("consultaCEP", $configs);
        if (isset($response->return) === true) {
            $response->return->bairro = utf8_decode($response->return->bairro);
            $response->return->cidade = utf8_decode($response->return->cidade);
            $response->return->complemento = (isset($response->return->complemento)) ? utf8_decode($response->return->complemento) : '';
            $response->return->complemento2 = utf8_decode($response->return->complemento2);
            $response->return->end = utf8_decode($response->return->end);

            return $response->return;
        }

        return false;

    }


}

