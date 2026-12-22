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

class CrediarioModel extends Model
{

    public $db = "2";

    public $table = "inst";

    public $PK = array(
            'storeno',
            'contrno'
    );

    public $order = "contrno";

    public $direction = "ASC";

    public $pageSize = 100;

    public $situacoes = array(
            "Aberto",
            "Liquidado",
            "Cancelado"
    );

    public $diasPagamentoRecente = 5;

    public $belongsTo = array(
            "Clientes" => array(
                    "T" => "custp",
                    "PK" => "no",
                    "FK" => "Crediario.custno"
            )
    );

    public $fields = array(
            "Crediario.storeno AS numero_loja",
            "Crediario.contrno AS numero_contrato",
            "date_format(Crediario.date,'%d/%m/%Y') AS data",
            "FORMAT((rate/100), 2) AS valor",
            "FORMAT((cashamt/100), 2) AS valor_ref",
            "FORMAT((downpay/100), 2) AS valor_entrada",
            "noofinst AS numero_parcelas",
            "Crediario.status AS situacao",
            "Crediario.remarks AS observacoes"
    );


}
