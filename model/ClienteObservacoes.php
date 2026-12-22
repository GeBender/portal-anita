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

class ClienteObservacoesModel extends Model
{

    public $db = '2';

    public $table = 'ctrmk';

    public $PK = array(
            'custno',
            'rmkno'
    );

    public $order = 'date DESC, time';

    public $direction = 'DESC';

    public $pageSize = 100;

    public $fields = array(
            'rmk AS observacoes',
            'DATE_FORMAT(date, \'%d/%m/%y\') AS data',
            'IF(date <> time, CONCAT(floor((time/60)/60), \':\', floor(mod((time/60), 60))), 0) as hora'
    );

    public $belongsTo = array(
            'ClienteObservaccaoTipos' => array(
                    'T' => 'ctrmkt',
                    'PK' => 'no',
                    'FK' => 'ctrmktno',
                    'fields' => array(
                            'name AS nome'
                    )
            )
    );


}
