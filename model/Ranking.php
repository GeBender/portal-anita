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

class Ranking
{

    public $mes;
    public $ano;
    public $dia;

    public function __construct($dia, $mes, $ano) {
        $this->dia = $dia;
        $this->mes = $mes;
        $this->ano = $ano;

    }

    public function getAno() {
        return ($this->ano !== false) ? $this->ano : date('Y');

    }

    public function getMes() {
        $mes = ($this->mes !== false) ? $this->mes : date('m');
        return str_pad($mes, 2, "0", STR_PAD_LEFT);

    }

    public function getMesAbreviado() {
        return $this->getSiglaMes($this->mes);
    }

    public function getSiglaMes($mes) {
        $siglas = [1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez'];
        return $siglas[(int) $mes];
    }

    public function getDia() {
        if ($this->dia !== false) {
            $dia = $this->dia;
        } elseif($this->getAno() === date('Y') && $this->getMes() === date('m'))  {
            $dia = date('d');
        } else {
            $dia = date('t', $this->getUnixDate(1, $this->getMes(), $this->getAno()));
        }
        return str_pad($dia, 2, '0', STR_PAD_LEFT);

    }

    public function getUnixDate($dia, $mes, $ano) {
        return mktime(null, null, null, $mes, $dia, $ano);

    }

    public function getDiasDoMes()
    {
        $mes = $this->getUnixDate('01', $this->mes, $this->ano);
        return date('t', $mes);
    }

    public function getDiasDeAjuste($dia, $mes, $ano, $ajuste) {
        if($ajuste === false) {
            return 0;
        } else {
            $unixDate = $this->getUnixDate($dia, $mes, $ano);
            $unixDateAnoAnterior = $this->getUnixDate($dia, $mes, ($ano-1));

            return ((date('L', $unixDate) && (int) $mes > 2) || (date('L', $unixDateAnoAnterior) && (int) $mes <= 2)) ? 2 : 1;
        }
    }

    public function getDataCompara($dia, $mes, $ano, $ajuste=true) 
    {
        $unixDateCompara = $this->getUnixDate($dia, $mes, (int) ($ano-1));
        $diasDeAjuste = $this->getDiasDeAjuste($dia, $mes, $ano, $ajuste);
        $return = ($unixDateCompara + ($diasDeAjuste * 86400));
        return $return;

    }

    public function getDataDia($format) {
        return date($format, $this->getUnixDate($this->getDia(), $this->getMes(), $this->getAno()));

    }

    public function getDataDiaCompara($format) {
        $dataCompara = $this->getDataCompara($this->getDia(), $this->getMes(), $this->getAno());
        return date($format, $dataCompara);

    }

    public function getDataInicial($format) {
        return date($format, $this->getUnixDate('01', $this->getMes(), $this->getAno()));

    }

    public function getDataComparaInicial($format, $ajuste=true) {
        $dataCompara = $this->getDataCompara('01', $this->getMes(), $this->getAno(), $ajuste);
        return date($format, $dataCompara);

    }

    public function getDataFinal($format) {
        $mes = $this->getUnixDate('01', $this->getMes(), $this->getAno());
        return date($format, $this->getUnixDate(date('t', $mes), $this->getMes(), $this->getAno()));

    }

    public function getDataComparaFinal($format, $ajuste=true) {
        $mes = $this->getUnixDate('01', $this->getMes(), $this->getAno());
        $dia = date('t', $mes);

        $dataCompara = $this->getDataCompara($dia, $this->getMes(), $this->getAno(), $ajuste);
        return date($format, $dataCompara);

    }

    public function getMesAnterior() {
        return ($this->getMes() === '01') ? '12' : str_pad(($this->getMes() - 1), 2, '0', STR_PAD_LEFT);
    }

    public function getMesAnteriorAbreviado() {
        $mes = ($this->getMes() === '01') ? 12 : ($this->getMes() - 1);
        return $this->getSiglaMes($mes);
    }

    public function getAnoDoMesAnterior() {
        return ($this->getMesAnterior() === '12') ? ($this->getAno() - 1) : $this->getAno();
    }

    public function getProximoMes() {
        return ($this->getMes() === '12') ? '01' : str_pad(($this->getMes() + 1), 2, '0', STR_PAD_LEFT);
    }

    public function getProximoMesAbreviado() {
        $mes = ($this->getMes() === '12') ? 1 : ($this->getMes() + 1);
        return $this->getSiglaMes($mes);
    }

    public function getAnoDoProximoMes() {
        return ($this->getProximoMes() === '01') ? ($this->getAno() + 1) : $this->getAno();
    }

}
