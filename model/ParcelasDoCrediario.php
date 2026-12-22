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

class ParcelasDoCrediarioModel extends Model
{

    public $db = '2';

    public $table = 'itxa';

    public $PK = array(
            'storeno',
            'contrno',
            'instno'
    );

    public $order = 'storeno ASC, paiddate ASC, instno';

    public $direction = 'ASC';

    public $pageSize = 30;

    public $periodoPadrao = 35;

    public $diasPagamentoRecente = 31;

    public $situacao = array(
            'Aberta',
            'Liquidada',
            'Parcial',
            'SPC',
            'Cobrador',
            'Cancelada'
    );

    public $fields = array(
            'Clientes.name AS nome',
            'Clientes.no AS numero_cliente',
            'cpf_cgc AS documento',
            'rating AS tipo',
            'Clientes.no AS cod_cliente',
            'GROUP_CONCAT(ParcelasDoCrediario.storeno, \'.\', ParcelasDoCrediario.contrno, \'-\', instno ORDER BY ParcelasDoCrediario.storeno, ParcelasDoCrediario.contrno, instno SEPARATOR \',\') AS parcelas',
            'GROUP_CONCAT(DISTINCT(date_format(duedate,\'%d/%m/%Y\')) SEPARATOR \', \') AS vencimentos',
            'GROUP_CONCAT(DISTINCT(date_format(paiddate,\'%d/%m/%Y\')) SEPARATOR \', \') AS pagamentos',
            'FORMAT((SUM(instamt/100)), 2) AS valor'
    );

    public $recursivityUp = 2;

    public $belongsTo = array(
            'Crediario' => array(
                    'T' => 'inst',
                    'PK' => 'storeno',
                    'FK' => 'ParcelasDoCrediario.storeno',
                    'conditions' => 'AND ParcelasDoCrediario.contrno = Crediario.contrno'
            )
    );


    public function __construct()
    {
        $this->fields[] = 'GROUP_CONCAT(DISTINCT(datediff(' . date('Ymd') . ', duedate)) SEPARATOR \',\') AS diasEmAtraso';
        $this->fields[] = 'GROUP_CONCAT(DISTINCT(datediff(' . date('Ymd') . ', paiddate)) SEPARATOR \',\') AS diasDoPagamento';

    }


}
