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

class VendasPromoNatalModel extends Model
{

    public $table = 'vendas_promo_natal';

    public $PK = 'id';

    public $order = 'id';

    public $direction = 'ASC';

    public $pageSize = 10;

    public $fields = array(
            'id',
            'storeno',
            'pdvno',
            'xano',
            'date',
            'client',
            'cpf',
            'valor_compra',
            'cupom_compra',
            'valor_patrocinado',
            'cupom_patrocinado',
            '(cupom_compra+cupom_patrocinado) AS total',
            '(sum(cupom_compra)+sum(cupom_patrocinado)) AS soma',
            // 'count(*) compras',
            'doc'
    );

}
