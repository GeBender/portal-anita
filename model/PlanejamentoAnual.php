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

class PlanejamentoAnual
{

    public $metaId;
    public $ano;
    public $grupo;
    public $meses = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];
    public $periodos = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', '1º Sem.', 'Jul', 'Ago', 'Set', 'Out', 'nov', 'Dez', '2º Sem.', 'Anual'];
    public $lojas = [];
    public $rankings = [];

    public function __construct($metaId, $ano, $grupo) {
        $this->metaId = $metaId;
        $this->ano = ($ano !== false) ? $ano : date('Y');
        $this->grupo = ($grupo !== false) ? $grupo : '1,5';
    }

    public function setAno($ano) {
        $this->ano = $ano;
    }

    public function getAno() {
        return $this->ano;
    }

    public function setGrupo($grupo) {
        $this->grupo = $grupo;
    }

    public function getGrupo() {
        return $this->grupo;
    }

    public function setLojas($LojasDAO) {
        $this->lojas = $LojasDAO->getPorGrupo($this->grupo);
    }

    public function getLojas() {
        return $this->lojas;
    }

    public function getMeses() {
        return $this->meses;
    }

    public function getPeriodos() {
        return $this->periodos;
    }

    public function addRanking($loja, $mes, $ranking) {
        $this->rankings[$loja][$mes] = $ranking;
    }

    public function getRanking($loja, $periodo) {
        return ($this->isMes($periodo)) ? $this->getRankingMes($loja, $this->getMesDoPeriodo($periodo)) : $this->getRankingPeriodo($loja, $periodo);
    }

    public function getRankings() {
        return $this->rankings;
    }

    public function getRankingMes($loja, $mes) {
        return ($loja !== false) ? $this->rankings[$loja][$mes] : $this->getRankingDoPeriodo($loja, $mes, $mes);
    }

    public function getRankingPeriodo($loja, $periodo) {
        $periodos = ['1º Sem.' => 'Semestre1', '2º Sem.' => 'Semestre2', 'Anual' => 'Anual'];
        $method = 'getRanking' . $periodos[$periodo];
        return $this->$method($loja);
    }

    public function getSoma($loja=false, $ini, $fim, $method) {
        $soma = 0;
        foreach ($this->getRankings() as $k => $rankings) {
            if ($loja === false || $loja == $k) {
                foreach ($rankings as $mes => $ranking) {
                    if ($mes >= $ini && $mes <= $fim) {
                        $soma += ($ranking->$method());
                    }
                }
            }
        }
        return $soma;
    }

    public function getSomaMeta($loja=false, $ini, $fim) {
        return $this->getSoma($loja, $ini, $fim, 'getMeta');
    }

    public function getSomaDados($loja, $ini, $fim) {
        return $this->getSoma($loja, $ini, $fim, 'getTotal');
    }

    public function getSomaDadosCompara($loja, $ini, $fim) {
        return $this->getSoma($loja, $ini, $fim, 'getTotalCompara');
    }

    public function getRankingDoPeriodo($loja=false, $ini, $fim) {
        $ranking = new RankingDetalhado($metaId, false, false, false, $this->getAno());
        $meta = $this->getSomaMeta($loja, $ini, $fim);
        $dados = [0 => ['valor' => $this->getSomaDados($loja, $ini, $fim)]];
        $compara = [0 => ['valor' => $this->getSomaDadosCompara($loja, $ini, $fim)]];

        $ranking->setInfo($meta, 1, $dados, $compara);
        return $ranking;
    }

    public function getRankingSemestre1($loja=false) {
        return $this->getRankingDoPeriodo($loja, 1, 6);
    }

    public function getRankingSemestre2($loja=false) {
        return $this->getRankingDoPeriodo($loja, 7, 12);
    }

    public function getRankingAnual($loja=faslse) {
        return $this->getRankingDoPeriodo($loja, 1, 12);
    }

    public function isMes($periodo) {
        $meses = $this->periodos;

        unset($meses[6]);
        unset($meses[13]);
        unset($meses[14]);

        return in_array($periodo, $meses);
    }

    public function getMesDoPeriodo($periodo) {
        $meses = ['Jan'=>1, 'Fev'=>2, 'Mar'=>3, 'Abr'=>4, 'Mai'=>5, 'Jun'=>6, 'Jul'=>7, 'Ago'=>8, 'Set'=>9, 'Out'=>10, 'nov'=>11, 'Dez'=>12];
        return $meses[$periodo];
    }

    public function  getClassColorVal($value) {
        if ($value == 0 || (int) round($value, 0) == -100) {
            return '';
        } elseif ($value < 0) {
            return 'red';
        } else {
            return 'blue';
        } 
    }

}
