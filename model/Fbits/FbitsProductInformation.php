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

class FbitsProductInformation
{
		public $informacaoId;
    public $titulo;
    public $texto;
    public $tipoInformacao;

    public function __construct($title, $infotype) {
    	$this->titulo = $title;
    	$this->tipoInformacao = $infotype;
    }

    public function setText($text) {
    	$this->texto = $text;
    }

    public function toJson() {
    	$array = [
    		'titulo' => $this->titulo,
    		'texto' => $this->texto,
    		'tipoInformacao' => $this->tipoInformacao,
    	];

    	return json_encode($array);
    }
}