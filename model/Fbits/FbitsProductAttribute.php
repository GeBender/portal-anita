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

class FbitsProductAttribute
{
		public $tipoAtributo;
    public $isFiltro;
    public $nome;
    public $valor;
    public $exibir;

    public function __construct($attributeType, $isFilter, $name, $value, $show) {
    	$this->tipoAtributo = $attributeType;
    	$this->isFiltro = $isFilter;
    	$this->nome = $name;
    	$this->valor = $value;
    	$this->exibir = $show;
    }

    public function getName() {
        return $this->nome;
    }

    public function getValue() {
        return $this->valor;
    }

    public function getShow() {
        return $this->exibir;
    }

    public function getToList() {
        return [
            'nome' => $this->getName(),
            'valor' => $this->getValue(),
            'exibir' => $this->getShow(),
        ];
    }
}