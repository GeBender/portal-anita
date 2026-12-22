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

Requirer::file('model.ProdutoEstoque');

class Produto
{

    public $nome;
    public $codigoInterno;
    public $preco;
    public $estoque;

    public function setFromSaciWS($produto) {
    	if (isset($produto->dados) === false) {
    		return false;
    	}

    	$this->nome = (string) $produto->dados->produto->nome_produto;
    	$this->codigoInterno = trim($produto->dados->produto->codigo_produto);
    	$this->preco = $this->setPrecoSaciWS($produto->dados->produto->estoque);
    	$this->estoque = [];

    	$this->setEstoqueSaciWS($produto->dados->produto->estoque);
    }

    public function setPrecoSaciWS($estoque) {
    	if (isset($estoque[0]) === false) {
    		return false;
    	}

    	return (float) ((int) $estoque[0]->preco / 100);
    }

    public function setEstoqueSaciWS($estoque) {
    	if (isset($estoque[0]) === false) {
    		return false;
    	}
    	foreach ($estoque as $eachEstoque) {
    		$produtoEstoque = new ProdutoEstoque();
    		$this->estoque = $produtoEstoque->addFromSaciWS($this->estoque, $eachEstoque);
        }
    }

}
