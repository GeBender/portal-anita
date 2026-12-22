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

class PortalConteudoModel extends Model
{

    public $table = 'portal_conteudo';

    public $PK = 'id';

    public $order = 'sub_setor ASC, label';

    public $direction = 'ASC';

    public $pageSize = 100;



}
