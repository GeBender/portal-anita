<?php
Requirer::file('Core.Controller');

class PrecosEPrazosController extends Controller
{

    public $allowToAll = true;


    public function temDesatualizados()
    {
        $Select = $this->newSelect();
        $Select->addCondition("atualizado <> :desatualizados", array(
                ":desatualizados" => "1"
        ));

        $result = $Select->listAll();
        return (bool) count($result->result);

    }


    public function desatualizaTudo()
    {
        $Select = $this->newUpdate();
        $Select->setField("atualizado = :atualizado");
        $Select->setBindValue(array(
                ":atualizado" => 0
        ));

        $Select->run();

    }


    public function getPorLocalidade($localidadeId, $soDesatualizados = false)
    {
        $SelectPP = $this->newSelect();
        $SelectPP->addFields(array(
                "localidade_id",
                "PrecosEPrazos.faixa_ini",
                "PrecosEPrazos.faixa_fim",
                "GROUP_CONCAT(DISTINCT(peso_ini) SEPARATOR ',') AS pesos",
                "GROUP_CONCAT(DISTINCT(tipo) SEPARATOR ',') AS tipos"
        ));

        $SelectPP->setCondition("localidade_id = :localidadeId", array(
                ":localidadeId" => $localidadeId
        ));
        if ((bool) $soDesatualizados === true) {
            $SelectPP->addCondition("atualizado IS NULL OR atualizado = 0 OR atualizado = '0'");
        }

        $SelectPP->setOptions(array(
                "GROUP BY" => "PrecosEPrazos.faixa_ini"
        ));
        $precosEPrazos = $SelectPP->listAll();

        return $precosEPrazos;

    }


    public function getPesosOrdenados($pesos)
    {
        $pesos = explode(",", $pesos);
        sort($pesos);

        return $pesos;

    }


    public function atualizaPelosCorreios($precoEPrazo, $servicoCorreio)
    {
        $this->uses("RegrasDeFrete");
        $this->uses("Localidades");

        $Update = $this->NewUpdate(['debug' => true]);
        ((int) $servicoCorreio->Erro === 99) ? $atualizado = false : $atualizado = true;

        $Update->setFields(array(
                "status = :status",
                "msg = :msg",
                "erro = :erro",
                "atualizado = :atualizado",
                "data_atualizacao = :dataAtualizacao",
                "valor = :valor",
                "valor_original = :valor_original",
                "prazo = :prazo",
                "prazo_original = :prazo_original"
        ));
        $Update->setBindValues(array(
                ":status" => $this->getStatusByResponse($servicoCorreio),
                ":msg" => $this->getMsgByResponse($servicoCorreio),
                ":erro" => $servicoCorreio->Erro,
                ":atualizado" => $atualizado
        ));

        if ((bool) $servicoCorreio->Erro === false) {
            $Update->addBindValues(array(
                    ":valor_original" => $this->Sql->toFloat($servicoCorreio->Valor),
                    ":valor" => $this->RegrasDeFrete->aplicarValor($precoEPrazo["faixa_ini"], $this->converteCodigoParaTipoDeServico($servicoCorreio->Codigo), $this->Sql->toFloat($servicoCorreio->Valor)),
                    ":prazo_original" => $servicoCorreio->PrazoEntrega,
                    ":prazo" => $this->RegrasDeFrete->aplicarPrazo($precoEPrazo["faixa_ini"], $this->converteCodigoParaTipoDeServico($servicoCorreio->Codigo), $servicoCorreio->PrazoEntrega)
            ));
        } else {
            $Update->addBindValues(array(
                    ":valor_original" => '0',
                    ":valor" => $this->getValorMedioDoEstado($precoEPrazo["localidade_id"], $servicoCorreio->Codigo, $precoEPrazo["peso_ini"]),
                    ":prazo_original" => '0',
                    ":prazo" => $this->getPrazoMedioDoEstado($precoEPrazo["localidade_id"], $servicoCorreio->Codigo, $precoEPrazo["peso_ini"])
            ));
        }

        $Update->setConditions(array(
                "faixa_ini = :faixa_ini",
                "peso_ini = :peso_ini",
                "tipo = :tipo",
                "localidade_id = :localidade_id"
        ));
        $Update->addBindValues(array(
                ":faixa_ini" => $precoEPrazo["faixa_ini"],
                ":peso_ini" => $precoEPrazo["peso_ini"],
                ":tipo" => $this->converteCodigoParaTipoDeServico($servicoCorreio->Codigo),
                ":localidade_id" => $precoEPrazo["localidade_id"],
                ":dataAtualizacao" => date("Y-m-d H:i:s")
        ));

        $return = $Update->run();
        return $return;

    }


    public function getValorMedioDoEstado($localidadeId, $tipo, $peso)
    {
        $Select = $this->newSelect();
        $Select->addConditions(array(
                "localidade_id = :localidadeId",
                "tipo = :tipo",
                "peso_ini = :peso_ini"
        ), array(
                ":localidadeId" => $localidadeId,
                ":tipo" => $this->converteCodigoParaTipoDeServico($tipo),
                ":peso_ini" => $peso
        ));

        $valorMedio = $Select->listAll();
        return $valorMedio->result[0]["media"];

    }


    public function getPrazoMedioDoEstado($localidadeId, $tipo, $peso)
    {
        $Select = $this->newSelect();
        $Select->addConditions(array(
                "localidade_id = :localidadeId",
                "tipo = :tipo",
                "peso_ini = :peso_ini"
        ), array(
                ":localidadeId" => $localidadeId,
                ":tipo" => $this->converteCodigoParaTipoDeServico($tipo),
                ":peso_ini" => $peso
        ));

        $valorMedio = $Select->listAll();
        return $valorMedio->result[0]["media"];

    }


    public function getStatusByResponse($response)
    {
        if ((bool) $response->Erro === false || (int) $response->Erro === 0 || (int) $response->Codigo !== 81019) {
            return true;
        } else {
            return false;
        }

    }


    public function getMsgByResponse($response)
    {
        if ((int) $response->Codigo === 81019 && (bool) $response->Erro === true) {
            return "E-sedex com erro, serviço inativado.";
        } else if ((int) $response->Codigo !== 81019 && (bool) $response->Erro === true) {
            return "Serviço básico com erro, adotado preço médio.";
        } else {
            return utf8_decode($response->MsgErro);
        }

    }


    public function converteCodigoParaTipoDeServico($codigo)
    {
        $codigos = array(
                4596 => "Encomenda PAC",
                4553 => "Sedex"
        );

        return $codigos[$codigo];
    }


    public function consultaCEP($cep, $correioCodigo, $peso)
    {
        $select = $this->newSelect();
        $select->addField('PrecosEPrazos.*');
        $select->addConditions(array(
                ":faixa_ini BETWEEN PrecosEPrazos.faixa_ini AND PrecosEPrazos.faixa_fim",
                ":faixa_fim BETWEEN :faixa_ini AND :faixa_fim",
                "tipo = :tipo",
                ":peso_ini BETWEEN PrecosEPrazos.peso_ini AND PrecosEPrazos.peso_fim",
                ":peso_fim BETWEEN :peso_ini AND :peso_fim"
        ), array(
                ":faixa_ini" => $cep,
                ":faixa_fim" => $cep,
                ":tipo" => $this->converteCodigoParaTipoDeServico($correioCodigo),
                ":peso_ini" => $peso,
                ":peso_fim" => $peso
        ));
        $precoEPrazo = $select->listAll();

        return $precoEPrazo->result[0];

    }


}


?>