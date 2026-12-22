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

class ComprasCotaModel extends Model
{

    public $table = "compra_cota";

    public $PK = 'id';

    public $order = "id";

    public $direction = "DESC";

    public $pageSize = 500;

    public $fields = array(
            "centro_de_lucro",
            "mes",
            "ano",
            "valor",
            "grupo"
    );

}
