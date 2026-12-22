<?php

Requirer::file('Core.DAO');

Class MetasRankingDAO extends DAO
{

	public function __construct($model=false) {
		$model = (!$model) ? 'MetasRanking' : $model;
		
		Cupcake::usesModel($model);
		parent::__construct($model);
	}

    public function getMetaMes($tipo_id, $mes, $ano, $lojas) {
        $meta = $this->newSelect([
            'cache' => true,
            'fields' => [
                'SUM(meta) AS meta'
            ],
            'conditions' => [
                "tipo_id =  {$tipo_id}",
                "mes = {$mes}",
                "ano = {$ano}",
                "loja IN($lojas)"
            ]
          ])->listAll();
          
        return $meta->result[0]["meta"];
    }

}
