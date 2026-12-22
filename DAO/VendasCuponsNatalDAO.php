<?php

Requirer::file('Core.DAO');

Class VendasCuponsNatalDAO extends DAO
{

	public function __construct($model=false) {
		$model = (!$model) ? 'VendasCuponsNatal' : $model;
		
		Cupcake::usesModel($model);
		parent::__construct($model);
	}

    public function check($cpf, $count) {
        $check = $this->newSelect([
            'conditions' => [
                "cpf = '".$cpf."'",
                "count = ".$count
            ]
        ])->listAll();

        return (bool) $check->total;
    }

    public function consulta($cpf) {
        return $this->newSelect([
            'conditions' => [
                "cpf = '".$cpf."'"
            ]
        ])->listAll();
    }

    public function existe($cupom) {
        $check = $this->newSelect([
            'conditions' => [
                "cupom = '".$cupom."'"
            ]
        ])->listAll();

        return (bool) $check->total;
    }

    public function criaNovo($venda_id, $count, $cupom, $estado) {
        try {
            $this->newCreate(array(
                'fields' => array(
                    'cpf',
                    'count',
                    'cupom',
                    'estado'
                ),
                'values' => array(
                    $venda_id,
                    $count,
                    $estado.$cupom,
                    $estado
                )
            ))->run(1);
        } catch (PDOException $erro) {
            echo "<font color='red'><b>CATCHED Repetido: {$cupom}... </b></font><br>";
            $this->criaNovo($venda_id, $count, str_pad(rand(1, 99999), 5, "0", STR_PAD_LEFT), $estado);
        }
    }

}
