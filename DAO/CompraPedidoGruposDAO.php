<?php

Requirer::file('Core.DAO');

Class CompraGruposDAO extends DAO
{

	public function __construct($model=false) {
		$model = 'CompraPedidoGrupos';
		
		Cupcake::usesModel($model);
		parent::__construct($model);
	}

	public function getDatas($mes, $ano, $cc=false, $grupos=[], $marcas=[]) {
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

    if (count($marcas) > 0) {
    	$conditions[] = "marca_id IN (".implode(",", $marcas).")";
    }

    $options = [
    	'GROUP BY' => '1,5'
    ];

    if ($cc) {
    	$options["HAVING"] = "cc = {$cc}";
    }

    $datas = $this->newSelect([
      'cache' => true,
      // 'debug' => true,
      'fields' => [
      	"CONCAT(SUBSTRING(grupo_descricao, 1, (LENGTH(grupo_descricao)-4)), '0000') AS cc",
      	"Compras.marca_id",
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
        'Empresas' => [
      		'T' => 'crm_empresa',
          'PK' => 'emp_id',
          'FK' => 'CompraGrupoEmpresas.emp_id'
        ]
      ],
      'options' => $options
    ])->listAll();
    
    return $datas->result;
    
  }
}
