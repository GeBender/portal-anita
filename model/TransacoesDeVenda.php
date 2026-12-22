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

class TransacoesDeVendaModel extends Model
{

    public $db = '2';

    public $table = 'sqlpdv.pxa';

    public $PK = 'storeno';

    public $order = 'storeno';

    public $direction = 'ASC';

    public $pageSize = false;

    public $fields = [
        'TransacoesDeVenda.storeno AS loja'
    ];

    public $belongsTo = [
        "Employees" => [
        	"type" => "LEFT",
            "T" => "emp",
            "PK" => "no",
            "FK" => "TransacoesDeVenda.empno"
        ]
    ];

}
