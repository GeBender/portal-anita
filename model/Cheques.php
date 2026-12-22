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

class ChequesModel extends Model
{


    /**
     * Soma o total em cheques compensados
     *
     * @param array $cheques
     *
     * @return float
     */
    public function somaCompensados($cheques)
    {
        $total = 0;
        foreach ($cheques as $cheque) {
            if ($cheque['status'] === '1') {
                $total += $cheque['valor'];
            }
        }

        return $total;

    }


    /**
     * Soma a quantidade de cheques compensados
     *
     * @param array $cheques
     *
     * @return int
     */
    public function contaCompensados($cheques)
    {
        $total = 0;
        foreach ($cheques as $cheque) {
            if ($cheque['status'] === '1') {
                $total ++;
            }
        }

        return $total;

    }


    /**
     * Soma o total em cheques a vencer
     *
     * @param array $cheques
     *
     * @return float
     */
    public function somaAvencer($cheques)
    {
        $total = 0;
        foreach ($cheques as $cheque) {
            if ($cheque['status'] === '0') {
                $total += $cheque['valor'];
            }
        }

        return $total;

    }


    /**
     * Soma a quantidade de cheques a vencer
     *
     * @param array $cheques
     *
     * @return int
     */
    public function contaAvencer($cheques)
    {
        $total = 0;
        foreach ($cheques as $cheque) {
            if ($cheque['status'] === '0') {
                $total ++;
            }
        }

        return $total;

    }


}
