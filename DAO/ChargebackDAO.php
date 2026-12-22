<?php

Requirer::file('Core.DAO');
Requirer::file('DAO.LojasDAO');

class ChargebackDAO extends DAO
{

  public function getAnaliticoChargeback($anoMes, $loja = false)
  {
    $marketpayDir = "/var/www/cpd/uploads/";
    $filename = $marketpayDir . "Analitico_chargeback-" . $anoMes . '.csv';
    $conteudo = file_get_contents($filename);
    if (!strstr($conteudo, "Fatal error")) {
      $conteudo = explode("\n", $conteudo);
      array_shift($conteudo);

      $dados = [];
      foreach ($conteudo as $value) {
        $value = $this->fixData($value);
        $data = explode(',', $value);
        $lojaCod = 0;
        $lojaNome = 1;
        $dataVenda = 2;
        $dataVendaAno = 3;
        $dataCancelamento = 4;
        $dataCancelamentoAno = 5;
        $cpf = 6;
        $cliente = 7;
        $cp = 8;
        $cj = 9;
        $parcelamento = 10;
        $nsu = 11;

        if ($loja == $data[$lojaCod] || $loja === false) {
          $dados[] = [
            'loja' => $data[$lojaCod],
            'lojaNome' => $data[$lojaNome],
            'dataVenda' => $this->formataData($data[$dataVenda], $data[$dataVendaAno]),
            'dataCancelamento' => $this->formataData($data[$dataCancelamento], $data[$dataCancelamentoAno]),
            'cpf' => $data[$cpf],
            'cliente' => $data[$cliente],
            'cp' => $this->formataValor($data[$cp]),
            'cj' => $this->formataValor($data[$cj]),
            'parcelamento' => $data[$parcelamento],
            'nsu' => $data[$nsu],
            'vendedor' => $this->getVendedor($data[$nsu])
          ];
        }
      }
    }
    return $dados;
  }

  public function fixData($data)
  {
    $data = preg_replace('/(R\$\d+),(\d{3}\.\d{2})/', '$1$2', $data);
    return $data;
  }

  public function getVendedor($nsu)
  {
    $sql = "select NomeOperador from sqldados.TagNsuStiloa tag Where tag.Nsu = " . $nsu;
    $vendedor = DB::restore($sql, [], 2);

    return ($vendedor[0]) ? $vendedor[0]["NomeOperador"] : "NSU N�o encontrado: " . $nsu;
  }

  public function formataData($mesDia, $ano)
  {
    $mesDia = str_replace('"', "", $mesDia);
    $ano = str_replace('"', "", $ano);
    $monts = [
      'Jan' => '01',
      'Feb' => '02',
      'Mar' => '03',
      'Apr' => '04',
      'May' => '05',
      'Jun' => '06',
      'Jul' => '07',
      'Aug' => '08',
      'Sep' => '09',
      'Oct' => '10',
      'Nov' => '11',
      'Dec' => '12'
    ];
    $mesDia = explode(' ', $mesDia);
    return str_pad($mesDia[1], 2, "0", STR_PAD_LEFT) . '/' . $monts[$mesDia[0]] . '/' . trim($ano);
  }

  public function formataValor($valor)
  {
    $valor = str_replace("\"", "", $valor);
    $valor = str_replace("R$", "", $valor);
    return (float) $valor;
  }
}
