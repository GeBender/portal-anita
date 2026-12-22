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

class MetasTipoModel extends Model
{

    public $table = "metas_tipo";

    public $PK = 'id';

    public $order = "ordem";

    public $fields = array(
            'id',
            'nome',
            'remuneracao',
            'tipo',
            'remuneracao_tipo',
            'direcao',
            '`float`',
            'label',
    		'dados',
            'meta_padrao',
            'data_ativacao',
            'perfis',
            'label_sub',
            'nome_2',
            'remuneracao_2',
            'remuneracao_sub_2',
            'principal'
    );

    public $direction = "ASC";

    public $pageSize = false;


}
