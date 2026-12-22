<?php

Requirer::file('Core.DAO');

Class SettingsDAO extends DAO
{

	public function __construct($model=false) {
		$model = (!$model) ? 'Settings' : $model;
		
		Cupcake::usesModel($model);
		parent::__construct($model);
	}

	public function get($key) {
        $setting = $this->newSelect([
            'cache' => true,
            'debug' => true,
            'conditions' => [
                'setting_key = "' . $key . '"'
            ]
        ])->listAll();
        return @$setting->result[0]['setting_value'];
    }

}
