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

class FbitsProductCollection
{
	public $products = [];

	public function addProduct(FbitsProduct $product) {
		$this->products[] = $product;
	}

	public function products() {
		return $this->products;
	}

	public function countProducts() {
		return count($this->products);
	}
}