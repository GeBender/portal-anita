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

class SettingsModel extends Model
{

    public $table = 'settings';

    public $PK = 'id';

    public $order = 'id';

    public $direction = 'ASC';

    public $pageSize = 10;

    public $fields = array(
            'setting_key',
            'setting_value'
    );

}
