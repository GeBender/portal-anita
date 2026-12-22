<?php

Requirer::file('Core.DAO');

Class LojasDAO extends DAO
{

	public function __construct($model=false) {
		$model = (!$model) ? 'Lojas' : $model;
		
		Cupcake::usesModel($model);
		parent::__construct($model);
	}

	public function getGrupoDaLoja($loja) {
  	$lojas = $this->newSelect([
  		'cache' => true,
      'conditions' => [
      	'saci_id = ' . $loja
      ]
    ])->listAll();

    return @$lojas->result[0]['emp_grupo'];
   }

	public function getSaciIdsDoGrupoRegiao($grupos, $regiao=false) {
		$conditions = [];
		if ($grupos !== false) {
			$conditions[] = "emp_grupo IN({$grupos})";
		}
		if ($regiao !== false) {
				$conditions[] = "regiao_id IN({$regiao})";
		}

		$lojas = $this->newSelect([
			'cache' => true,
		'conditions' => $conditions
		])->listAll();

		return implode(',', array_keys(Cupcake::$models['LojasModel']->keyUp($lojas->result, 'saci_id')));
  	}

}
