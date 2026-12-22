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

class CompraPedidoGruposModel extends Model
{

    public $table = "compra_pedido_grupos";

    public $PK = 'grupo_id';

    public $order = "grupo_id";

    public $direction = "ASC";

    public $pageSize = 50;

    public $fields = array(
            "grupo_id",
            "CompraPedidoGrupos.ped_id",
            "grade_id",
            "grupo_descricao",
    );

    public $belongsTo = array(
            'Compras'
    );
}
