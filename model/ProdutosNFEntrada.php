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
Requirer::file('Core.Model');

class ProdutosNFEntradaModel extends Model
{

    public $db = "2";

    public $table = "iprd";

    public $PK = 'invno';

    public $order = "date";

    public $direction = "DESC";

    public $pageSize = 10;

    public $fields = array(
            'ROUND(SUM(ProdutosNFEntrada.qtty / 1000), 0) itens',
            'ROUND(SUM((ProdutosNFEntrada.fob / 100) * (ProdutosNFEntrada.qtty / 1000)), 2) valor',
            'DATE_FORMAT(ProdutosNFEntrada.date, \'%m/%Y\') mes'
    );

    public $belongsTo = array(
            'Produtos' => array('FK' => 'ProdutosNFEntrada.prdno'),
            'NFsEntrada' => array()
    );

    public $entrado;


}
