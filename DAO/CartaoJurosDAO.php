<?php

Requirer::file('Core.DAO');
Requirer::file('DAO.LojasDAO');

Class CartaoJurosDAO extends DAO
{

	public function getDetalhado($ini, $fim, $loja) {
    $lojasDAO = new LojasDAO('Lojas');
    $grupo = $lojasDAO->GetGrupoDaLoja($loja);

    if ($grupo == '1' || $grupo == '5') {
        $transacoes = $this->getDetalhadoAnita($ini, $fim, $loja);
    } elseif ($grupo == '2' || $grupo == '6') {
        $transacoes = $this->getDetalhadoStiloA($ini, $fim, $loja);
    } else {
      $transacoes = [];
    }

    $newJurosSQL = "SELECT SQL_CACHE sum(valorjuros/100) AS valor
            FROM sqldados.tagVendas xalog2
            WHERE (xalog2.loja = {$loja}) AND (datavenda >= {$ini}) AND (datavenda <= {$fim}) GROUP BY xalog2.loja ORDER BY xalog2.loja ASC;";
    $newJuros = DB::restore($newJurosSQL, [], 2);

    $transacoes[] = [
      "action" => "",
      "cod_vendedor" => '',
      "vendedor" => "",
      "valor" => (float) $newJuros[0]["valor"],
      "transacoes" => '',
      "qtde_3a5" => '',
      "vlr_3a5" => '',
      "qtde_6a8" => '',
      "vlr_6a8" => '',
      "qtde_9a15" => '',
      "vlr_9a15" => '' ];

		return $transacoes;
	}

// SELECT  if(b.l8<9 or b.l8 in(45,46), 'CONV ACRES', 'Permanece')  _ACAO___,
//         if(b.l8<9 or b.l8 in(45,46),a.s3,a.empno)                CODIGO___,
//         if(b.l8<9 or b.l8 in(45,46),d.name,c.name)              NOME_COMISSIONADO,
//         /count()1000/ "|",
//         sum(e.auxMy5) VL_ACRESCIMOS,
//         SUM(IF(a.m4     in (13,14,15,28,30),'1',0))*1000              Qtde_3a5,
//         SUM(IF(a.m4     in (13,14,15,28,30),(e.auxMy5),0))            Vlr_3a5,
//         SUM(IF(a.m4     in (16,17,18,29,31,32,33,38,39),'1',0))*1000  Qtde_6a8,
//         SUM(IF(a.m4     in (16,17,18,29,31,32,33,38,39),(e.auxMy5),0)) Vlr_6a8,
//         SUM(IF(a.m4     in (34,35,36,37,43,44,47,48,49,50,51),'1',0))*1000           Qtde_9a15,
//         SUM(IF(a.m4     in (34,35,36,37,43,44,47,48,49,50,51),(e.auxMy5),0))          Vlr_9a15,
//         a.storeno
//  FROM   sqlpdv.pxa a
//         LEFT JOIN sqldados.eord b ON
//             (b.storeno = a.storeno and b.ordno = a.eordno)
//         LEFT JOIN sqldados.emp  c ON (c.no=a.empno)
//         LEFT JOIN sqldados.users d ON(d.no=a.s3)
//         INNER JOIN sqldados.ecflogc e ON(a.storeno=e.storeno and
//                                          a.pdvno=e.pdvno and a.xano=e.xano)
//     WHERE
//         a.storeno in ([$lj]) and
//        a.date BETWEEN [$di] AND [$df]  and e.auxMy5>0
// group by 1,2
// order by 1

    public function getDetalhadoAnita($ini, $fim, $loja) {
      $sql = "SELECT if(b.l8<9 or b.l8 in(45,46), 'CONV ACRES', 'Permanece') AS action,
                     if(b.l8<9 or b.l8 in(45,46),a.s3,a.empno) AS cod_vendedor,
                     if(b.l8<9 or b.l8 in(45,46),d.name,c.name) AS vendedor,
                     ROUND(sum(e.auxMy5)/100, 2) AS 'valor',
                     COUNT(e.auxMy5) AS 'transacoes',
                     ROUND(SUM(IF(a.m4 in (13,14,15,28,30),'1',0)), 0) AS qtde_3a5,
                     ROUND(SUM(IF(a.m4 in (13,14,15,28,30),(e.auxMy5),0))/100, 2) AS vlr_3a5,
                     ROUND(SUM(IF(a.m4 in (16,17,18,29,31,32,33,38,39),'1',0)), 0) AS qtde_6a8,
                     ROUND(SUM(IF(a.m4 in (16,17,18,29,31,32,33,38,39),(e.auxMy5),0))/100, 2) vlr_6a8,
                     ROUND(SUM(IF(a.m4 in (34,35,36,37,43,44,47,48,49,50,51),'1',0)), 0) qtde_9a15,
                     ROUND(SUM(IF(a.m4 in (34,35,36,37,43,44,47,48,49,50,51),(e.auxMy5),0))/100, 2) vlr_9a15
                FROM sqlpdv.pxa a
           LEFT JOIN sqldados.eord b ON (b.storeno = a.storeno AND b.ordno = a.eordno)
           LEFT JOIN sqldados.emp  c ON (c.no=a.empno)
           LEFT JOIN sqldados.users d ON(d.no=a.s3)
          INNER JOIN sqldados.ecflogc e ON(a.storeno=e.storeno AND a.pdvno=e.pdvno AND a.xano=e.xano)
               WHERE a.storeno = {$loja} AND a.date BETWEEN {$ini} AND {$fim} AND e.auxMy5 > 0
            GROUP BY 1,2
            ORDER BY 4 DESC";

        $transacoes = DB::restore($sql, [], 2);
        return $transacoes;
    }

    public function getDetalhadoStiloA($ini, $fim, $loja) {
      $sql = "SELECT T1.CAIXA AS cod_vendedor,
                     users.name AS vendedor,
                     sum(T1.VALOR_JUROS) AS 'valor',
                     sum(T1.QTD_JUROS) AS 'transacoes',
                     sum(T1.QTDE3a5) AS qtde_3a5,
                     sum(T1.QTDE6a8) AS qtde_6a8,
                     sum(T1.QTDE9a15) AS qtde_9a15,
                     sum(T1.VALOR3a5) AS vlr_3a5,
                     sum(T1.VALOR6a8) AS vlr_6a8,
                     sum(T1.VALOR9a15) AS vlr_9a15,
                     (sum(T1.QTD_JUROS)) / (sum(T1.QTD_CARTAO)) *100 media
                FROM (SELECT pxa.storeno AS  LOJA,
                             pxa.pdvno AS  PDVNO,
                             pxa.xano AS  XANO,
                             pxa.empno AS  VENDEDOR,
                             pxa.s3 AS  CAIXA,
                             pxa.date AS  DATE,
                             pxa.paymno AS  METODO,
                             (pxa.amt-pxa.discount) AS  ValorP,
                             if(pxa.amt>0,1000,0) AS  QP,
                             sum(ifnull(pxacrd.amt,0))/100 AS  VALOR_CARTAO,
                             if(pxacrd.amt>0,1000,0)/1000 AS  QTD_CARTAO,
                             (ifnull(ecflogc.auxMy5,0))/100 AS  VALOR_JUROS,
                             if(ecflogc.auxMy5>0,1000,0)/1000 AS  QTD_JUROS,
                             (IF(pxa.m4 in (13,14,15,28,30),'1',0))  AS QTDE3a5,
                             (IF(pxa.m4 in (13,14,15,28,30),(ecflogc.auxMy5),0))/100  AS VALOR3a5,
                             (IF(pxa.m4 in (16,17,18,29,31,32,33,38,39),'1',0))  AS QTDE6a8,
                             (IF(pxa.m4 in (16,17,18,29,31,32,33,38,39),(ecflogc.auxMy5),0))/100  VALOR6a8,
                              (IF(pxa.m4 in (34,35,36,37,43,44,47,48,49,50,51),'1',0)) AS QTDE9a15,
                             (IF(pxa.m4 in (34,35,36,37,43,44,47,48,49,50,51),(ecflogc.auxMy5),0))/100  VALOR9a15
                        FROM sqlpdv.pxa
                   LEFT JOIN sqldados.ecflogc ON (pxa.storeno=ecflogc.storeno and pxa.pdvno=ecflogc.pdvno and pxa.xano=ecflogc.xano)
                   LEFT JOIN sqlpdv.pxacrd    ON (pxa.storeno=pxacrd.storeno and pxa.pdvno=pxacrd.pdvno and pxa.xano=pxacrd.xano and pxacrd.cardno=118)
                       WHERE pxa.storeno = {$loja}
                         AND pxa.date between {$ini} AND {$fim}
                         AND pxa.nfse NOT IN ('XA')
                         AND pxa.amt > 0
                         AND NOT (pxa.bits&pow(2,0))
                         AND NOT (pxa.bits&pow(2,4))
                         AND ifnull(pxacrd.cardno,0) = 118
                    GROUP BY 1,2,3) AS T1
           LEFT JOIN sqldados.users as users on (T1.CAIXA = users.no)
            GROUP BY T1.LOJA, users.name
            ORDER BY 3 DESC";

      $transacoes = DB::restore($sql, [], 2);
      return $transacoes;
    }

}
