<?php

Requirer::file('Core.DAO');

Class SqldadosPrdDAO extends DAO
{

	public function __construct($model=false) {
		$model = (!$model) ? 'SqldadosPrd' : $model;
		
		Cupcake::usesModel($model);
		parent::__construct($model);
	}

	public function activeSite($internalCode) {
        $internalCode = (int) $internalCode;
        $sql = "UPDATE sqldados.prd SET check_digit = check_digit & ~pow(2,13) WHERE no = {$internalCode}";
        DB::update($sql, [], 2);
    }

    public function inactiveSite($internalCode) {
        $internalCode = (int) $internalCode;
        $sql = "UPDATE sqldados.prd SET check_digit = check_digit | pow(2,13) WHERE no = {$internalCode}";
        DB::update($sql, [], 2);
    }

    public function getLastChangeDate($internalCode) {
        $internalCode = (int) $internalCode;
        $sql = "SELECT lastchangedt FROM sqldados.prd WHERE no = {$internalCode}";
        $result = DB::restore($sql, [], 2);

        return $result[0]['lastchangedt'];
        return 0;
    }

}
