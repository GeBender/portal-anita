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

class SaciProductCollection
{
	public $products = [];

	public function add(SaciProduct $product) {
		$this->products[] = $product;
	}

	public function products() {
		return $this->products;
	}

	public function get($internalCode) {
		foreach ($this->products() as $SaciProduct) {
			if ($SaciProduct->getInternalCode() === (string) (int) $internalCode) {
				return $SaciProduct;
			}
		}
		return false;
	}
}