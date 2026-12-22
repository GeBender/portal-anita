<?php

Requirer::file('Core.DAO');

Class BrokenStockItemDAO extends DAO
{

	public function __construct($model=false) {
		$model = (!$model) ? 'BrokenStockItem' : $model;
		
		Cupcake::usesModel($model);
		parent::__construct($model);
	}

    public function sumBrokenItems($sku) {
        $brokenItems = $this->newSelect([
            'conditions' => [
                'pendenciaCodigoDeBarras = ' . $sku,
                "pendenciaStatus = 'Nova'"
            ]
        ])->listAll();

        $sum = 0;
        foreach ($brokenItems->result as $v) {
            $sum += (int) $v['pendenciaOcorrencias'];
        }
        return $sum;
    }

}
