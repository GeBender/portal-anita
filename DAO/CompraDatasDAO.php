<?php

Requirer::file('Core.DAO');

Class CompraDatasDAO extends DAO
{

	public function __construct($model=false) {
		$model = 'CompraDatas';
		
		Cupcake::usesModel($model);
		parent::__construct($model);
	}

	public function getDatas($mes, $ano, $cc=false, $grupos=[], $marcas=[], $regiao=false) {
    $ini = mktime(false, false, false, $mes, 1, $ano);
    $fim = mktime(false, false, false, $mes, date('t', $ini), $ano);

    $conditions = [
    	"data_data BETWEEN {$ini} AND {$fim}",
      "ped_status IN ('Pedido feito',
                      'Cadastrado no Saci',
                      'Produto entregue',
                      'Retido no CCP',
                      'Retido na gerência',
                      'Aguardando recebimento',
                      'Mercadoria entregue')",
    ];
    if (count($grupos) > 0) {
    	$conditions[] = "Empresas.emp_grupo IN (".implode(",", $grupos).")";
    }

    if ((bool) $regiao === true) {
      $conditions[] = "Empresas.regiao_id = ".$regiao."";
    }

    if (count($marcas) > 0) {
    	$conditions[] = "marca_id IN (".implode(",", $marcas).")";
    }

    $options = [
    	'GROUP BY' => 'CompraPedidoGrupos.grupo_id, CompraDatas.data_id'
    ];

    if ($cc) {
    	$options["HAVING"] = "centro_de_custo = {$cc}";
    }

    $datas = $this->newSelect([
      'cache' => true,
      // 'debug' => true,
      'fields' => [
      	"CONCAT(SUBSTRING(grupo_descricao, 1, (LENGTH(grupo_descricao)-4)), '0000') AS centro_de_custo",
      	"Compras.marca_id",
        "(ROUND((LENGTH(Compras.ped_pagamento) - LENGTH(REPLACE(Compras.ped_pagamento, ',', ''))) / LENGTH(','))+1) AS qtd_parcelas",
        "(ROUND((SUM(item_qtd) * grupo_valor), 2) / (ROUND((LENGTH(Compras.ped_pagamento) - LENGTH(REPLACE(Compras.ped_pagamento, ',', ''))) / LENGTH(','))+1)) valor_parcela",
        "grupo_valor AS valor",
        "SUM(item_qtd) as itens",
        "grupo_total AS total_original",
        "ped_status"
      ],
      'conditions' => $conditions,
      'joins' => [
      	'CompraPedidoGrupos' => [
      		'T' => 'compra_pedido_grupos',
          'PK' => 'ped_id',
          'FK' => 'Compras.ped_id'
        ],
        'CompraGrupoEmpresas' => [
      		'T' => 'compra_grupo_empresas',
          'PK' => 'grupo_id',
          'FK' => 'CompraPedidoGrupos.grupo_id'
        ],
        'CompraGrupoItens' => [
          'T' => 'compra_grupo_itens',
          'PK' => 'grupo_id',
          'FK' => 'CompraPedidoGrupos.grupo_id'
        ],
        'Empresas' => [
      		'T' => 'crm_empresa',
          'PK' => 'emp_id',
          'FK' => 'CompraGrupoEmpresas.emp_id'
        ]
      ],
      'options' => $options
    ])->listAll();
    
    $dias = [];
    $result = $datas->result;

    foreach ($result as $data) {
      $key = $data['ped_id'];
      if (isset($dias[$key]) === false) {
        $dias[$key] = $data;
      } else {
        $dias[$key]['valor_parcela']+= $data['valor_parcela'];
      }
    }
    return $dias;
  }
}
