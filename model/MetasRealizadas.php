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

class MetasRealizadasModel extends Model
{

    public $table = 'metas_realizadas';

    public $PK = array(
            'id'
    );

    public $order = 'atualizado';

    public $direction = 'DESC';

    public $pageSize = false;

    public $fields = array(
            'loja',
            'valor',
            'realizado',
            'posicao',
            'absoluto',
            'atualizado',
            '(UNIX_TIMESTAMP(STR_TO_DATE(DATE_FORMAT(atualizado, \'%M %d %Y %h:%i%p\'), \'%M %d %Y %h:%i%p\'))) AS udata'
    );


}
