<?php

Requirer::file('Core.DAO');

Class MarcasDAO extends DAO
{

	public function __construct($model=false) {
		$model = 'Marcas';
		
		Cupcake::usesModel($model);
		parent::__construct($model);
	}

	public function getMarcasToSelect() {
    $sql = "SELECT no AS marca_id,
                   sname AS marca_nome
              FROM vend
             WHERE accno1 = '02.17.03' AND sname <> 'Tobelli'
         ORDER BY sname";
    return DB::restore($sql, [], 2);
  }

  public function getMarcas() {
    $sql = "SELECT no AS marca_id,
                   sname AS marca_nome
              FROM vend
             WHERE accno1 = '02.17.03' AND sname <> 'Tobelli'
         ORDER BY sname";
    $marcas = DB::restore($sql, [], 2);

    $pair = [];
    foreach ($marcas as $marca) {
    	$pair[$marca['marca_id']] = $marca['marca_nome'];
    }
    return $pair;
  }
}
