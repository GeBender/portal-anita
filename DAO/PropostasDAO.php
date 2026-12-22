<?php

Requirer::file('Core.DAO');

class PropostasDAO extends DAO
{

  public function SomaRealizadoPorLoja($date)
  {
    $propostas = $this->getPropostas($date);
    return $this->somaPropostasPorLoja($propostas, "APROVADO");
  }

  public function SomaDigitadasPorLoja($date)
  {
    $propostas = $this->getPropostas($date);
    // var_dump($propostas);
    return $this->somaPropostasPorLoja($propostas);
  }

  public function SomaDigitadasPorLojaMes($mes, $ano)
  {
    $digitadasPorLoja = [];
    for ($i = 1; $i <= 31; $i++) {
      $date = $ano . $mes . str_pad($i, 2, "0", STR_PAD_LEFT);
      // $propostas = $this->getPropostas($date);
      $digitadas = $this->SomaDigitadasPorLoja($date);
      $digitadasPorLoja = $this->somaArray($digitadasPorLoja, $digitadas);
    }
    return $digitadasPorLoja;
  }

  public function somaArray($array1, $array2)
  {
    foreach ($array2 as $key => $value) {
      if (!isset($array1[$key])) {
        $array1[$key] = 0;
      }
      $array1[$key] += $value;
    }
    return $array1;
  }

  public function somaPropostasPorLoja($propostas, $status = false)
  {
    $lojas = [];
    $pattern = "/ L(\d+)/";
    foreach ($propostas as $proposta) {

      $loja = $proposta['codigo_externo'];
      if (preg_match($pattern, $proposta['canal_nome'], $matches)) {
        $loja = $matches[1];
        if (!isset($lojas[$loja])) {
          $lojas[$loja] = 0;
        }
        if ($proposta['status'] == $status || !$status) {
          $lojas[$loja]++;
        }
      }
    }
    return $lojas;
  }

  public function getPropostas($date)
  {
    $file = $this->defineFile($date);
    $propostas = [];
    if ($file) {
      $propostasArray = $this->lerCsvParaArray($file);
      foreach ($propostasArray as $proposta) {
        $propostas[] = [
          'id' => $proposta[0],
          'data' => $proposta[1],
          'nome_cliente' => $proposta[2],
          'documento_cliente' => $proposta[3],
          'status' => $proposta[4],
          'codigo_externo' => $proposta[5],
          'canal_nome' => $proposta[6],
          'produto_titulo' => $proposta[7],
          'usuarioNome' => $proposta[8]
        ];
      }
    }
    return $propostas;
  }

  public function defineFile($date)
  {
    $hours = ["23", "22", "21", "20", "19", "18", "17", "16", "15", "14", "13", "12", "11", "10", "09", "08", "07", "06", "05", "04", "03", "02", "01", "00"];
    $marketpayDir = "/var/www/cpd/uploads/Propostas/";

    foreach ($hours as $hour) {
      $try = $marketpayDir . "Relatorio_de_Propostas_" . $date . "_" . $hour . "-00" . ".csv";
      if (file_exists($try)) {
        return $try;
      }
    }
  }

  function lerCsvParaArray($file)
  {
    $dados = [];

    // Abre o arquivo para leitura
    if (($handle = fopen($file, "r")) !== FALSE) {
      fgetcsv($handle, 1000, ",");
      // Lê cada linha do arquivo
      while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        $dados[] = $data; // Adiciona a linha lida ao array de dados
      }
      // Fecha o arquivo
      fclose($handle);
    } else {
      // Lida com o erro de abertura do arquivo
      throw new Exception("Não foi possível abrir o arquivo: $file");
    }

    return $dados;
  }
}
