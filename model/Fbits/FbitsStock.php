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

class FbitsStock
{
    /** Atributos vindos da API Fbits **/
    public $estoqueFisico;
    public $estoqueReservado;
    public $centroDistribuicaoId;
    
    public function __construct($physical, $reserved, $area) {
		$this->estoqueFisico = $physical;
		$this->estoqueReservado = $reserved;
		$this->centroDistribuicaoId = $area;
    }

    public function all() {
        return $this->getPhysical();
    }

    public function getPhysical() {
    	return $this->estoqueFisico;
    }

    public function getReserved() {
    	return $this->estoqueReservado;
    }

    public function reserved() {
        return $this->getReserved();
    }

    public function getArea() {
    	return $this->centroDistribuicaoId;
    }

    public function getAvailable() {
    	return ($this->getPhysical() - $this->getReserved());
    }

    public function getArrayToUpdate($sku) {
        return [
            "identificador" => $sku,
            "listaEstoque" => [
                0 => [
                    "estoqueFisico" => $this->getPhysical(),
                    "estoqueReservado" => $this->getReserved(),
                    "centroDistribuicaoId" => $this->getArea()
                ]
            ]
        ];
    }

}