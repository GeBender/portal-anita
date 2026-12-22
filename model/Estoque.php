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

class EstoqueModel extends Model
{

    public $db = "2";

    public $table = "stk";

    public $PK = 'prdno';

    public $order = "prdno";

    public $direction = "DESC";

    public $pageSize = 10;

    public $fields = array(
            'qtty_atacado qtdAtacado',
            'qtty_varejo qtdVarejo',
            'Estoque.prdno',
            'Estoque.grade',
            'Estoque.storeno loja',
            'cm_varejo custoVarejo',
            'cm_real custoReal'
    );

    public $belongsTo = array(
            'Produtos' => array(
                    'FK' => 'Estoque.prdno'
            )
    );

    public $entrado;


}
