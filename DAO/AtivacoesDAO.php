<?php

Requirer::file('Core.DAO');
Requirer::file('DAO.LojasDAO');

class AtivacoesDAO extends DAO
{

  // public function get_position_cod_loja() {
  //   return 8;
  // }

  public function get_position_vendedor()
  {
    return 38;
  }

  public function get_position_qtd_compras()
  {
    return 31;
  }

  public function get_position_status()
  {
    return 43;
  }

  public function get_position_vlr_primeira_compra()
  {
    return 33;
  }

  public function get_de_para_novo()
  {
    return [
      15 => 10,
      17 => 12,
      18 => 13,
      19 => 14,
      21 => 19,
      22 => 21,
      23 => 22,
      24 => 26,
      25 => 27,
      26 => 28,
      27 => 29,
      30 => 37,
      31 => 41,
      32 => 42,
      33 => 43,
      41 => 52,
      43 => 55,
      16 => 11,
      20 => 18,
      28 => 31,
      29 => 32,
      34 => 46,
      35 => 47,
      36 => 48,
      42 => 53,
      48 => 56,
      55 => 62,
      56 => 58
    ];
  }

  public function get_conteudo_arquivo($ano, $mes)
  {
    $marketpayDir = "/var/www/cpd/uploads/";
    $filename = $marketpayDir . "propostas_ativacoes_" . $ano . $mes . '.csv';

    $conteudo = utf8_decode(file_get_contents($filename));
    $conteudo = explode("\n", $conteudo);
    array_shift($conteudo);

    return $conteudo;
  }

  public function getCodLoja($vendedor)
  {
    $cod_loja = explode(" ", $vendedor);
    $cod_loja = str_replace("L", "", $cod_loja[0]);
    return $cod_loja;
  }

  public function getAtivacoesPorLoja($ano, $mes)
  {
    $conteudo = $this->get_conteudo_arquivo($ano, $mes);
    $pos_vendedor = $this->get_position_vendedor();
    $pos_status = $this->get_position_status();
    $pos_vlr_primeira_compra = $this->get_position_vlr_primeira_compra();

    $ativacoes = [];
    foreach ($conteudo as $value) {
      $data = str_getcsv($value, ",", "\"");
      $vlr_primeira_compra = (float) str_replace('R$ ', "", str_replace(",", "", $data[$pos_vlr_primeira_compra]));
      $cod_loja = $this->getCodLoja($data[$pos_vendedor]);
      if ($cod_loja != "1" && $data[$pos_status] == "APROVADO" && $vlr_primeira_compra >= 10) {
        $ativacoes[$cod_loja]++;
      }
    }

    return $ativacoes;
  }

  public function getDetalhadoPorVendedor($ano, $mes, $loja)
  {
    $conteudo = $this->get_conteudo_arquivo($ano, $mes);
    $pos_vendedor = $this->get_position_vendedor();
    $pos_ativado = $this->get_position_qtd_compras();
    $pos_status = $this->get_position_status();
    $pos_vlr_primeira_compra = $this->get_position_vlr_primeira_compra();

    $ativacoes = [];
    foreach ($conteudo as $value) {
      $data = str_getcsv($value, ",", "\"");
      $cod_loja = $this->getCodLoja($data[$pos_vendedor]);
      $vlr_primeira_compra = (float) str_replace('R$ ', "", str_replace(",", "", $data[$pos_vlr_primeira_compra]));
      if ($loja == $cod_loja) {
        $nome_vendedor = substr(strstr($data[$pos_vendedor], " "), 1);
        if (!isset($ativacoes[$nome_vendedor])) {
          $ativacoes[$nome_vendedor]['aprovadas'] = 0;
          $ativacoes[$nome_vendedor]['ativadas'] = 0;
          $ativacoes[$nome_vendedor]['vlr_limite'] = 0;
          $ativacoes[$nome_vendedor]['vlr_primeira_compra'] = 0;
        }

        if ($data[$pos_status] == "APROVADO") {
          $ativacoes[$nome_vendedor]['aprovadas']++;
        }

        // echo $data[34] . " - " . str_replace('R$ ', "", $data[34]) . " - " . str_replace(",", "", $data[34]) . " - " . str_replace('R$ ', "", str_replace(",", "", $data[34])) . " - " . (float) str_replace('R$ ', "", str_replace(",", "", $data[34])) . "<br>";
        $ativacoes[$nome_vendedor]['vlr_limite'] += (float) str_replace('R$ ', "", str_replace(",", "", $data[29]));
        $ativacoes[$nome_vendedor]['vlr_primeira_compra'] += $vlr_primeira_compra;
        if ((int) $data[$pos_ativado] > 0 && $vlr_primeira_compra >= 10) {
          $ativacoes[$nome_vendedor]['ativadas'] += $data[$pos_ativado];
        }
      }
    }
    arsort($ativacoes);
    return $ativacoes;
  }

  // novaloja nova loja bug nova loja novas lojas
  public function getParaleloLojas()
  {
    return [
      10 => 16,
      11 => 17,
      12 => 18,
      13 => 19,
      14 => 20,
      18 => 33,
      19 => 21,
      21 => 22,
      22 => 23,
      26 => 24,
      27 => 25,
      28 => 26,
      29 => 27,
      31 => 34,
      32 => 35,
      37 => 28,
      38 => 32,
      41 => 29,
      42 => 30,
      43 => 31,
      46 => 36,
      47 => 37,
      48 => 38,
      52 => 41,
      53 => 42,
      55 => 43,
      56 => 48,
      57 => 54,
      60 => 52,
      61 => 53,
      58 => 56,
      62 => 55,
      63 => 59,
      64 => 58,
      65 => 63,
      66 => 64,
      67 => 65,
      76 => 0,
      999 => 0
    ];
  }

  public function getParaleloLoja($loja)
  {
    $paralelos = $this->getParaleloLojas();
    return $paralelos[$loja];
  }

  public function getDetalhado($ini, $fim, $loja)
  {
    $loja = $this->getParaleloLoja($loja);
    $sql = "SELECT no_short loja,
               SUM(no_long) valor
              FROM sqldados.queryA
             WHERE date BETWEEN {$ini} AND {$fim} AND no_short = {$loja}
          GROUP BY no_short";

    $transacoes = DB::restore($sql, [], 2);
    return $transacoes;
  }
}
