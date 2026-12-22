<?php
Requirer::file("plugins.SPC.RegistroSPC");

class ResultSPC extends SimpleXMLElement
{

    public $solicitante;

    public $consulta;

    public $qtdRegistros;

    public $qtdRegistrosSolicitante;

    public $score;


    public function countRegistrosDoSolicitante()
    {
        $associadoSolicitante = $this->getAssociadoSolicitante();

        $debitos = (@$this->RESPOSTA->{"REGISTRO-ACSP-SPC"}->{"SPC-122-DADOS"}->{"SPC-125-DEBITO"}) ? $this->RESPOSTA->{"REGISTRO-ACSP-SPC"}->{"SPC-122-DADOS"}->{"SPC-125-DEBITO"} : array();
        $i = 0;
        foreach ($debitos as $v) {
            if ($this->comparaAssociadoSolicitante($v->{"SPC-125-INFORMANTE"} . '', $associadoSolicitante)) {
                $i++;
            }
        }

        return $i;

    }


    public function getRegistrosDoContrato($loja, $contrato)
    {
        $associadoSolicitante = $this->getAssociadoSolicitante();
        $debitos = (@$this->RESPOSTA->{"REGISTRO-ACSP-SPC"}->{"SPC-122-DADOS"}->{"SPC-125-DEBITO"}) ? $this->RESPOSTA->{"REGISTRO-ACSP-SPC"}->{"SPC-122-DADOS"}->{"SPC-125-DEBITO"} : array();

        foreach ($debitos as $v) {
            if ($this->comparaAssociadoSolicitante($v->{"SPC-125-INFORMANTE"} . '', $associadoSolicitante) && $this->comparaContrato($v->{"SPC-125-CONTRATO"} . '', $loja, $contrato)) {
                return new RegistroSPC($v);
            }
        }

    }


    public function getRegistros()
    {
        $debitos = (@$this->RESPOSTA->{"REGISTRO-ACSP-SPC"}->{"SPC-122-DADOS"}->{"SPC-125-DEBITO"}) ? $this->RESPOSTA->{"REGISTRO-ACSP-SPC"}->{"SPC-122-DADOS"}->{"SPC-125-DEBITO"} : array();

        $registros = array();
        foreach ($debitos as $v) {
            $registroSPC = new RegistroSPC($v);
            $registros[] = $registroSPC->dados;
        }

        return $registros;

    }


    public function getAssociadoSolicitante()
    {
        return $this->RESPOSTA->{"ASSOCIADO-SOLICITANTE"};

    }


    public function comparaAssociadoSolicitante($spc, $associado)
    {
        if (strpos($spc, "/" . $associado)) {
            return true;
        }

        return false;

    }


    public function comparaContrato($spc, $loja, $contrato)
    {
        $spc = explode("-", $spc);
        $spc = $spc[0];

        if ($spc == $contrato || $spc == $loja . "." . $contrato) {
            return true;
        }
        return false;

    }


    public function getRegistrosDoSolicitante()
    {
        $associadoSolicitante = $this->getAssociadoSolicitante();

        $debitos = (@$this->RESPOSTA->{"REGISTRO-ACSP-SPC"}->{"SPC-122-DADOS"}->{"SPC-125-DEBITO"}) ? $this->RESPOSTA->{"REGISTRO-ACSP-SPC"}->{"SPC-122-DADOS"}->{"SPC-125-DEBITO"} : array();
        $registros = array();

        foreach ($debitos as $v) {
            if ($this->comparaAssociadoSolicitante($v->{"SPC-125-INFORMANTE"} . '', $associadoSolicitante)) {
                $registros[] = new RegistroSPC($v);
            }
        }
        return $registros;

    }


    public function naoTemResposta()
    {
        return ($this->RESPOSTA->{"RESPOSTA-RETORNO"}->{"STATUS-RESPOSTA"} . '' != 0) ? $this->RESPOSTA->{"RESPOSTA-RETORNO"}->{"MENSAGEM-RESPOSTA"} . '' : false;

    }


    public function getInformante()
    {
        return $this->{'SPC-125-INFORMANTE'};

    }


    public function getValor()
    {
        return $this->{'SPC-125-VALOR'};

    }


    public function getDataDisponivel()
    {
        return $this->getData($this->{'SPC-125-DISPONIVEL'});

    }


    public function getDataOcorrencia()
    {
        return $this->getData($this->{'SPC-125-OCORRENCIA'});

    }


    public function getData($data)
    {
        $ano = substr($data, 0, 4);
        $mes = substr($data, 4, 2);
        $dia = substr($data, 6, 2);

        return "{$dia}/{$mes}/{$ano}";

    }


}
