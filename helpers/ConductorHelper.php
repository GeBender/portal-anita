<?php
Requirer::file('Core.Helper');

class ConductorHelper extends Helper
{
	public $path = '/server/Stiloacard/';

	public $dia;
	public $mes;
	public $ano;
	public $vendaFixas;
	public $ativacoes;
	public $chargeback;

	public function setFiles($dia, $mes, $ano) {
		$this->dia = $dia;
		$this->mes = $mes;
		$this->ano = $ano;
		$this->vendaFixas = $this->getFileContent('vendafixas', $dia, $mes, $ano);
		$this->ativacoes = $this->getFileContent('ativacoes_', $dia, $mes, $ano);
		$this->chargeback = $this->getFileContent('chargeback_', $dia, $mes, $ano);
	}

	public function getFileContent($tipo, $dia, $mes, $ano) {
		$dia = ($dia != "") ? str_pad($dia,2,"0",STR_PAD_LEFT) : "";
		$mes = str_pad($mes,2,"0",STR_PAD_LEFT);
		$ano = (string) $ano;
		$file = $tipo.$dia.$mes.$ano.'.csv';
		
		ini_set('user_agent','Mozilla/4.0 (compatible; MSIE 6.0)'); 
		$dir = dirname(__DIR__);
		$host = $dir . $this->path;
		$conteudo = @file_get_contents($host.$file);
		$backup = false;
		if ((bool) $conteudo === false) {

			$marketpayDir = "/var/www/cpd/uploads/";
			// $host = $dir . $marketpayDir;
			// $file = $tipo."_".$dia.$mes.$ano.'.csv';
			// dbg($host.$file);
			$conteudo = file_get_contents($marketpayDir.$file);
			$backup = true;
		}
		$separator = ($tipo == "ativacoes_" || "chargeback_") ? "," : ";";
		$conteudo = $this->extractContent($conteudo, $backup, $separator);
		return $conteudo;
	}

	public function extractContent($conteudo, $backup=false, $separator=";") {
		if (!strstr($conteudo, "Fatal error")) {
      		$conteudo = explode("\n", $conteudo);
			if(trim($conteudo[0]) === '<!DOCTYPE HTML>') {
				return false;
			}

			array_shift($conteudo);

			$return = array();
			foreach ($conteudo as $value) {
				$dados = explode($separator, $value);
				$id_stiloacard = (int) trim($dados[0]);
				array_shift($dados);
				if(!$return[$id_stiloacard]) {
					$return[$id_stiloacard] = [];
				}
				@$return[$id_stiloacard][] = $dados;
	    	}
	    	return $return;
    	}
    return false;
	}

	public function ehValido() {
		if ($this->vendaFixas and $this->ativacoes) {
			return true;
		}

		return false;
	}

	public function getVendas($loja) {
		if ($this->vendaFixas) {
			foreach ($this->vendaFixas as $k => $v) {
				if($k == $loja) {
					return (float) trim(str_replace(",", ".", $v[0]));
	      }
			}
		}

		return 0;
	}

	public function getFixas($loja) {
		if ($this->vendaFixas) {
			foreach ($this->vendaFixas as $k => $v) {
				if($k == $loja) {
					return (float) trim(str_replace(",", ".", $v[1]));
	      }
			}
		}

		return 0;
	}

	public function getAtivacoes($loja) {
		if ($this->ativacoes) {
			foreach ($this->ativacoes as $k => $v) {
				if($k == $loja) {
					return (float) trim($v[1]);
	      }
			}
		}

		return 0;
	}

	public function getChargebacks($loja) {
		if ($this->chargeback) {
			foreach ($this->chargeback as $k => $v) {
				if($k == $loja) {
					return (float) trim($v[1]);
	      }
			}
		}

		return 0;
	}
}
