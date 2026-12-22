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

Requirer::file('Core.Collection');

class OrderItemCollection extends Collection
{
	public function addProduct(OrderItemModel $product) {
		$this->add($product);
	}

	public function products() {
		return $this->collection();
	}

	public function countCodeBar($codeBar) {
		$count = 0;
		foreach ($this->products() as $OrderItem) {
			if ($OrderItem->getCodeBar() == $codeBar) {
				$count++;
			}
		}
		return $count;
	}
}