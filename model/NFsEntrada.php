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

class NFsEntradaModel extends Model
{

    public $db = "2";

    public $table = "inv";

    public $PK = 'invno';

    public $order = "invno";

    public $direction = "asc";

    public $pageSize = 10;

    public $fields = array();

    public $entrado;


}
