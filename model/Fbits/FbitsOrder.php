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

class FbitsOrder
{
    /** Atributos vindos da API Fbits **/
    public $pedidoId;
    public $data;

    public function getOrderId() {
        return $this->pedidoId;
    }

    public function getId() {
        return $this->getOrderId();
    }

    public function getDate() {
    	return $this->data;
    }

    public function getDateTime() {
    	return strtotime($this->getDate());
    }
}
