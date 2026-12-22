<?php
Requirer::file("plugins.SPC.RegistroSPC");

class RegistroSPC {
	
	public $dados;
	
	public function __construct($dados) {
		$this->dados = $dados;
	}
	
	public function getContratoSemParcela() {
		$contrato = explode("-", $this->dados->{"SPC-125-CONTRATO"});
		return $contrato[0];
	}
	
	public function getValor() {
		return number_format(str_replace(",", ".", str_replace("", "", $this->dados->{"SPC-125-VALOR"}.'')), 2, ",", ".");
	}

	public function getContrato() {
		return $this->dados->{"SPC-125-CONTRATO"};
	}
	
	public function getDataOcorrencia($formato) {
		return $this->getData("SPC-125-OCORRENCIA", $formato);
	}

	public function getDataDisponivel($formato) {
		return $this->getData("SPC-125-DISPONIVEL", $formato);
	}

	public function getData($campo, $formato) {
		$data = $this->dados->{$campo}.'';
		$ano = substr($data, 0, 4);
		$mes = substr($data, 4, 2);
		$dia = substr($data, 6, 2);

		$udata = mktime(null, null, null, $mes, $dia, $ano);
		return date($formato, $udata);
	}
}
