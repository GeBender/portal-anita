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

class LojasModel extends Model
{

    public $table = 'crm_empresa';

    public $PK = 'emp_id';

    public $order = 'saci_id';

    public $direction = 'ASC';

    public $pageSize = 10;

    public $belongsTo = array(
            'Cidades' => array(
                    'T' => 'locais_cidade',
                    'PK' => 'cid_id'
            )
    );

    public $fields = array(
            'emp_id',
            'emp_nome',
            'cid_nome',
            'emp_sigla',
            'saci_id',
            'emp_data',
            'id_stiloa_card',
            'emp_grupo',
            'IF (emp_grupo = \'1\', \'Anita Shoes\', IF(emp_grupo = \'2\', \'Stilo A\', IF(emp_grupo = 4, \'CD\', \'Site\'))) AS grupo_nome'
    );

}
