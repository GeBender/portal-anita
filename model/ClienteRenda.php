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

class ClienteRendaModel extends Model
{

    public $db = '2';

    public $table = 'ctrenda';

    public $PK = array(
            'custno',
            'auxShort1',
            'seqno'
    );

    public $order = 'auxShort1';

    public $direction = 'ASC';

    public $pageSize = false;

    public $fields = array(
            'fontePagadora AS fonte_pagadora',
            'FORMAT((declarada/100), 2) AS declarado',
            'FORMAT((comprovada/100), 2) AS comprovada',
            'DATE_FORMAT(ClienteRenda.date, \'%d/%m/%Y\') AS data_renda',
            'docno AS comprovante',
            'auxShort1 AS tipo'
    );


}
