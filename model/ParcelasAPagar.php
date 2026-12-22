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

class ParcelasAPagarModel extends Model
{

    public $db = '2';

    public $table = 'invxa';

    public $fields = [
      'ParcelasAPagar.status',
      'duedate AS vencimento',
      'paiddate AS pagamento',
      'ROUND(amtdue/100,2) AS valor_sem_desconto',
      "discAmt AS desconto",
      "ROUND(((amtdue - discAmt)/100) ,2) AS valor",
      "IF(paiddate > 0, paiddate, duedate) as the_date"
    ];

}
