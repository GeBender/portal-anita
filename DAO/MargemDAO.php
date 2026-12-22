<?php

Requirer::file('Core.DAO');
Requirer::file('DAO.LojasDAO');

Class MargemDAO extends DAO
{
	public function getDetalhado($ini, $fim, $loja) {

    $sql = "SELECT Vendas.storeno AS loja,
                   ROUND(((((SUM(ABS(Vendas.qtty / 1000) * Vendas.price - Vendas.discount) / 100) - (SUM((Vendas.qtty / 1000) * IFNULL(a.custo_bruto, Vendas.cost_cm / 100)) / 100)) * 100) / (SUM(ABS(Vendas.qtty / 1000) * Vendas.price - Vendas.discount) / 100)) ,2) AS valor
              FROM xalog2 Vendas
         LEFT JOIN pxaprd AS pxaprd ON pxaprd.storeno = Vendas.storeno
               AND Vendas.pdvno = pxaprd.pdvno
               AND Vendas.xano = pxaprd.xano
               AND Vendas.prdno = pxaprd.prdno
               AND Vendas.grade = pxaprd.grade
         LEFT JOIN educ AS a ON (Vendas.prdno = a.prdno
               AND a.ym = MID(date_sub(curdate(), interval 1 month)+ 0, 1, 6) )
             WHERE (Vendas.storeno = {$loja})
               AND (date >= {$ini})
               AND (date <= {$fim})
               AND (Vendas.empno NOT IN (202))
          GROUP BY Vendas.storeno
          ORDER BY Vendas.date ASC";

    $transacoes = DB::restore($sql, [], 2);
    return $transacoes;
	}

}
