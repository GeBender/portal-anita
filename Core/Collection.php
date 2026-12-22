<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework.
 *
 * PHP version 5.4.12
 *
 * @category  Model
 * @package   ClientApp
 * @author    Ge Bender <gesianbender@gmail.com>
 * @copyright 2014 - Cupcake Project
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 * @version   GIT: <git_id>
 * @link      http://cupcakephp.com.br
 */

class Collection
{
	public $collection = [];

	public function __construct($collection = []) {
		$this->setCollection($collection);
	}

	public function add($item) {
		$this->collection[] = $item;
	}

	public function set(int $k, $item) {
		$this->collection[$k] = $item;
	}

	public function setCollection($collection) {
		$this->collection = $collection;
	}

	public function collection() {
		return $this->collection;
	}
}