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

class CompraDatasModel extends Model
{

    public $table = "compra_datas";

    public $PK = 'data_id';

    public $order = "data_data";

    public $direction = "DESC";

    public $pageSize = 50;

    public $fields = array(
            "data_id",
            "CompraDatas.ped_id",
            "data_data",
            "data_valor",
    );

    public $belongsTo = array(
            'Compras'
    );
}
