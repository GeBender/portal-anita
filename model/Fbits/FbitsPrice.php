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

class FbitsPrice
{
    public $updated = false;
    public $up = false;
	public $down = false;

    /** Atributos vindos da API Fbits **/
    
    public $identificador = '';
    public $precoCusto = 0;
    public $precoDe = 0;
    public $precoPor = 0;
    public $fatorMultiplicadorPreco = 0;

    
    public function __construct($sku, $priceFrom, $priceTo) {
		$this->identificador = $sku;
		$this->precoDe = $priceFrom;
		$this->precoPor = $priceTo;
    }

    public function getSku() {
        return $this->identificador;
    }

    public function getInternalCode() {
        return substr($this->getSku(), 0, 6);
    }

    public function getFrom() {
        return $this->precoDe;
    }

    public function getTo() {
        return $this->precoPor;
    }

    public function setUpdated($bool) {
    	$this->updated = $bool;
    }

    public function getUpdated() {
    	return $this->updated;
    }

    public function isUpdated() {
    	return $this->updated;
    }

    public function isUnupdated() {
    	return !$this->updated;
    }

    public function getColor() {
        return ($this->precoDe > 0) ? 'blue' : 'red';
    }

    public function getArrayToUpdate() {
        return [
            "identificador" => $this->identificador,
            "precoCusto" => $this->precoCusto,
            "precoDe" => $this->precoDe,
            "precoPor" => $this->precoPor,
            "fatorMultiplicadorPreco" => $this->fatorMultiplicadorPreco
        ];
    }

}