<?php


Requirer::file('Core.Collection');

Class DAO
{

	public $model;


	public function __construct($model=false) 
	{
		$this->model = $model;
	}
	/**
     * Retorno o objeto para selects
     * @param array $options
     * @return Select
     */
    public function newSelect($options=array())
    {
        $return = new Select(Cupcake::$models[$this->model . "Model"], $options);
        return $return;

    }

    /**
     * @param array $options
     * @return Update
     */
    public function newUpdate($options=array())
    {
        $return = new Update(Cupcake::$models[$this->model . "Model"], $options);
        return $return;

    }

    /**
     * @param array $options
     * @return Create
     */
    public function newCreate($options=array())
    {
        $return = new Create(Cupcake::$models[$this->model . "Model"], $options);
        return $return;

    }

    public function requireCollection() {
        if (Requirer::hasFile('model.collections.'. $this->model.'Collection')) {
            Requirer::file('model.collections.'. $this->model.'Collection');
            return $this->model.'Collection';
        } else {
            return 'Collection';
        }
    }

    public function hydrateResultSet($resultSet) {
        $collectionClass = $this->requireCollection();
        $Collection = new $collectionClass();
        foreach ($resultSet->result as $result) {
            $Collection->add($this->hydrate((Object) $result));
        }
        return $Collection;
    }

    public function hydrate($stdClass) {
        return unserialize(sprintf(
            'O:%d:"%s"%s',
            strlen($this->model.'Model'),
            $this->model.'Model',
            strstr(strstr(serialize($stdClass), '"'), ':')
        ));
    }

}