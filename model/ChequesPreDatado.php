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
Requirer::file('model.Cheques');

class ChequesPreDatadoModel extends ChequesModel
{

    public $db = '2';

    public $table = 'cpdue';

    public $PK = array(
            'checkno',
            'serie',
            'branch',
            'bankno',
            'custno',
            'cpf_cgc'
    );

    public $direction = false;

    public $pageSize = false;

    public $fields = array(
            'status',
            'FORMAT(amt/100, 2) AS valor',
            'devolucao1_dt AS data_devolucao1'
    );


    /**
     * Soma o total em cheques devolvidos e pagos
     *
     * @param array $cheques
     *
     * @return float
     */
    public function somaDevolvidosPagos($cheques)
    {
        $total = 0;
        foreach ($cheques as $cheque) {
            if ($cheque['status'] === '1' && $cheque['data_devolucao1'] > 0) {
                $total += $cheque['valor'];
            }
        }

        return $total;

    }


    /**
     * Soma a quantidade de cheques devolvidos e pagos
     *
     * @param array $cheques
     *
     * @return int
     */
    public function contaDevolvidosPagos($cheques)
    {
        $total = 0;
        foreach ($cheques as $cheque) {
            if ($cheque['status'] === '1' && $cheque['data_devolucao1'] > 0) {
                $total++;
            }
        }

        return $total;

    }


    /**
     * Soma o total em cheques em cobrador
     *
     * @param array $cheques
     *
     * @return float
     */
    public function somaEmCobranca($cheques)
    {
        $total = 0;
        foreach ($cheques as $cheque) {
            if ($cheque['status'] > 1) {
                $total += $cheque['valor'];
            }
        }

        return $total;

    }


    /**
     * Soma a quantidade de cheques devolvidos e pagos
     *
     * @param array $cheques
     *
     * @return int
     */
    public function contaEmCobranca($cheques)
    {
        $total = 0;
        foreach ($cheques as $cheque) {
            if ($cheque['status'] > 1) {
                $total++;
            }
        }

        return $total;

    }


}
