<?php

Requirer::file('Core.DAO');
Requirer::file('DAO.LojasDAO');

Class ParcelasAPagarDAO extends DAO
{

	public function __construct($model=false) {
		$model = (!$model) ? 'ParcelasAPagar' : $model;
		
		Cupcake::usesModel($model);
		parent::__construct($model);
	}

    public function porDepartamento($ini, $fim, $grupo, $regiao, $marca=false) {
        $iniDate = date('Ymd', $ini);
        $endDate = date('Ymd', $fim);

        $conditions = [
            "ParcelasAPagar.storeno IN(36,41,53)",
            "ParcelasAPagar.duedate BETWEEN {$iniDate} AND {$endDate}",
            "ParcelasAPagar.status IN(1,2)",
            "inv.account LIKE '02.17.03'"
        ];

        if((bool) $marca !== false) {
            $conditions[] = "vend.no = '{$marca}'";
        }

        $LojasDAO = new LojasDAO();
        $anitaMS = $LojasDAO->getSaciIdsDoGrupoRegiao('1,5', 1);
        $anitaMT = $LojasDAO->getSaciIdsDoGrupoRegiao('1,5', 2);
        $stiloaMS = $LojasDAO->getSaciIdsDoGrupoRegiao('2,6', 1);
        $stiloaMT = $LojasDAO->getSaciIdsDoGrupoRegiao('2,6', 2);
        $CD = $LojasDAO->getSaciIdsDoGrupoRegiao(4, false);

        $having = [];
        if ($grupo == 1 && ((bool) $regiao == false || $regiao == 1)) {
            $having[] = "'ANITAMS'";
        }
        if ($grupo == 1 && ((bool) $regiao == false || $regiao == 2)) {
            $having[] = "'ANITAMT'";
        }
        if ($grupo == 2 && ((bool) $regiao == false || $regiao == 1)) {
            $having[] = "'STILOAMS'";
        }
        if ($grupo == 2 && ((bool) $regiao == false || $regiao == 2)) {
            $having[] = "'STILOAMT'";
        }
        if ($grupo == 4) {
            $having[] = "'CD36'";
        }

        $options = [
            'GROUP BY' => '9,8',
            'ORDER BY' => '8,9'
        ];

        // $options['HAVING'] = "(the_date BETWEEN {$iniDate} AND {$endDate})";
        
        if (count($having)) {
            $havingString = implode(",", $having);
            $options['HAVING'] = " grupo IN ({$havingString})";
        }

        $venda = $this->newSelect([
            'cache' => true,
            // 'debug' => true,
            'fields' => [
                "prd.groupno AS departamento",
                "inv.invno AS documento",
                "(SELECT COUNT(*) FROM invxa WHERE invno = inv.invno) AS qtd_parcelas",
                "inv.storeno AS loja",
                "vend.no AS cod_fornecedor",
                "MID(vend.name,1,20) AS fornecedor",
                "ROUND((SUM(((Qtty/1000)*(iprd.fob) - iprd.discount)/(SELECT COUNT(*) FROM invxa WHERE invno = inv.invno))/100),2) AS executado",
                "IF(ords.auxShort1 IN({$anitaMS}), 'ANITAMS', IF(ords.auxShort1 IN({$anitaMT}), 'ANITAMT', IF(ords.auxShort1 IN({$stiloaMT}), 'STILOAMT', IF(ords.auxShort1 IN({$stiloaMS}), 'STILOAMS', IF(ords.auxShort1 IN({$CD}), 'CD36', 'OUTRAS'))))) AS grupo",
                "ords.auxShort1",
                "ordnoFromVend as compra"
            ],
            'conditions' => $conditions,
            'options' => $options,
            'joins' => [
                'inv' => [
                    "type" => "LEFT",
                    'T' => 'inv',
                    'PK' => 'invno',
                    'FK' => 'ParcelasAPagar.invno'
                ],
                'vend' => [
                  "type" => "LEFT",
                    'T' => 'vend',
                    'PK' => 'no',
                    'FK' => 'inv.vendno'
                ],
                'iprd' => [
                    "type" => "LEFT",
                    'T' => 'iprd',
                    'PK' => 'invno',
                    'FK' => 'ParcelasAPagar.invno AND inv.date = iprd.date'
                ],
                'prd' => [
                    "type" => "LEFT",
                    'T' => 'prd',
                    'PK' => 'no',
                    'FK' => 'iprd.prdno'
                ],
                'invord' => [
                    "type" => "LEFT",
                    'T' => '(select * from sqldados.invord group by 1)',
                    'PK' => 'invno',
                    'FK' => 'inv.invno'
                ],
                'ords' => [
                    "type" => "LEFT",
                    'T' => 'ords',
                    'PK' => 'storeno',
                    'FK' => 'invord.storeno AND invord.ordno = ords.no  AND inv.storeno = ords.storeno'
                ]
            ]
        ])->listAll();
        
        return $venda->result;
    }

}
