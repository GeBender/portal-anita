<?php

Requirer::file('Core.DAO');
Requirer::file('DAO.LojasDAO');

class SegurosDAO extends DAO
{

  public function consolidaDados($filename, $status, $ano, $mes, $loja = false, $dados = [])
  {
    $conteudo = file_get_contents($filename);

    if (!strstr($conteudo, "Fatal error")) {
      $conteudo = explode("\n", $conteudo);
      array_shift($conteudo);

      foreach ($conteudo as $value) {
        $data = explode(',', $value);
        $adesaoCol = 10;
        $cancelaCol = (14);
        $dataCol = ($status === 'ATIVO') ? $adesaoCol : $cancelaCol;
        $tipoCol = 5;
        $nomeCol = 17;
        $valorCol = 23;

        if (substr(@$data[$dataCol], 3, 7) === $mes . '/' . $ano) {

          $diff = 0;
          if ($status === "CANCELADO") {
            $dataAdesaoArray = explode("/", $data[$adesaoCol]);
            $dataCancelamentoArray = explode("/", $data[$cancelaCol]);
            $intAdesao = strtotime($dataAdesaoArray[2] . '-' . $dataAdesaoArray[1] . '-' . $dataAdesaoArray[0]);
            $intCancelamento = strtotime($dataCancelamentoArray[2] . '-' . $dataCancelamentoArray[1] . '-' . $dataCancelamentoArray[0]);

            $datediff = ((int)$intCancelamento - (int)$intAdesao);
            $diff = round($datediff / (60 * 60 * 24));
          }
          if ($diff < 90) {
            $splitName = explode(' ', $data[$nomeCol]);
            $seguroLoja = (int) str_replace("L", "", $splitName[0]);

            if ((int) $seguroLoja !== 0) {
              array_shift($splitName);
            }
            $vendedor = implode(' ', $splitName);
            $vendedor = trim(ucwords(strtolower($vendedor)));

            $valor =  (float) str_replace('R$ ', "", $data[$valorCol]);
            if ($loja == $seguroLoja || $loja === false) {
              if (isset($dados[$seguroLoja][$data[$tipoCol]][$vendedor][$status])) {
                $dados[$seguroLoja][$data[$tipoCol]][$vendedor][$status]++;
              } else {
                $dados[$seguroLoja][$data[$tipoCol]][$vendedor][$status] = 1;
              }
            }
          }
        }
      }
    }
    return $dados;
  }

  public function getDetalhadoPorVendedor($ano, $mes, $loja = false)
  {
    $marketpayDir = "/var/www/cpd/uploads/";

    $seguros = $this->consolidaDados($marketpayDir . "adesao_seguros_" . $mes . $ano . '.csv', 'ATIVO', $ano, $mes, $loja);
    $seguros = $this->consolidaDados($marketpayDir . "cancelamento_seguros_" . $mes . $ano . '.csv', 'CANCELADO', $ano, $mes, $loja, $seguros);

    $sort = [];
    foreach ($seguros as $seguroLoja => $tipos) {
      foreach ($tipos as $tipo => $vendedores) {
        foreach ($vendedores as $vendedor => $seguro) {
          $seguros[$seguroLoja][$tipo][$vendedor]['RESULTADO'] = (@$seguros[$seguroLoja][$tipo][$vendedor]['ATIVO'] - @$seguros[$seguroLoja][$tipo][$vendedor]['CANCELADO']);
          $sort[$seguroLoja][$tipo][$vendedor] = $seguros[$seguroLoja][$tipo][$vendedor]['RESULTADO'];
        }
      }
    }

    ksort($sort);
    $detalhado = [];
    foreach ($sort as $seguroLoja => $tipos) {
      arsort($sort[$seguroLoja]);
      foreach ($sort[$seguroLoja] as $tipo => $vendedores) {
        arsort($sort[$seguroLoja][$tipo]);
        foreach ($sort[$seguroLoja][$tipo] as $vendedor => $seguro) {
          $detalhado[$seguroLoja][$tipo][$vendedor] = $seguros[$seguroLoja][$tipo][$vendedor];
        }
      }
    }

    return $detalhado;
  }

  public function getDetalhado($ini, $fim, $loja)
  {
    $ano = substr($ini, 0, 4);
    $mes = substr($fim, 4, 2);

    $marketpayDir = "/var/www/cpd/uploads/";
    $seguros = $this->consolidaDados($marketpayDir . "adesao_seguros_" . $mes . $ano . '.csv', 'ATIVO', $ano, $mes, $loja);
    $seguros = $this->consolidaDados($marketpayDir . "cancelamento_seguros_" . $mes . $ano . '.csv', 'CANCELADO', $ano, $mes, $loja, $seguros);
    $ranking = [];
    foreach ($seguros as $seguroLoja => $vendedores) {
      foreach ($vendedores as $vendedor => $seguro) {
        $seguros[$seguroLoja][$vendedor]['RESULTADO'] = (@$seguros[$seguroLoja][$vendedor]['ATIVO'] - @$seguros[$seguroLoja][$vendedor]['CANCELADO']);
        if ($seguroLoja == $loja) {
          $ranking[$seguroLoja] = [
            'vendedor' => $vendedor,
            'ativo' => (int) @$seguros[$seguroLoja][$vendedor]['ATIVO'],
            'cancelado' => (int) @$seguros[$seguroLoja][$vendedor]['CANCELADO'],
            'resultado' => (int) @$seguros[$seguroLoja][$vendedor]['RESULTADO'],
            'valor' => (int) @$seguros[$seguroLoja][$vendedor]['RESULTADO']
          ];
        }
      }
    }
    return $ranking;
  }
}
