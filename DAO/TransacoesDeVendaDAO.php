<?php

Requirer::file('Core.DAO');
Requirer::file('DAO.LojasDAO');

Class TransacoesDeVendaDAO extends DAO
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
        
        $newCrediarioSQL = "SELECT SQL_CACHE sum(cartaoproprio/100) AS valor
            FROM sqldados.tagVendas xalog2
            WHERE (xalog2.loja = {$loja}) AND (datavenda >= {$ini}) AND (datavenda <= {$fim}) GROUP BY xalog2.loja ORDER BY xalog2.loja ASC;";
            $newCrediario = DB::restore($newCrediarioSQL, [], 2);

        $transacoes[] = ["loja"=> $loja, "cod_vendedor" => '', "vendedor" => "", "valor" => (float)$newCrediario[0]["valor"], "transacoes" => ""];
		return $transacoes;
	}

    public function getDetalhadoAnita($ini, $fim, $loja) {
        $transacoes = $this->newSelect([
            'cache' => true,
            'fields' => [
                'empno AS cod_vendedor',
                'Employees.name AS vendedor',
                'ROUND(sum(ifnull(pxacrd.amt,0))/100, 2) AS valor',
                'COUNT(ifnull(pxacrd.amt,0)) AS transacoes'
            ],
            'joins' => [
                'ecflogc' => [
                    "type" => "LEFT",
                    'T' => 'ecflogc',
                    'PK' => 'storeno',
                    'FK' => 'TransacoesDeVenda.storeno AND TransacoesDeVenda.pdvno=ecflogc.pdvno AND TransacoesDeVenda.xano = ecflogc.xano'
                ],
                'pxacrd' => [
                    "type" => "LEFT",
                    'T' => 'sqlpdv.pxacrd',
                    'PK' => 'storeno',
                    'FK' => 'TransacoesDeVenda.storeno AND TransacoesDeVenda.pdvno = pxacrd.pdvno AND TransacoesDeVenda.xano = pxacrd.xano AND pxacrd.cardno = 118'
                ]
            ],
            'conditions' => [
                'TransacoesDeVenda.storeno = ' . $loja,
                'TransacoesDeVenda.date between ' . $ini . ' and ' . $fim,
                'TransacoesDeVenda.nfse not in (\'XA\')',
                'TransacoesDeVenda.amt>0',
                'NOT (TransacoesDeVenda.bits&pow(2,0))',
                'NOT (TransacoesDeVenda.bits&pow(2,4))',
                'ifnull(pxacrd.cardno,0)    =118'
            ],
            'options' => [
                'GROUP BY' => '2',
                'ORDER BY' => '4',
                'DIRECTION' => 'DESC'
            ]
        ])->listAll();

        return $transacoes->result;
    }

    public function getDetalhadoStiloA($ini, $fim, $loja) {
        $sql = "SELECT T1.CAIXA AS cod_vendedor,
                       users.name AS vendedor,
                       round(sum(T1.VALOR_CARTAO), 2) AS 'valor',
                       round(sum(T1.QTD_CARTAO), 0) AS 'transacoes'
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
                               (IF(pxa.m4 in (148,147,141,150,142),'1',0))  AS QTDE3a5,
                               (IF(pxa.m4 in (148,147,141,150,142),(ecflogc.auxMy5),0))/100  AS VALOR3a5,
                               (IF(pxa.m4 in (143,151,144,145,152,146,135,153,136),'1',0))  AS QTDE6a8,
                               (IF(pxa.m4 in (143,151,144,145,152,146,135,153,136),(ecflogc.auxMy5),0))/100  VALOR6a8,
                               (IF(pxa.m4 in (34,35,36,37,43,44,47,48,49,50,51),'1',0))  AS QTDE9a15,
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
