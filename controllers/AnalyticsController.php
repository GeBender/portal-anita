<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework
 *
 * PHP version 5.4.12
 *
 * @category  Controller
 * @package   ClientApp
 * @author    Ge Bender <gesianbender@gmail.com>
 * @copyright 2014 - Cupcake Project
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 * @version   GIT: <git_id>
 * @link      http://cupcakephp.com.br
 */
Requirer::file('Core.Controller');
Requirer::file('DAO.LojasDAO');
Requirer::file('DAO.VendasDAO');
Requirer::file('DAO.MetasRankingDAO');

class AnalyticsController extends Controller
{

    public $allow = ["Gerente"];

    public function __construct()
    {
        Auth::allowAllPermissions("Financeiro");
        Auth::allowAllPermissions("Compras");
        Auth::allowAllPermissions("Gerente");
        Auth::allowAllPermissions("Sub-gerente");

        $controller = Cupcake::defineController();
        
        parent::__construct();
        $this->restrito();
        
    }

    public function vendas()
    {
        $anoAtual = (isset($_GET["ano"])) ? $_GET["ano"] : date('Y');
        $anoCompara2 = (isset($_GET["anoCompara2"])) ? $_GET["anoCompara2"] : $anoAtual-2;
        $anoCompara1 = (isset($_GET["anoCompara1"])) ? $_GET["anoCompara1"] : ($anoAtual-1);
        
        $_GET["grupos"] = (isset($_GET["grupos"])) ? $_GET["grupos"] : ["1", "5"];
        $grupos = (isset($_GET["grupos"])) ? implode($_GET["grupos"], ",") : "1,5";

        $LojasDAO = new LojasDAO('Lojas');
        $lojas = $LojasDAO->getSaciIdsDoGrupoRegiao($grupos);
        
        $this->uses("Vendas");
        $VendasDAO = new VendasDAO('Vendas');
        
        $this->uses("MetasRanking");
        $MetasRankingDAO = new MetasRankingDAO();
        
        $compara2 = [];
        $compara1 = [];
        $planejado = [];
        $ano = [];
        $diferenca = [];
        $crescimento = [];
        $acumulado = [];
        for($i=1; $i <=12; $i++) {
            $data_i = mktime('00', '00', '00', $i, 01, $anoAtual);
            $diasDoMes = date("t", $data_i);
            $mes = str_pad($i, 2, "0", STR_PAD_LEFT);
            $compara2[$i] = (Int) $VendasDAO->getVendas("{$anoCompara2}{$mes}01", "{$anoCompara2}{$mes}{$diasDoMes}", $lojas);
            $acumulado["compara2"] = (!$acumulado["compara2"]) ? $compara2[$i] : $acumulado["compara2"] + $compara2[$i];

            $compara1[$i] = (Float) $VendasDAO->getVendas("{$anoCompara1}{$mes}01", "{$anoCompara1}{$mes}{$diasDoMes}", $lojas);
            $acumulado["compara1"] = (!$acumulado["compara1"]) ? $compara1[$i] : $acumulado["compara1"] + $compara1[$i];

            $planejado[$i] = (Float) $MetasRankingDAO->getMetaMes(1, $i, $anoAtual, $lojas);
            $acumulado["planejado"] = (!$acumulado["planejado"]) ? $planejado[$i] : $acumulado["planejado"] + $planejado[$i];

            $ano[$i] = (Float) $VendasDAO->getVendas("{$anoAtual}{$mes}01", "{$anoAtual}{$mes}{$diasDoMes}", $lojas);
            $acumulado["ano"] = (!$acumulado["ano"]) ? $ano[$i] : $acumulado["ano"] + $ano[$i];

            $diferenca[$i] = ($planejado[$i]) ? (Float) round((100*($ano[$i] - $planejado[$i])/$planejado[$i]), 2) : 0.0;
            $acumulado["diferenca"] = ($planejado[$i]) ? (Float) round((100*($acumulado["ano"] - $acumulado["planejado"])/$acumulado["planejado"]), 2) : $acumulado["diferenca"];

            $crescimento[$i] = ($ano[$i]) ? (Float) round((100*($ano[$i] - $compara2[$i])/$ano[$i]), 2) : 0.0;
            $acumulado["crescimento"] = ($ano[$i]) ? (Float) round((100*($acumulado["ano"] - $acumulado["compara2"])/$acumulado["ano"]), 2) : $acumulado["crescimento"];
        }

        $this->set("anoCompara2", $anoCompara2);
        $this->set("anoCompara1", $anoCompara1);
        $this->set("anoAtual", $anoAtual);

        $this->set("compara2", $compara2);
        $this->set("compara1", $compara1);
        $this->set("planejado", $planejado);
        $this->set("ano", $ano);
        $this->set("diferenca", $diferenca);
        $this->set("crescimento", $crescimento);
        $this->set("acumulado", $acumulado);

        return Cupcake::render('analytics.vendas');
    }

}
