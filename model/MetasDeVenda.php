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

class MetasDeVendaModel extends Model
{

    public $table = "metas_de_venda";

    public $PK = array(
            'meta_id'
    );

    public $order = "meta_ano DESC, meta_semestre";

    public $direction = "ASC";

    public $pageSize = 12;

    public $belongsTo = array(
            'Lojas' => array(
                    'FK' => 'Lojas.emp_id'
            )
    );

}
