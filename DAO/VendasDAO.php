<?php

Requirer::file('Core.DAO');

class VendasDAO extends DAO
{
  public function getDetalhado($ini, $fim, $loja)
  {
    $vendas = $this->newSelect([
      'cache' => true,
      'fields' => [
        'Vendas.empno AS cod_vendedor',
        'Vendedor.name AS vendedor',
        'count(distinct(xano)) AS transacoes',
        'ROUND((SUM((Vendas.qtty)/1000) / count(distinct(xano))), 2) AS itensVenda',
        'ROUND(SUM((ABS(Vendas.qtty/1000)*(Vendas.price))-Vendas.discount)/100 / count(distinct(xano)), 2) AS ticketMedio',
        'ROUND(SUM(ABS(Vendas.qtty / 1000) * (Vendas.price / 100)), 2) AS venda_bruta',
        'Vendas.date AS data',
        'Vendas.storeno',
      ],
      'conditions' => [
        "Vendas.date between {$ini}  AND {$fim}",
        "Vendas.storeno =  {$loja}"
      ],
      'joins' => [
        'Vendedor' => [
          'T' => 'emp',
          'PK' => 'no',
          'FK' => 'empno'
        ]
      ],
      'options' => [
        'GROUP BY' => 'Vendas.storeno, Vendas.empno',
        'ORDER BY' => (isset($_GET['order']) === true) ? $_GET['order'] : '2',
        'DIRECTION' => (isset($_GET['direction']) === true) ? $_GET['direction'] : 'DESC'
      ]
    ])->listAll();

    $vendasSiteSql = "SELECT b.no AS 'id',
                             b.name AS 'name',
                             b.storeno AS 'store',
                             count(distinct(xano)) AS transacoes,
                             ROUND(SUM(a.qtty/1000), 0) AS itens,
                             ROUND((SUM((a.qtty)/1000) / count(distinct(xano))), 2) AS itensVenda,
                             ROUND(SUM((ABS(a.qtty/1000)*(a.price))-a.discount)/100 / count(distinct(xano)), 2) AS ticketMedio,
                             ROUND(SUM((ABS(a.qtty/1000)*(a.price))-a.discount)/100, 2) AS valor,
                             ROUND(SUM((ABS(a.qtty/1000)*(a.price)))/100, 2) AS venda_brutra
                        FROM sqldados.xalog2 AS a
                   LEFT JOIN sqldados.emp AS b on a.empno = b.no
                       WHERE a.storeno = 999 
                         AND a.date BETWEEN {$ini} AND {$fim}
                         AND b.storeno = {$loja}
                    GROUP BY a.storeno, a.empno;";

    $vendasSite = DB::restore($vendasSiteSql, [], 2);

    if (count($vendasSite) > 0) {
      foreach ($vendas->result as $k => $v) {
        foreach ($vendasSite as $k1 => $v1) {
          if ($v["cod_vendedor"] == $v1["id"] && $v["storeno"] != "999") {
            //         // var_dump($v['data'], $v["storeno"]);
            (float) $vendas->result[$k]["itensVenda"] = (($v1["itensVenda"] + $vendas->result[$k]["itensVenda"]) / 2);
            (float) $vendas->result[$k]["ticketMedio"] = (($v1["ticketMedio"] + $vendas->result[$k]["ticketMedio"]) / 2);
            $vendas->result[$k]["transacoes"] += $v1["transacoes"];
            $vendas->result[$k]["itens"] += $v1["itens"];
            //         // (float) $vendas->result[$k]["venda_bruta"] += (float) $v1["venda_bruta"];
            //         // (float) $vendas->result[$k]["valor"] += (float) $v1["valor"];
            @$vendas->result[$k]["site"] += (float) $v1["valor"];
            // var_dump($vendas->result[$k], '__________');
          }
        }
      }
    }
    // return [];

    $newVendasSQL = "SELECT SQL_CACHE sum(valorVenda)/100 AS valor,
                            xalog2.loja
                       FROM sqldados.tagVendas xalog2
                      WHERE (datavenda >= {$ini}) 
                        AND (datavenda <= {$fim}) 
                        AND xalog2.loja = '{$loja}'
                   GROUP BY xalog2.loja 
                   ORDER BY xalog2.loja ASC;";
    $newVendas = DB::restore($newVendasSQL, [], 2);
    $vendas->result[$newVendas[0]["loja"]]["valor"] += (float)$newVendas[0]["valor"];

    return $vendas->result;
  }


  public function getVendasPorLoja($ini, $fim)
  {
    $vendas = $this->newSelect([
      'cache' => true,
      'conditions' => [
        "Vendas.date between {$ini}  AND {$fim}"
      ],
      'options' => [
        'GROUP BY' => 'Vendas.empno'
      ]
    ])->listAll();
    return $vendas;
  }

  public function getQtdVendasDoDiaPorLoja($date)
  {
    $qtdVendas = [];
    // $vendas = $this->newSelect([
    //   'cache' => true,
    //   'conditions' => [
    //     "Vendas.date = {$date}"
    //   ]
    // ])->listAll();

    // foreach ($vendas->result as $venda) {
    //   if (!isset($qtdVendas[$venda['storeno']])) {
    //     $qtdVendas[$venda['storeno']] = 0;
    //   }
    //   $qtdVendas[$venda['storeno']]++;
    // }

    $newVendasSQL = "SELECT SQL_CACHE xalog2.loja
    FROM sqldados.tagVendas xalog2
    WHERE (datavenda = {$date})
    AND cartaoproprio = 0
    GROUP BY NFCE
    ORDER BY xalog2.loja ASC;";
    $newVendas = DB::restore($newVendasSQL, [], 2);

    foreach ($newVendas as $venda) {
      if (!isset($qtdVendas[$venda['loja']])) {
        $qtdVendas[$venda['loja']] = 0;
      }
      $qtdVendas[$venda['loja']]++;
    }

    return $qtdVendas;
  }

  public function getQtdVendasDoMesPorLoja($ini, $fim)
  {
    $qtdVendas = [];
    // $vendas = $this->newSelect([
    //   'cache' => true,
    //   'debug' => true,
    //   'conditions' => [
    //     "Vendas.date between {$ini} and {$fim}"
    //   ]
    // ])->listAll();

    // foreach ($vendas->result as $venda) {
    //   if (!isset($qtdVendas[$venda['storeno']])) {
    //     $qtdVendas[$venda['storeno']] = 0;
    //   }
    //   $qtdVendas[$venda['storeno']]++;
    // }

    $newVendasSQL = "SELECT SQL_CACHE xalog2.loja
    FROM sqldados.tagVendas xalog2
    WHERE(datavenda between {$ini} and {$fim}) 
    AND cartaoproprio = 0
    GROUP BY NFCE
    ORDER BY xalog2.loja ASC;";
    $newVendas = DB::restore($newVendasSQL, [], 2);

    foreach ($newVendas as $venda) {
      if (!isset($qtdVendas[$venda['loja']])) {
        $qtdVendas[$venda['loja']] = 0;
      }
      $qtdVendas[$venda['loja']]++;
    }
    return $qtdVendas;
  }

  public function getVendasDaLoja($ini, $fim, $loja)
  {
    $vendas = $this->newSelect([
      'cache' => true,
      'conditions' => [
        "Vendas.date between {$ini}  AND {$fim}",
        "Vendas.storeno = {$loja}",
      ],
      'options' => [
        'GROUP BY' => 'Vendas.storeno'
      ]
    ])->listAll();
    return @$vendas->result[0]['valor'];
  }

  public function dailySalesToSync()
  {
    $vendasSiteSql = "SELECT REPLACE(REPLACE(REPLACE(b.cgc,'.',''),'/',''),'-','') `cnpj`, 
    2 tipo_dados,
    COUNT(DISTINCT (venda)) `valor`,
    CONCAT(date_format(dataVenda,'%Y-%m-%d'),' ', mid(sec_to_time(horaVenda),1,2 ),':00:00') `dt_inicio`,
    CONCAT(date_format(dataVenda,'%Y-%m-%d'),' ', mid(sec_to_time(horaVenda+3600),1,2 ),':00:00') `dt_fim`        
FROM sqldados.tagVendas AS a 
LEFT JOIN sqldados.store AS b ON(a.loja=b.no)
WHERE loja IN (10,12,11,18,31,47,48,53,56,57,58,60,61,62,63,64)
AND dataVenda BETWEEN date_sub(curdate(), interval 56 day)+0
AND curdate()+0 
AND quantidade>0
GROUP BY loja ,dataVenda ,mid(sec_to_time(horaVenda),1,2 )
UNION
SELECT REPLACE(REPLACE(REPLACE(b.cgc,'.',''),'/',''),'-','') `cnpj`,
   265 tipo_dados,
   COUNT(DISTINCT (venda)) `valor:`,
   CONCAT(date_format(dataVenda,'%Y-%m-%d'),' ', mid(sec_to_time(horaVenda),1,2 ),':00:00') `dt_inicio`,
   CONCAT(date_format(dataVenda,'%Y-%m-%d'),' ', mid(sec_to_time(horaVenda+3600),1,2 ),':00:00') `dt_fim`
FROM sqldados.tagVendas AS a 
LEFT JOIN sqldados.store AS b ON(a.loja=b.no)
WHERE loja IN (10,12,11,18,31,47,48,53,56,57,58,60,61,62,63,64) 
AND dataVenda BETWEEN  date_sub(curdate(), interval 56  day)+0
AND curdate()+0 
AND quantidade<0
GROUP BY loja,dataVenda,mid(sec_to_time(horaVenda),1,2 )
UNION
SELECT REPLACE(REPLACE(REPLACE(b.cgc,'.',''),'/',''),'-','') `cnpj`,
   178 tipo_dados,
   SUM((ABS(quantidade)*(valorVenda) )/100) `valor:`,
   CONCAT(date_format(dataVenda,'%Y-%m-%d'),' ', mid(sec_to_time(horaVenda),1,2 ),':00:00') `dt_inicio`,
   CONCAT(date_format(dataVenda,'%Y-%m-%d'),' ', mid(sec_to_time(horaVenda+3600),1,2 ),':00:00') `dt_fim`
FROM sqldados.tagVendas AS a 
LEFT JOIN sqldados.store AS b ON(a.loja=b.no)
WHERE loja IN (10,12,11,18,31,47,48,53,56,57,58,60,61,62,63,64) 
AND dataVenda BETWEEN date_sub(curdate(), interval 56 day)+0
AND curdate()+0 
AND quantidade>0
GROUP BY loja,dataVenda,mid(sec_to_time(horaVenda),1,2 )
UNION
SELECT REPLACE(REPLACE(REPLACE(b.cgc,'.',''),'/',''),'-','')  cnpj, 
   439 tipo_dados,
   SUM((ABS(quantidade)*(valorVenda) )/100)*(-1) `Valor:` ,
   CONCAT(date_format(dataVenda,'%Y-%m-%d'),' ', mid(sec_to_time(horaVenda),1,2 ),':00:00') `dt_inicio`,
   CONCAT(date_format(dataVenda,'%Y-%m-%d'),' ', mid(sec_to_time(horaVenda+3600),1,2 ),':00:00') `dt_fim`
FROM sqldados.tagVendas AS a 
LEFT JOIN sqldados.store AS b ON(a.loja=b.no)
WHERE loja IN (10,12,11,18,31,47,48,53,56,57,58,60,61,62,63,64)
AND dataVenda BETWEEn date_sub(curdate(), interval 56 day )+0
AND curdate()+0 
AND quantidade<0
GROUP BY loja,dataVenda,mid(sec_to_time(horaVenda),1,2 )
UNION
SELECT REPLACE(REPLACE(REPLACE(b.cgc,'.',''),'/',''),'-','') `cnpj`, 
   182 tipo_dados,
   COUNT(venda) `valor:`,
   CONCAT(date_format(dataVenda,'%Y-%m-%d'),' ', mid(sec_to_time(horaVenda),1,2 ),':00:00') `dt_inicio`,
   CONCAT(date_format(dataVenda,'%Y-%m-%d'),' ', mid(sec_to_time(horaVenda+3600),1,2 ),':00:00') `dt_fim`
FROM sqldados.tagVendas AS a 
LEFT JOIN sqldados.store AS b ON(a.loja=b.no)
WHERE loja IN (10,12,11,18,31,47,48,53,56,57,58,60,61,62,63,64) 
AND dataVenda BETWEEN date_sub(curdate(), interval 56 day)+0
AND curdate()+0 
AND quantidade>0
GROUP BY loja,dataVenda,mid(sec_to_time(horaVenda),1,2 )
UNION 
SELECT REPLACE(REPLACE(REPLACE(b.cgc,'.',''),'/',''),'-','') `cnpj`,
   441 tipo_dados,
   COUNT(venda)  `Valor:`,
   CONCAT(date_format(dataVenda,'%Y-%m-%d'),' ', mid(sec_to_time(horaVenda),1,2 ),':00:00') `dt_inicio`,
   CONCAT(date_format(dataVenda,'%Y-%m-%d'),' ', mid(sec_to_time(horaVenda+3600),1,2 ),':00:00') `dt_fim`
FROM sqldados.tagVendas AS a 
LEFT JOIN sqldados.store AS b ON(a.loja=b.no)
WHERE loja IN (10,12,11,18,31,47,48,53,56,57,58,60,61,62,63,64) 
AND dataVenda BETWEEN date_sub(curdate(), interval 56 day)+0
AND curdate()+0 
AND quantidade<0
GROUP BY loja,dataVenda,mid(sec_to_time(horaVenda),1,2 ); ';";

    $dailySales = DB::restore($vendasSiteSql, [], 2);

    return $dailySales;
  }

  public function getVendas($ini, $fim, $lojas)
  {
    $vendas = $this->newSelect([
      'cache' => true,
      'conditions' => [
        "Vendas.date between {$ini}  AND {$fim}",
        "Vendas.storeno IN({$lojas})",
      ]
    ])->listAll();
    return @$vendas->result[0]['valor'];
  }
}
