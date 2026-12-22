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

class FbitsOrderCollection
{
	public $orders = [];

	public function addOrder(FbitsOrder $order) {
		$this->orders[] = $order;
	}

	public function orders() {
		return $this->orders;
	}

	public function countOrders() {
		return count($this->orders);
	}
}