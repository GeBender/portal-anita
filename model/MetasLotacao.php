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
Requirer::file('model.MetasRanking');

class MetasLotacaoModel extends MetasRankingModel
{

    public $table = "metas_lotacao";

    public $belongsTo = array(
            'MetasCargos' => array(
                    'FK' => 'tipo_id'
            )
    );

    public $fields = array(
            'mes',
            'ano',
            'loja',
            'meta',
            'tipo_id',
            'executado'
    );


}
