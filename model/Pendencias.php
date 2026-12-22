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

class PendenciasModel extends Model
{

    public $db = "2";

    public $table = "eordpend";

    public $PK = array(
            'storeno',
            'eordno',
            'pendType',
            'pendSeqno'
    );

    public $order = "eordno";

    public $direction = "ASC";

    public $pageSize = 100;

    public $belongsTo = array(
            'PendenciasTipo' => array(
                    'T' => 'permpend',
                    'PK' => 'type',
                    'FK' => 'Pendencias.pendType',
                    'conditions' => ' AND Pendencias.eordno = AutorizacoesDeCredito.eordno'
            )
    );


}
