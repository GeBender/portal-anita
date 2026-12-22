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

class MetasDiasDeVendaModel extends Model
{

    public $table = "metas_dias_de_venda";

    public $PK = 'id';

    public $order = "loja ASC, ano DESC, mes";

    public $direction = "DESC";

    public $pageSize = false;

    public $fields = array(
            'mes',
            'ano',
            'loja',
            'dias'
    );

}
