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

class GradesDeCompraModel extends Model
{

    public $table = "compra_grades";

    public $PK = 'grade_id';

    public $order = "grade_descricao";

    public $direction = "ASC";

    public $pageSize = false;

    public $fields = array(
            'grade_descricao'
    );

    public $hasMany = array('GradeNumeros');


}
