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
Requirer::file('model.RankingDetalhado');
Requirer::file('model.PlanejamentoAnual');
Requirer::file('DAO.VendasDAO');
Requirer::file('DAO.TransacoesDeVendaDAO');
Requirer::file('DAO.CartaoJurosDAO');
Requirer::file('DAO.SegurosDAO');
Requirer::file('DAO.PropostasDAO');
Requirer::file('DAO.AtivacoesDAO');
Requirer::file('DAO.MargemDAO');
Requirer::file('DAO.ChargebackDAO');

class VendasController extends Controller
{

    public $allow = ["Gerente", "Pessoal"];

    public function __construct()
    {
        Auth::allowAllPermissions("Financeiro");
        Auth::allowAllPermissions("Compras");
        Auth::allowAllPermissions("Gerente");
        Auth::allowAllPermissions("Sub-gerente");

        $controller = Cupcake::defineController();
        $action = Cupcake::defineAction($controller);

        if (Cupcake::$action === 'nappSync' || Cupcake::$action === 'natal2019' || Cupcake::$action === 'consultaCuponsNatal2019' || Cupcake::$action === 'syncDailySales') {
            $this->allowToAll = true;
        }
        parent::__construct();

        $this->restrito();
    }

    public function syncDailySales()
    {
        $client = new \GuzzleHttp\Client();
        $VendasDAO = new VendasDAO('Vendas');
        $dailySales = $VendasDAO->dailySalesToSync();

        $dados = json_encode(
            [
                "senha" => "S33d_209",
                "dados" => $dailySales
            ]
        );
        try {
            $req = $client->request(
                "POST",
                "http://54.94.127.61/integracao_ws/ws",
                [
                    'headers' => [
                        'Content-Type' => 'application/json'
                    ],
                    'body' => $dados
                ]
            );
        } catch (Exception $e) {
            dbg($e->getMessage(), true);
        }
        $result = json_decode($req->getBody()->getContents());
        echo '<h2>';
        echo ($result->mensagem);
        echo '</h2>';
        echo '<h3>';
        echo (number_format(count($dailySales), 0, ',', '.') . " Vendas exportadas");
        echo '</h3>';
        die;
    }

    public function getDatasVars()
    {
        $vars = array();
        if (isset($_GET['ano']) === true) {
            $vars['ano'] = $_GET['ano'];
        } else {
            ($_SERVER['HTTP_HOST'] === 'local.host') ? $vars['ano'] = '2016' : $vars['ano'] = date('Y');
        }

        if (isset($_GET['mes']) === true) {
            $vars['mes'] = $_GET['mes'];
        } else {
            ($_SERVER['HTTP_HOST'] === 'local.host') ? $vars['mes'] = '01' : $vars['mes'] = date('m');
        }

        $this->set('mes', $vars['mes']);
        $this->set('ano', $vars['ano']);

        (isset($_GET['dia']) === true) ? $vars['diaIni'] = $_GET['dia'] : $vars['diaIni'] = '01';
        (isset($_GET['dia']) === true) ? $vars['diaFim'] = $_GET['dia'] : $vars['diaFim'] = date('t', mktime(null, null, null, $vars['mes'], $vars['diaIni'], $vars['ano']));

        $vars['dataIni'] = $vars['ano'] . $vars['mes'] . $vars['diaIni'];
        $vars['dataFim'] = $vars['ano'] . $vars['mes'] . $vars['diaFim'];

        $vars['meses'] = $this->Vendas->getMeses();
        $this->set('meses', $vars['meses']);
        $this->set('mesAno', $vars['meses'][$vars['mes']] . ' - ' . $vars['ano']);

        ($vars['mes'] === '01') ? $vars['mesAnterior'] = '12' : $vars['mesAnterior'] = ($vars['mes'] - 1);
        ($vars['mesAnterior'] < 10) ? $vars['mesAnterior'] = str_pad($vars['mesAnterior'], 2, '0', STR_PAD_LEFT) : false;
        ($vars['mes'] === '01') ? $vars['anoAnterior'] = ($vars['ano'] - 1) : $vars['anoAnterior'] = ($vars['ano']);

        $this->set('mesAnterior', $vars['mesAnterior']);
        $this->set('anoAnterior', $vars['anoAnterior']);

        ($vars['mes'] === '12') ? $vars['proximoMes'] = '01' : $vars['proximoMes'] = ($vars['mes'] + 1);
        ($vars['proximoMes'] < 10) ? $vars['proximoMes'] = str_pad($vars['proximoMes'], 2, '0', STR_PAD_LEFT) : false;
        ($vars['mes'] === '12') ? $vars['proximoAno'] = ($vars['ano'] + 1) : $vars['proximoAno'] = $vars['ano'];
        $this->set('proximoMes', $vars['proximoMes']);
        $this->set('proximoAno', $vars['proximoAno']);

        return $vars;
    }

    public function compras()
    {
        Cupcake::usesHelper("Form");
        Cupcake::usesHelper("View");

        $this->uses('Lojas');
        $this->set('lojas', $this->Lojas->getListaSimples('saci_id'));

        if (isset($_GET['ini']) === false) {
            $_GET['ini'] = date('Y-m-01');
        }

        if (isset($_GET['fim']) === false) {
            $_GET['fim'] = date('Y-m-t');
        }

        if (isset($_GET['loja']) === true) {
            $dados1 = $this->getRelatCompras($_GET['loja'], str_replace('-', '', $_GET['ini']), str_replace('-', '', $_GET['fim']));
            $this->set('dados1', $dados1);

            $ini2 = str_replace(substr($_GET['ini'], 0, 4) . '-', ((int) substr($_GET['ini'], 0, 4) - 1) . '-', $_GET['ini']);
            $this->set('ini2', $ini2);

            $fim2 = str_replace(substr($_GET['fim'], 0, 4) . '-', ((int) substr($_GET['fim'], 0, 4) - 1) . '-', $_GET['fim']);
            $this->set('fim2', $fim2);

            $dados2 = $this->getRelatCompras($_GET['loja'], str_replace('-', '', $ini2), str_replace('-', '', $fim2));
            $this->set('dados2', $dados2);
        }

        return Cupcake::render('vendas.compras');
    }


    public function getRelatCompras($loja, $ini, $fim)
    {
        $sqlDrop = 'DROP TABLE sqltmp.portal_relatorio_compra1;';
        DB::run($sqlDrop, array(), 3);

        $sql1 = 'CREATE TABLE sqltmp.portal_relatorio_compra1
                                 SELECT no prdno,
                                        CONCAT(SUBSTRING(clno, 1, (LENGTH(clno)-4)), \'0000\') clno,
                                        deptno,
                                        groupno,
                                        name
                                   FROM sqldados.prd
                                  WHERE groupno NOT IN(900000,990000);';
        DB::run($sql1, array(), 2);

        $sqlParte1 = 'SELECT SQL_CACHE t2.clno clno,
                        c.name centroLucro,
                        ROUND((SUM(a.qtty) /1000), 0) qtdeEntrada,
                        ROUND((SUM((a.fob * (a.qtty / 1000))) / 100), 2) entradaFornec
                   FROM iprd a
             INNER JOIN inv b USING (invno)
             INNER JOIN sqltmp.portal_relatorio_compra1 t2 USING (prdno)
             INNER JOIN cl c ON t2.clno = c.no
                  WHERE a.storeno = ' . $loja . '
                    AND a.date BETWEEN ' . $ini . ' AND ' . $fim . '
                    AND a.cfop NOT IN (2121 , 1121)
                    AND a.cfop IN(1102,2102,1403,2403,2923,1913)
                    AND b.type <> 1
                    AND b.account like \'02.17.03\'
                    AND b.account NOT LIKE \'01.01.11\'
               GROUP BY t2.clno';
        $parte1 = Cupcake::$models['VendasModel']->keyUp(DB::restore($sqlParte1, array(), 2), 'clno');

        $sqlParte2 = 'SELECT SQL_CACHE t2.clno clno,
                        c.name centroLucro,
                        ROUND((SUM(a.qtty) /1000), 0) transfEntrada,
                        ROUND((SUM((a.fob * (a.qtty / 1000))) / 100), 2) vlrTrans
                   FROM sqldados.iprd a
             INNER JOIN sqldados.inv b USING (invno)
             INNER JOIN sqltmp.portal_relatorio_compra1 t2 USING (prdno)
             INNER JOIN sqldados.cl c ON t2.clno = c.no
                  WHERE a.storeno = ' . $loja . '
                    AND a.date BETWEEN ' . $ini . ' AND ' . $fim . '
                    AND a.cfop NOT IN (2121 , 1121)
                    AND b.type = 1
                    AND b.account NOT LIKE \'01.01.11\'
               GROUP BY t2.clno';
        $parte2 = Cupcake::$models['VendasModel']->keyUp(DB::restore($sqlParte2, array(), 2), 'clno');

        $sqlParte3 = 'SELECT SQL_CACHE t2.clno clno,
                             c.name centroLucro,
                             ROUND((SUM(a.qtty) /1000), 0) qtdeVenda,
                             ROUND(SUM(ABS(a.qtty/1000) * ((a.price - a.discount)/100)), 2) valorVenda
                        FROM sqldados.xalog2 a
                  INNER JOIN sqltmp.portal_relatorio_compra1 t2 USING (prdno)
                  INNER JOIN sqldados.cl c ON t2.clno = c.no
                       WHERE a.storeno = ' . $loja . '
                         AND a.date BETWEEN ' . $ini . ' AND ' . $fim . '
                    GROUP BY t2.clno';
        $parte3 = Cupcake::$models['VendasModel']->keyUp(DB::restore($sqlParte3, array(), 2), 'clno');

        $sqlParte4 = 'SELECT SQL_CACHE t2.clno clno,
                             d.name centroLucro,
                             SUM(a.qtty) transfSds,
                             ROUND(SUM((a.price / 100) * a.qtty), 2) vlrTransSaida
                        FROM sqldados.xaprd a
                  INNER JOIN sqldados.nf b USING (storeno , pdvno , xano)
                  INNER JOIN sqltmp.portal_relatorio_compra1 t2 USING (prdno)
                   LEFT JOIN sqldados.inv c ON (b.invno = c.invno)
                  INNER JOIN sqldados.cl d ON t2.clno = d.no
                       WHERE a.storeno = ' . $loja . '
                         AND a.date BETWEEN ' . $ini . ' AND ' . $fim . '
                         AND (b.cfo NOT IN (5156 , 6156)
                         AND b.cfo2 NOT IN (5156 , 6156))
                         AND c.type = 1
                    GROUP BY t2.clno';
        $parte4 = Cupcake::$models['VendasModel']->keyUp(DB::restore($sqlParte4, array(), 2), 'clno');

        $result = array_merge_recursive($parte1, $parte2, $parte3, $parte4);

        $final = array();
        foreach ($result as $v) {
            foreach ($v as $k => $v2) {
                if ($k !== 'clno' && $k !== 'centroLucro') {
                    $final[$v['clno'] . ' - ' . $v['centroLucro']][$k] = $v2;
                }
            }
        }

        foreach ($final as $k => $v) {
            $final[$k]['qtdEntrada'] = (@$v['qtdeEntrada'] + @$v['transfEntrada'] - @$v['transfSds']);
            $final[$k]['entradaValor'] = (@$v['entradaFornec'] + @$v['vlrTrans'] - @$v['vlrTransSaida']);
        }

        return $final;
    }


    /**
     * Seta variaveis basicas para renderizar tela de ranking
     * @return array
     */
    public function getDadosBasicosRanking()
    {
        $datasVars = $this->getDatasVars();
        extract($datasVars);
        $this->set('remunera', $this->Vendas->remuneracoes);

        (Cupcake::$userSession['tp_usr_id'] === '61' || Cupcake::$userSession['tp_usr_id'] === '1' || Cupcake::$userSession['tp_usr_id'] === '2' || Cupcake::$userSession['tp_usr_id'] === '73') ? $grupoPadrao = '0' : $grupoPadrao = '1';

        (Cupcake::$params === null) ? $grupo = $grupoPadrao : $grupo = Cupcake::$params[0];
        // $grupo = ($grupo === '1') ? '1,5' : $grupo;
        // $grupo = ($grupo === '2') ? '2,6' : $grupo;
        $this->set('grupo', $grupo);

        $this->uses('Lojas');
        $lojas = $this->Lojas->getListaRanking($mes, $ano, $grupo);

        $this->uses('MetasRanking');
        $lojasDiretoria = array(
            999
        );
        $this->set('lojasDiretoria', $lojasDiretoria);

        $salarios = $this->MetasRanking->getSalarios($mes, $ano);
        $this->set('salarios', $salarios);

        $funcionarios = $this->MetasRanking->getFuncionarios($mes, $ano);
        $this->set('funcionarios', $funcionarios);

        $this->uses('MetasLotacao');
        $lotacao = $this->MetasLotacao->getLotacaoMensal($mes, $ano);
        $this->set('lotacao', $lotacao);

        $lojasGerente = explode(',', Cupcake::$vars["user"]['cont_lojas']);
        $this->set('lojasGerente', $lojasGerente);

        $this->uses('MetasTipo');
        $metasTipo = $this->MetasTipo->getMetas($mes, $ano);
        $this->set('metasTipo', $metasTipo);

        $lojas = $this->MetasRanking->acoplaMetasAAsLojas($lojas, $metasTipo);

        $metas = $this->MetasRanking->getMetasDoMes($mes, $ano);
        $this->set('metas', $metas);
        $lojas = $this->MetasRanking->acoplaMetas($lojas, $metas);

        return array(
            'ano' => $ano,
            'mes' => $mes,
            'diaIni' => $diaIni,
            'diaFim' => $diaFim,
            'meses' => $meses,
            'lojas' => $lojas,
            'metasTipo' => $metasTipo,
            'lojasDiretoria' => $lojasDiretoria,
            'funcionarios' => $funcionarios,
            'lotacao' => $lotacao,
            'grupo' => $grupo
        );
    }

    public function index($render = true, $estatico = true, $cron = false)
    {
        if ($cron === false) {
            $this->restrito();
        }

        $datasDinamicas = array(
            date('Ym'),
            '201505'
        );
        $perfisDinamicos = array(
            'Suporte',
            'Administrador',
            'Administrativo',
            'Gerente',
            'Sub-gerente',
            'Pessoal'
        );

        $dados = $this->getDadosBasicosRanking();
        extract($dados);

        if (in_array(Cupcake::$userSession['tp_usr_nome'], $perfisDinamicos) === true || in_array($ano . $mes, $datasDinamicas) === true || $estatico === false || $cron === true) {
            $this->set('tipoRender', 'dinâmicos');
            $lojas = $this->rankingDinamico($render);
        } else {
            $this->set('tipoRender', 'estáticos');
            $lojas = $this->rankingEstatico();
        }

        $lojas = $this->MetasRanking->acoplaPosicoes($lojas, $metasTipo, $lojasDiretoria);
        $lojas = $this->MetasRanking->acoplaPontos($lojas, $metasTipo);
        $lojas = $this->MetasRanking->ordena($lojas, $lojasDiretoria);

        if (isset($_GET['ordem']) === true) {
            $lojas = $this->MetasRanking->ordenaPorTipo($lojas, $_GET['ordem']);
        }

        $vendas = $this->get('vendas');

        $this->set('lojas', $lojas);
        $this->set('vendas', $vendas);

        if (@$_GET['audita']) {
            $this->auditaRanking($lojas, @$_GET['loja'], @$_GET['meta']);
        }

        $metasTipo = $this->get('metasTipo');
        foreach ($metasTipo as $k => $v) {
            $perfis = explode(';', $v['perfis']);
            if (in_array(Cupcake::$userSession['tp_usr_nome'], $perfis) === false) {
                unset($metasTipo[$k]);
            }
        }

        $this->set('metasTipo', array_values($metasTipo));

        if ($render === true) {
            return Cupcake::render('vendas.index');
        } else {
            return $lojas;
        }
    }

    function auditaRanking($lojas, $loja, $meta)
    {
        foreach ($lojas as $key => $value) {
            if ($key == $loja) {
                echo "Resultado calculado:<br>";
                echo "Meta: <b>" . $value[$meta]['meta'] . "%</b><br>";
                echo "Realizado: <b>" . round($value[$meta]['realizado'], 2) . "%</b><br>";
                echo "Posição: <b>" . $value[$meta]['posicao'] . "º</b><br>";
                echo "Distância da meta: <b>" . round($value[$meta]['proporcao'], 2) . "%</b><br>";
                echo "Valor absoluto: <b>" . round($value[$meta]['absoluto'], 2) . "%</b><br>";
            }
        }
    }


    public function rankingEstatico()
    {
        $dados = $this->getDadosBasicosRanking();
        extract($dados);

        $vendas = $this->MetasRanking->getRankingDeVendas($lojas, ($ano . $mes . $diaIni), ($ano . $mes . $diaFim));
        $vendasSite = $this->MetasRanking->getRankingDeVendasSite($lojas, ($ano . $mes . $diaIni), ($ano . $mes . $diaFim));

        $this->uses('MetasRealizadas');
        foreach ($lojas as $k => $loja) {
            $realizadas = $this->MetasRealizadas->getRealizadasDaLoja($k, $ano, $mes);
            foreach ($realizadas as $k2 => $realizada) {
                if ((int) $k2 !== 4 && (int) $k2 !== 9 && (int) $k2 !== 10) {
                    $lojas[$k][$k2]['proporcao'] = $realizada['valor'];
                    $lojas[$k][$k2]['realizado'] = $realizada['realizado'];
                    $lojas[$k][$k2]['posicao'] = $realizada['posicao'];
                    $lojas[$k][$k2]['absoluto'] = $realizada['absoluto'];
                    $lojas[$k][$k2]['udata'] = $realizada['udata'];
                }
            }
        }

        $meta180 = $this->MetasRanking->getRankingSalvo(4, $lojas, $ano, $mes);
        $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 4, $meta180);

        $inadimplencia6 = $this->MetasRanking->getRankingSalvo(9, $lojas, $ano, $mes);
        $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 9, $inadimplencia6);

        $inadimplencia12 = $this->MetasRanking->getRankingSalvo(10, $lojas, $ano, $mes);
        $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 10, $inadimplencia12);

        $lojas = $this->MetasRanking->excludeLojas($lojas, array(
            36,
            0,
            50,
            20,
            3
        ));

        $this->set('vendas', $vendas);

        $lojas = $this->MetasRanking->acoplaProporcoes($lojas, $metasTipo);

        return $lojas;
    }


    public function rankingDinamico()
    {
        $dados = $this->getDadosBasicosRanking();
        extract($dados);

        $totalSite = 0;
        $vendas = $this->MetasRanking->getRankingDeVendas($lojas, ($ano . $mes . $diaIni), ($ano . $mes . $diaFim));
        $vendasSite = $this->MetasRanking->getRankingDeVendasSite($lojas, ($ano . $mes . $diaIni), ($ano . $mes . $diaFim));
        foreach ($vendas as $k => $v) {
            (float) $vendas[$k] += (float) $vendasSite[$k];
            $totalSite += ((float) $vendasSite[$k]);
        }
        $lojas = $this->MetasRanking->acoplaRealizado($lojas, 1, $vendas);

        $crediario = $this->MetasRanking->getRankingCrediario($lojas, ($ano . $mes . $diaIni), ($ano . $mes . $diaFim));
        $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 6, $crediario);

        $fixas = $this->MetasRanking->getRankingDeFixas($lojas, ($ano . $mes . $diaIni), ($ano . $mes . $diaFim));
        $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 7, $fixas);

        $canceladas = $this->MetasRanking->getRankingDeCanceladas($lojas, ($ano . $mes . $diaIni), ($ano . $mes . $diaFim));
        $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 14, $canceladas);

        $ativacoes = $this->MetasRanking->getRankingAtivacao($lojas, ($ano . $mes . $diaIni), ($ano . $mes . $diaFim));
        $lojas = $this->MetasRanking->acoplaRealizado($lojas, 5, $ativacoes);

        $seguros = $this->MetasRanking->getRankingDeSeguro($lojas, $ano, $mes);
        $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 22, $seguros);

        $desconto = $this->MetasRanking->getRankingDesconto($lojas, ($ano . $mes . $diaIni), ($ano . $mes . $diaFim));
        $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 8, $desconto);

        $aproveitamento = $this->MetasRanking->getRankingAproveitamento($lojas, ($ano . $mes . $diaIni), ($ano . $mes . $diaFim));
        $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 16, $aproveitamento);

        $margens = $this->MetasRanking->getRankingDeMargem($lojas, ($ano . $mes . $diaIni), ($ano . $mes . $diaFim));
        $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 3, $margens);

        $produtividade = $this->MetasRanking->getRankingProdutividade($vendas, $funcionarios);
        $lojas = $this->MetasRanking->acoplaRealizado($lojas, 2, $produtividade);

        $giro120 = $this->MetasRanking->getRankingSalvo(18, $lojas, $ano, $mes);
        $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 18, $giro120);

        $giro150 = $this->MetasRanking->getRankingSalvo(17, $lojas, $ano, $mes);
        $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 17, $giro150);

        // $giro180 = $this->MetasRanking->getRankingSalvo(4, $lojas, $ano, $mes);
        // $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 4, $giro180);

        // $inadimplencia6 = $this->MetasRanking->getRankingSalvo(9, $lojas, $ano, $mes);
        // $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 9, $inadimplencia6);

        // $inadimplencia12 = $this->MetasRanking->getRankingSalvo(10, $lojas, $ano, $mes);
        // $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 10, $inadimplencia12);

        // $energia = $this->MetasRanking->getRankingSalvo(20, $lojas, $ano, $mes);
        // $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 20, $energia);

        // $perdas = $this->MetasRanking->getRankingSalvo(21, $lojas, $ano, $mes);
        // $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 21, $perdas);

        $lojas = $this->MetasRanking->excludeLojas($lojas, array(
            36,
            0,
            50,
            20,
            3
        ));

        $this->set('vendas', $vendas);
        $this->set('vendasSite', $vendasSite);
        $this->set('totalSite', $totalSite);

        $lojas = $this->MetasRanking->acoplaProporcoes($lojas, $metasTipo);

        if (((int) $ano . $mes) > 202308) {
            foreach ($lojas as $loja => $dados) {
                if ($dados[14]["realizado"] > 0) {
                    $desconto = ((($dados[14]["absoluto"] * $dados[14]["meta"]) / $dados[14]["realizado"]) - $dados[14]["absoluto"]);
                    if ($desconto < 0) {
                        $fixas[$loja]["proporcional"] = (($dados[7]["realizado"] * ($dados[7]["absoluto"] + $desconto)) / $dados[7]["absoluto"]);
                        $fixas[$loja]["absoluto"] = ($dados[7]["absoluto"] + $desconto);
                        $lojas[$loja][7]["proporcao"] = false;
                    }
                }
            }
            $lojas = $this->MetasRanking->acoplaComAbsoluto($lojas, 7, $fixas);
            $lojas = $this->MetasRanking->acoplaProporcoes($lojas, $metasTipo);
        }
        return $lojas;
    }

    public function rankingDiario()
    {
        $this->restrito();
        $this->uses('Lojas');
        $this->uses('MetasTipo');
        $this->uses('MetasRanking');
        $this->uses('TransacoesDeVenda');

        $dia = (isset($_GET['dia'])) ? $_GET['dia'] : date('d');
        $mes = (isset($_GET['mes'])) ? $_GET['mes'] : date('m');
        $ano = (isset($_GET['ano'])) ? $_GET['ano'] : date('Y');

        $dataBase = mktime(0, null, null, $mes, $dia, $ano);
        $hoje = $dataBase;

        $this->set('dataBase', date('d/m/Y', $dataBase));
        $this->set('udataBase', $dataBase);

        $ontem = ($dataBase - 86400);
        $this->set('ontem', $ontem);

        $amanha = ($dataBase + 86400);
        $this->set('amanha', $amanha);

        $grupo = (Cupcake::$params[0]) ?  Cupcake::$params[0] : "0";
        $this->set('grupo', $grupo);

        $lojasGerente = explode(',', Cupcake::$vars["user"]['cont_lojas']);
        $this->set('lojasGerente', $lojasGerente);

        $lojas = $this->Lojas->getPorGrupo($grupo);

        $metasTipo = $this->MetasTipo->getMetas($mes, $ano, true);

        $this->set('metasTipo', $metasTipo);

        $VendasDAO = new VendasDAO('Vendas');
        $cpDAO = new TransacoesDeVendaDAO('TransacoesDeVenda');
        $cjDAO = new CartaoJurosDAO('TransacoesDeVenda');
        $margemDAO = new MargemDAO('Margem');
        $ativacoesDAO = new AtivacoesDAO('Ativacoes');

        $daos = [
            '1' => $VendasDAO,
            '5' => $ativacoesDAO,
            '6' => $cpDAO,
            '7' => $cjDAO,
            '3' => $margemDAO
        ];

        $comparaDaos = [
            '1' => $VendasDAO,
            '5' => $ativacoesDAO,
            '6' => $VendasDAO,
            '7' => $VendasDAO,
            '3' => $margemDAO
        ];

        $ranking = [];
        $posicoes = [];
        foreach ($lojas as $loja) {
            $saci_id = $loja['saci_id'];

            $ranking[$saci_id] = ['loja' => $loja, 'metas' => []];
            $metas = [];
            $ajustes = [];

            $metaVendas = $this->MetasRanking->getMeta('1', $mes, $ano, $saci_id);
            $metas['1'] = (float) $metaVendas['meta'];

            $metaMargem = $this->MetasRanking->getMeta('3', $mes, $ano, $saci_id);
            $metas['3'] = (float) $metaMargem['meta'];

            $metaAtivacoes = $this->MetasRanking->getMeta('5', $mes, $ano, $saci_id);
            $metas['5'] = (float) $metaAtivacoes['meta'];

            $metaProporcionalCP = $this->MetasRanking->getMeta('6', $mes, $ano, $saci_id);
            $metas['6'] = (((float) $metaProporcionalCP['meta'] * (float) $metas['1']) / 100);

            $metaProporcionalCJ = $this->MetasRanking->getMeta('7', $mes, $ano, $saci_id);
            $metas['7'] = ($metas['6'] * ($metaProporcionalCJ['meta'] / 100));

            foreach ($metasTipo as $metaTipo) {
                $meta_id = $metaTipo['id'];

                $rankingMes = new RankingDetalhado($meta_id, $saci_id, $dia, $mes, $ano);
                $rankingDia = new RankingDetalhado($meta_id, $saci_id, $dia, $mes, $ano);

                $rankingMes->setInfoMes($metas[$meta_id], 1, $daos[$meta_id], $comparaDaos[$meta_id]);
                $rankingDia->setInfoDia($metas[$meta_id], 1, $daos[$meta_id], $comparaDaos[$meta_id]);
                $rankingDia->setFatorMultiplicador($rankingMes->getFatorMultiplicador());

                $ranking[$saci_id]['metas'][$meta_id] = ['tipo' => $metaTipo, 'dados' => $rankingDia];
                $posicoes[$meta_id][$saci_id] = $rankingDia->getAlcanceDaProjecao();
            }
        }

        $posicoesFinal = [];
        foreach ($posicoes as $meta_id => $lojas) {
            arsort($lojas);

            $pos = 1;
            foreach ($lojas as $k => $v) {
                if (isset($posicoesFinal[$k]) === false) {
                    $posicoesFinal[$k] = 0;
                }
                $lojas[$k] = $pos;
                $posicoesFinal[$k] += $pos;
                $pos++;
            }
            $posicoes[$meta_id] = $lojas;
        }

        asort($posicoesFinal);
        $posicoes[0] = $posicoesFinal;
        ksort($posicoes);

        $this->set('mes', $mes);
        $this->set('ano', $ano);
        $this->set('metasTipo', $metasTipo);
        $this->set('posicoes', $posicoes);
        $this->set('ranking', $ranking);
    }

    public function cartaoDiario()
    {
        $dia = (isset($_GET['dia'])) ? $_GET['dia'] : date('d');
        $mes = (isset($_GET['mes'])) ? $_GET['mes'] : date('m');
        $ano = (isset($_GET['ano'])) ? $_GET['ano'] : date('Y');
        $ymd = $ano . $mes . $dia;

        $this->rankingDiario();

        $PropostasDAO = new PropostasDAO('Propostas');
        $realizadas = $PropostasDAO->SomaRealizadoPorLoja($ymd);

        $this->set('realizadas', $realizadas);

        $digitadas = $PropostasDAO->SomaDigitadasPorLoja($ymd);
        $this->set('digitadas', $digitadas);

        $VendasDAO = new VendasDAO("Vendas");
        $vendasPorLoja = $VendasDAO->getQtdVendasDoDiaPorLoja($ymd, $ymd);
        $this->set('vendasPorLoja', $vendasPorLoja);

        return Cupcake::render('vendas.cartaoDiario');
    }

    public function cartaoMensal()
    {
        $dia = (isset($_GET['dia'])) ? $_GET['dia'] : date('d');
        $this->set('dia', $dia);

        $mes = (isset($_GET['mes'])) ? $_GET['mes'] : date('m');
        $this->set('mes', $mes);

        $ano = (isset($_GET['ano'])) ? $_GET['ano'] : date('Y');
        $this->set('ano', $ano);

        // Calcular a quantidade de dias restantes no mês
        $currentDate = new DateTime("$ano-$mes-$dia");
        $lastDayOfMonth = new DateTime("$ano-$mes-01");
        $lastDayOfMonth->modify('last day of this month');
        $interval = $currentDate->diff($lastDayOfMonth);
        $diasRestantes = $interval->days;

        // Setar a variável com a quantidade de dias restantes
        $this->set('diasRestantes', $diasRestantes);

        $datasVars = $this->getDatasVars();
        extract($datasVars);

        $this->index();

        $PropostasDAO = new PropostasDAO('Propostas');
        $digitadas = $PropostasDAO->SomaDigitadasPorLojaMes($mes, $ano);

        $this->set('digitadas', $digitadas);

        $VendasDAO = new VendasDAO("Vendas");
        $vendasPorLoja = $VendasDAO->getQtdVendasDoMesPorLoja($dataIni, $dataFim);
        $this->set('vendasPorLoja', $vendasPorLoja);

        return Cupcake::render('vendas.cartaoMensal');
    }


    public function hoje()
    {
        $this->rankingDiario();
        return $this->render('vendas.hoje');
    }


    public function atualizar()
    {
        $result = shell_exec('eduardo.sh 2>&1');
    }


    public function achaDiaDoAnoPassado($data)
    {
        $diasNoAno = (date('L', $data) === '1') ? 366 : 365;
        $nova = ($data - (86400 * ($diasNoAno + date("L", $data))));

        $semanaNova = 1;
        $semanaBase = 2;
        while ($semanaBase != $semanaNova) {
            $semanaBase = date("W", $data);
            $semanaNova = date("W", $nova);

            if ($semanaNova > $semanaBase) {
                $nova -= 86400;
            } else if ($semanaNova < $semanaBase) {
                $nova += 86400;
            }
        }

        $diaSemanaNova = 1;
        $diaSemanaBase = 2;
        while ($diaSemanaBase != $diaSemanaNova) {
            $diaSemanaBase = date("w", $data);
            $diaSemanaNova = date("w", $nova);

            if ($diaSemanaNova > $diaSemanaBase) {
                $nova -= 86400;
            } else if ($diaSemanaNova < $diaSemanaBase) {
                $nova += 86400;
            }
        }

        return $nova;
    }


    public function resultadoRanking()
    {
        if (Cupcake::$userSession['tp_usr_id'] != '1' && Cupcake::$userSession['tp_usr_id'] != '61' && Cupcake::$userSession['tp_usr_id'] != '2' && Cupcake::$userSession['tp_usr_id'] != '73') {
            header('location:' . Cupcake::url());
            die;
        }

        $this->index(false);
        if (isset($_GET['exportar']) === true) {
            $datasVars = $this->getDatasVars();
            extract($datasVars);

            $dadosBasicosRanking = $this->getDadosBasicosRanking();
            extract($dadosBasicosRanking);

            $grupoNomes = [
                '0' => 'todas-lojas',
                '1,5' => 'anita-shoes',
                '2,6' => 'stilo-a',
                '3' => 'e-commerce',
            ];

            header('Content-disposition: attachment; filename=resultado-gerentes' . date('Y-m') . '-' . $grupoNomes[(string) $grupo] . '.csv');
            header('Content-type: text/csv');

            Cupcake::$layout = 'blank';
            return Cupcake::render('vendas.resultadoRankingCSV');
            die;
        } else {
            return Cupcake::render('vendas.resultadoRanking');
        }
    }


    public function resultadoRankingSub()
    {
        if (Cupcake::$userSession['tp_usr_id'] != '1' && Cupcake::$userSession['tp_usr_id'] != '61' && Cupcake::$userSession['tp_usr_id'] != '2' && Cupcake::$userSession['tp_usr_id'] != '73') {
            header('location:' . Cupcake::url());
            die;
        }

        $this->index(false);
        $datasVars = $this->getDatasVars();
        extract($datasVars);

        $dadosBasicosRanking = $this->getDadosBasicosRanking();
        extract($dadosBasicosRanking);

        $metasSub = array();
        $metasTipo = $this->get('metasTipo');
        foreach ($metasTipo as $metaTipo) {
            $perfis = explode(';', $metaTipo['perfis']);
            if (in_array('Sub-gerente', $perfis) === true) {
                $metasSub[] = $metaTipo;
            }
        }

        $salarios = $this->MetasRanking->getSalariosSubGerencia($this->get('mes'), $this->get('ano'));
        $this->set('salarios', $salarios);

        $this->uses('MetasLotacao');
        $lojasSub = $this->MetasLotacao->getLojasComCargo(array(2, 3, 11));

        $lojasSub = Cupcake::$models['MetasLotacaoModel']->keyUp($lojasSub, 'loja');
        $this->set('lojasSub', $lojasSub);

        $this->set('metasTipo', $metasSub);
        if (isset($_GET['exportar']) === true) {
            $grupoNomes = [
                '0' => 'todas-lojas',
                '1,5' => 'anita-shoes',
                '2,6' => 'stilo-a',
                '3' => 'e-commerce',
            ];

            header('Content-disposition: attachment; filename=resultado-subgerentes' . date('Y-m') . '-' . $grupoNomes[(string) $grupo] . '.csv');
            header('Content-type: text/csv');

            Cupcake::$layout = 'blank';
            return Cupcake::render('vendas.resultadoRankingSubCSV');
            die;
        } else {
            return Cupcake::render('vendas.resultadoRankingSub');
        }
    }


    /**
     * form para inserir e editar metas
     */
    public function defineMetas()
    {
        if (Cupcake::$userSession['tp_usr_id'] != '1' && Cupcake::$userSession['tp_usr_id'] != '61'  && Cupcake::$userSession['tp_usr_id'] != '2') {
            header('location:' . Cupcake::url());
            die;
        }


        $dados = $this->getDadosBasicosRanking();

        extract($dados);
        $this->uses('MetasTipo');
        $this->uses('MetasDiasDeVenda');

        foreach ($lojas as $lojaId => $loja) {
            $lojas[$lojaId]['metasTipo'] = [];
            foreach ($metasTipo as $metaTipo) {
                $lojas[$lojaId]['metasPadrao'][$metaTipo['id']] = $this->MetasTipo->getMetaPadrao($metaTipo['id'], $loja, $metaTipo['meta_padrao']);
            }
            $lojas[$lojaId]['diasDeVenda'] = $this->MetasDiasDeVenda->getDiasDeVenda((int) $mes, (int) $ano, $loja['saci_id']);
        }

        $this->set('lojas', $lojas);
        $this->set('titulo', 'Metas do Ranking');
        $this->set('salvar', 'Salvar Metas');

        return Cupcake::render('vendas.defineMetas');
    }

    public function salvaResultados()
    {
        if (Cupcake::$userSession['tp_usr_id'] != '1' && Cupcake::$userSession['tp_usr_id'] != '61') {
            header('location:' . Cupcake::url());
            die;
        }
        $this->allow(array('Administrador', 'Suporte'));
        $dados = $this->getDadosBasicosRanking();
        extract($dados);

        $this->uses('MetasRealizadas');
        $this->uses('MetasTipo');
        foreach ($lojas as $lojaId => $loja) {
            $realizadas = $this->MetasRealizadas->getRealizadasDaLoja($loja['saci_id'], $ano, $mes);
            $lojas[$lojaId]['metasTipo'] = [];
            foreach ($metasTipo as $k => $metaTipo) {
                if ($metaTipo['id'] === '20' || $metaTipo['id'] === '21') {
                    $lojas[$lojaId]['realizado'][$metaTipo['id']] = @$realizadas[$metaTipo['id']]['valor'];
                } else {
                    unset($metasTipo[$k]);
                }
            }
        }
        $this->set('lojas', $lojas);
        $this->set('metasTipo', $metasTipo);
        $this->set('titulo', 'Salva resultados do rankig');
        $this->set('salvar', 'Salvar Resultados');

        return Cupcake::render('vendas.salvaResultados');
    }


    /**
     * Salva todas as metas de um periodo
     * @return string
     */
    public function salvaMetas()
    {
        $this->allow(array('Administrador', 'Suporte'));
        $this->uses('MetasRanking');
        $this->uses('MetasDiasDeVenda');

        $sql = "DELETE FROM metas_dias_de_venda
                 WHERE mes = {$this->request['mes']}
                   AND ano = {$this->request['ano']}";
        DB::delete($sql);

        foreach ($this->request['diasDeVenda'] as $loja => $dias) {
            $this->MetasDiasDeVenda->newCreate(array(
                'fields' => array(
                    'mes',
                    'ano',
                    'loja',
                    'dias'
                ),
                'values' => array(
                    $this->request['mes'],
                    $this->request['ano'],
                    $loja,
                    $dias
                )
            ))->run();
        }

        foreach ($this->request['metas'] as $loja => $tipos) {
            foreach ($tipos as $tipo => $valor) {
                $meta = $this->MetasRanking->getMeta($tipo, $this->request['mes'], $this->request['ano'], $loja);
                if ($meta === false) {
                    $this->MetasRanking->newCreate(array(
                        'fields' => array(
                            'mes',
                            'ano',
                            'loja',
                            'meta',
                            'tipo_id'
                        ),
                        'values' => array(
                            $this->request['mes'],
                            $this->request['ano'],
                            $loja,
                            (float) str_replace(',', '.', str_replace('.', '', $valor)),
                            $tipo
                        )
                    ))->run();
                } else {
                    $this->MetasRanking->newUpdate(array(
                        'fields' => array(
                            'meta = \'' . (float) str_replace(',', '.', str_replace('.', '', $valor)) . '\''
                        ),
                        'conditions' => array(
                            'mes = ' . $this->request['mes'],
                            'ano = ' . $this->request['ano'],
                            'loja = ' . $loja,
                            'tipo_id = ' . $tipo
                        )
                    ))->run();
                } //end if
            } //end foreach
        } //end foreach

        return '6;Metas salvas com sucesso!';
    }


    /**
     * Prepara e renderiza a tela de plano de vendas
     */
    public function planoDeVendas()
    {
        $this->uses('Lojas');
        $this->set('lojas', $this->Lojas->getListaSimples('saci_id'));

        $this->uses('CentrosDeLucro');
        $this->set('centrosDeLucro', $this->CentrosDeLucro->getListaSimplesCentrosDeLucro());

        $this->defineSemestreDeTrabalho();

        if (isset($_GET['centroLucro']) === true) {
            $this->uses('ProdutosNFEntrada');
            $entradas = $this->ProdutosNFEntrada->getEntradasParaPlanoDeVendas($this->Vendas->getPrimeiraDataSemestre($this->Vendas->semestres[0]), $this->Vendas->getUltimaDataSemestre($this->Vendas->semestres[0]));
            $this->set('entradas', $entradas);

            $this->uses('Compras');
            (isset($this->request['loja']) === true) ? $loja = $this->request['loja'] : $loja = false;
            $this->Compras->setCompradosParaPlanoDeVendas($this->Vendas->getPrimeiraDataSemestre($this->Vendas->semestres[0]), $this->Vendas->getUltimaDataSemestre($this->Vendas->semestres[0]), $this->request['centroLucro'], $loja);
            $this->Compras->Compras->completaSemestre(Cupcake::$vars['mesesBase'], Cupcake::$vars['ano']);
            $this->set('comprado', $this->Compras->Compras->comprado);

            $this->uses('ProjecoesDeCrescimento');
            $vendas = $this->getVendasMensais($this->Vendas->getPrimeiraData(), $this->Vendas->getUltimaData());
            $this->set('vendas', $vendas);

            $this->Vendas->setVendasSemestrais($vendas);
            $this->Vendas->setEvolucoesSemestrais($this->ProjecoesDeCrescimento);
            $this->Vendas->setCotasDeCompraSemestrais($this->request);
            $this->set('semestres', $this->Vendas->semestres);
            $this->set('vendasSemestrais', $this->Vendas->vendasSemestrais);
            $this->set('metaDeVendasPorMes', $this->Vendas->metaDeVendasPorMes);
        } //end if

        Cupcake::usesHelper("Form");
        $this->render('vendas.planoDeVendas');
    }


    /**
     * Retorna vendas mes a mes de um periodo
     *
     * @param int $ini
     * @param int $fim
     */
    public function getVendasMensais($ini, $fim)
    {
        $this->Vendas->forceIndex = 'i11';

        $conditions = array(
            'Vendas.date BETWEEN ' . $ini . ' AND ' . $fim,
            'Vendas.empno <> 202'
        );
        if (isset($_GET['centroLucro']) === true) {
            $conditions[] = 'Produtos.groupno = ' . NoInjection::sql($_GET['centroLucro']);
        }

        if (isset($_GET['loja']) === true) {
            $conditions[] = 'Vendas.storeno = ' . NoInjection::sql($_GET['loja']);
        }

        $vendas = $this->newSelect(array(
            'cache' => true,
            'conditions' => $conditions,
            'options' => array(
                'GROUP BY' => 'date_format(date, \'%m/%Y\')'
            ),
            'joins' => array(
                'Produtos' => array(
                    'T' => 'prd',
                    'PK' => 'no',
                    'FK' => 'prdno'
                )
            )
        ))->listAll();

        $vendasMes = array();
        foreach ($vendas->result as $venda) {
            $vendasMes[$venda['mes']] = $venda;
        }

        return $vendasMes;
    }


    /**
     * Renderiza tela de metas de venda
     */
    public function metas()
    {
        $this->defineSemestreDeTrabalho();
        Cupcake::usesHelper('Form');

        $this->uses('Lojas');
        $lojas = $this->Lojas->getLista('saci_id');
        $this->set('lojas', $lojas);

        $selectLojas = $this->Lojas->getListaSimples('saci_id');
        $this->set('selectLojas', $selectLojas);

        if (isset($_GET['emp_id']) === true) {
            $this->Vendas->defineSemestres($this->request);
            $timeUmAntes = mktime(null, null, null, date('m'), date('d'), date('Y'));
            $umAntes = $this->Vendas->getSemestre($timeUmAntes);
            $atual = $this->Vendas->getSemestre(time());

            $vendas = array();
            foreach ($this->Vendas->semestres as $semestre) {
                if ($semestre === $umAntes) {
                    $dataFim = date('Ymd', $timeUmAntes);
                    $tipo = 'parcial';
                } else {
                    $dataFim = $this->Vendas->getUltimaDataSemestre($semestre);
                    $tipo = 'completo';
                }

                $vendas[] = array(
                    'tipo' => $tipo,
                    'semestre' => $semestre,
                    'vendas' => $this->somaVendas($this->Vendas->getPrimeiraDataSemestre($semestre), $dataFim, $_GET['emp_id'])
                );
            }

            $variacoes = array();
            $i = 0;
            while (isset($vendas[($i + 2)]) === true) {
                ($vendas[($i + 2)]['vendas'] !== null) ? $tipo = $vendas[$i]['tipo'] : $tipo = 'futuro';
                ($vendas[($i + 2)]['vendas'] !== null) ? $valorComparacao = $vendas[($i + 2)]['vendas'] : $valorComparacao = 0;
                ($vendas[($i + 2)]['vendas'] !== null) ? $diferenca = ($vendas[($i + 2)]['vendas'] - $vendas[$i]['vendas']) : $diferenca = 0;
                ($vendas[($i + 2)]['vendas'] !== null && $vendas[$i]['vendas'] > 0) ? $variacao = round(((($vendas[($i + 2)]['vendas'] - $vendas[$i]['vendas']) * 100) / $vendas[$i]['vendas']), 2) : $variacao = 0;
                $variacoes[] = array(
                    'tipo' => $tipo,
                    'base' => $vendas[$i]['semestre'],
                    'valorBase' => $vendas[$i]['vendas'],
                    'comparacao' => $vendas[($i + 2)]['semestre'],
                    'valorComparacao' => $valorComparacao,
                    'diferenca' => $diferenca,
                    'variacao' => $variacao
                );
                $i++;
            }

            $referencia = array_pop($variacoes);
            $this->set('variacoes', $variacoes);
            $this->set('referencia', $referencia);

            $this->uses('MetasDeVenda');
            $metaReg = $this->MetasDeVenda->carregar();

            (isset($metaReg['meta']) === true) ? $meta = $metaReg['meta'] : $meta = 0;
            $this->set("meta", $meta);

            (isset($metaReg['meta_referencia']) === true) ? $projecao = $metaReg['meta_referencia'] : $projecao = 0;
            $this->set("projecao", $projecao);

            $vendas[($i + 1)]['vendas'] = ((($meta * $projecao) / 100) + $projecao);
            $vendas[($i + 1)]['projecao'] = true;
            array_shift($vendas);
            array_shift($vendas);
            $this->set('vendas', $vendas);
        } //end if

        $this->render('vendas.metas');
    }


    /**
     * Sempre o proximo semestre
     */
    public function defineSemestreDeTrabalho()
    {
        $this->Vendas->defineSemestres($this->request);

        $semestre = explode('/', $this->Vendas->semestres[0]);
        $this->set('semestreAno', $this->Vendas->semestres[0]);
        $this->set('semestre', $semestre[0]);
        $this->set('ano', $semestre[1]);

        $mesesBase = $this->Vendas->getMesesBase($semestre[0]);
        $this->set('mesesBase', $mesesBase);
        $this->set('meses', $this->Vendas->getMeses());
    }


    /**
     * Soma as vendas de um periodo
     *
     * @param int $ini
     * @param int $fim
     * @param int $loja
     *
     * @return int
     */
    public function somaVendas($ini, $fim, $loja)
    {
        $this->Vendas->forceIndex = 'i11';
        $vendas = $this->newSelect(array(
            'cache' => true,
            'fields' => array(
                'ROUND(SUM(ABS(Vendas.qtty / 1000) * ((Vendas.price/100) - (Vendas.discount/100))), 2) AS valor'
            ),
            'conditions' => array(
                'Vendas.date BETWEEN ' . $ini . ' AND ' . $fim,
                'Vendas.empno <> 202',
                'Vendas.storeno = ' . NoInjection::sql($loja)
            ),
            'joins' => array(
                'Produtos' => array(
                    'T' => 'prd',
                    'PK' => 'no',
                    'FK' => 'prdno'
                )
            )
        ))->listAll();

        return $vendas->result[0]['valor'];
    }


    public function metasDetalhadas()
    {
        Auth::allowAllPermissions("Crediário");
        Auth::allowAllPermissions("Pessoal");
        $this->uses('Lojas');
        $loja = $this->Lojas->getLoja(Cupcake::$params[1], 'saci_id');

        $this->set('loja', $loja['emp_id']);
        $this->set('grupo', $loja["emp_grupo"]);

        $action = 'metaDetalhada' . Cupcake::$params[0];
        $this->$action(@$_GET['mes'], @$_GET['ano'], $loja["emp_grupo"]);

        return Cupcake::render('vendas.meta_detalhada_' . Cupcake::$params[0]);
    }

    public function metaDetalhada1($mes, $ano, $grupo) // Relatorio detalhado por vendedor para meta de VENDA
    {
        $ano = (isset($_GET['ano']) === true) ? $_GET['ano'] : false;
        $mes = (isset($_GET['mes']) === true) ? $_GET['mes'] : false;
        $dia = (isset($_GET['dia']) === true) ? $_GET['dia'] : false;

        $VendasDAO = new VendasDAO('Vendas');
        $rankingMes = new RankingDetalhado(Cupcake::$params[0], Cupcake::$params[1], $dia, $mes, $ano);

        $this->uses('MetasLotacao');
        $lotacao = $this->MetasLotacao->getResultadoComTotal($rankingMes->getMes(), $rankingMes->getAno(), Cupcake::$params[1], '6');
        $ferias = $this->MetasLotacao->getResultadoComTotal($rankingMes->getMes(), $rankingMes->getAno(), Cupcake::$params[1], '41');
        $licenca = $this->MetasLotacao->getResultadoComTotal($rankingMes->getMes(), $rankingMes->getAno(), Cupcake::$params[1], '42');

        $vendedores = $lotacao[0]['total'] - $ferias[0]['total'] - $licenca[0]['total'];
        $vendedores = ($vendedores) ? $vendedores : 1;

        $this->set('vendedores', $vendedores);

        $this->uses('MetasRanking');
        $metaMes = $this->MetasRanking->getMeta('1', $rankingMes->getMes(), $rankingMes->getAno(), Cupcake::$params[1]);
        $meta = (float) $metaMes['meta'];

        $rankingMes->setInfoMes($meta, $vendedores, $VendasDAO);
        $this->set('rankingMes', $rankingMes);

        $rankingAcumulado = new RankingDetalhado(Cupcake::$params[0], Cupcake::$params[1], $dia, $mes, $ano);
        $rankingAcumulado->setFatorMultiplicador($rankingMes->getFatorMultiplicador());
        $rankingAcumulado->setInfoAcumulado($meta, $vendedores, $VendasDAO);
        $this->set('rankingAcumulado', $rankingAcumulado);

        $rankingDia = new RankingDetalhado(Cupcake::$params[0], Cupcake::$params[1], $dia, $mes, $ano);
        $rankingDia->setFatorMultiplicador($rankingMes->getFatorMultiplicador());
        $rankingDia->setInfoDia($meta, $vendedores, $VendasDAO);

        $lojasDAO = new LojasDAO('Lojas');
        $grupo = $lojasDAO->GetGrupoDaLoja($rankingMes->getLojaId());

        $this->set('grupo', $grupo);

        $this->set('rankingDia', $rankingDia);
    }

    public function metaDetalhada2()
    {
        $this->hideElements();

        $ano = (isset($_GET['ano']) === true) ? $_GET['ano'] : date('Y');
        $mes = (isset($_GET['mes']) === true) ? $_GET['mes'] : date('m');
        $dia = (isset($_GET['dia']) === true) ? $_GET['dia'] : date('d');
        $this->set('dia', $dia);
        $this->set('mes', $mes);
        $this->set('ano', $ano);

        $this->uses('Lojas');
        $loja = $this->Lojas->getLoja(Cupcake::$params[1], 'saci_id');
        $this->set('loja', $loja);

        $this->uses('MetasCargos');
        $cargos = $this->MetasCargos->getGrupo($loja['emp_grupo']);
        $this->set('cargos', $cargos);

        $this->uses('MetasLotacao');
        $lotacao = $this->MetasLotacao->getResultado($_GET['mes'], $_GET['ano'], Cupcake::$params[1]);
        $lotacao = Cupcake::$models['MetasLotacaoModel']->keyUp($lotacao, 'tipo_id');
        $this->set('lotacao', $lotacao);
    }


    public function metaDetalhada6($mes, $ano, $grupo) // Relatorio detalhado por vendedor para meta de CP
    {
        $ano = (isset($_GET['ano']) === true) ? $_GET['ano'] : false;
        $mes = (isset($_GET['mes']) === true) ? $_GET['mes'] : false;
        $dia = (isset($_GET['dia']) === true) ? $_GET['dia'] : false;

        $vendasDAO = new VendasDAO('Vendas');
        $cpDAO = new TransacoesDeVendaDAO('TransacoesDeVenda');
        $rankingMes = new RankingDetalhado(Cupcake::$params[0], Cupcake::$params[1], $dia, $mes, $ano);

        $lojasDAO = new LojasDAO('Lojas');
        $grupo = $lojasDAO->GetGrupoDaLoja($rankingMes->getLojaId());
        $this->set('grupo', $grupo);

        $this->uses('MetasLotacao');
        $tipoCargo = ($grupo == "1" || $grupo == "5") ? "6" : "13,14";
        $lotacao = $this->MetasLotacao->getResultadoComTotal($rankingMes->getMes(), $rankingMes->getAno(), Cupcake::$params[1], $tipoCargo);

        if ($tipoCargo === "6") {
            $ferias = $this->MetasLotacao->getResultadoComTotal($rankingMes->getMes(), $rankingMes->getAno(), Cupcake::$params[1], '41');
            $licenca = $this->MetasLotacao->getResultadoComTotal($rankingMes->getMes(), $rankingMes->getAno(), Cupcake::$params[1], '42');

            $vendedores = $lotacao[0]['total'] - $ferias[0]['total'] - $licenca[0]['total'];
            $vendedores = ($vendedores) ? $vendedores : 1;
        } else {
            $vendedores = (isset($lotacao[0]) === true) ? $lotacao[0]['total'] : 1;
        }

        $vendedores = ($vendedores == 0) ? 1 : $vendedores;
        $this->set('vendedores', $vendedores);

        $this->uses('MetasRanking');
        $metaVenda = $this->MetasRanking->getMeta('1', $rankingMes->getMes(), $rankingMes->getAno(), Cupcake::$params[1]);
        $this->set('metaVenda', $metaVenda['meta']);

        $metaProporcionalCP = $this->MetasRanking->getMeta('6', $rankingMes->getMes(), $rankingMes->getAno(), Cupcake::$params[1]);
        $this->set('metaProporcionalCP', $metaProporcionalCP['meta']);

        $metaCP = (((float) $metaProporcionalCP['meta'] * (float) $metaVenda['meta']) / 100);
        $this->set('metaCP', $metaCP);

        $this->uses('TransacoesDeVenda');
        $rankingMes->setInfoMes($metaCP, $vendedores, $cpDAO, $vendasDAO);
        $this->set('rankingMes', $rankingMes);

        $rankingAcumulado = new RankingDetalhado(Cupcake::$params[0], Cupcake::$params[1], $dia, $mes, $ano);
        $rankingAcumulado->setFatorMultiplicador($rankingMes->getFatorMultiplicador());
        $rankingAcumulado->setInfoAcumulado($metaCP, $vendedores, $cpDAO, $vendasDAO);
        $this->set('rankingAcumulado', $rankingAcumulado);

        $rankingDia = new RankingDetalhado(Cupcake::$params[0], Cupcake::$params[1], $dia, $mes, $ano);
        $rankingDia->setFatorMultiplicador($rankingMes->getFatorMultiplicador());
        $rankingDia->setInfoDia($metaCP, $vendedores, $cpDAO, $vendasDAO);
        $this->set('rankingDia', $rankingDia);
    }

    public function metaDetalhada7($mes, $ano, $grupo) // Relatorio detalhado por vendedor para meta de CJ
    {
        $this->metaDetalhada6($mes, $ano, $grupo);
        extract(Cupcake::$vars);
        $this->uses('MetasRanking');
        $metaProporcionalCJ = $this->MetasRanking->getMeta('7', $rankingMes->getMes(), $rankingMes->getAno(), Cupcake::$params[1]);
        $this->set('metaProporcionalCJ', $metaProporcionalCJ['meta']);
        $metaCJ = ($metaCP * ($metaProporcionalCJ['meta'] / 100));

        $vendasDAO = new VendasDAO('Vendas');
        $cjDAO = new CartaoJurosDAO('TransacoesDeVenda');
        $rankingMes->setInfoMes($metaCJ, $vendedores, $cjDAO, $vendasDAO);

        $rankingMes->setAjusteProjecao((float) $metaProporcionalCJ['meta']);
        $this->set('rankingMes', $rankingMes);

        $rankingAcumulado->setInfoAcumulado($metaCJ, $vendedores, $cjDAO, $vendasDAO);
        $rankingAcumulado->setAjusteProjecao((float) $metaProporcionalCJ['meta']);
        $rankingDia->setFatorMultiplicador($rankingMes->getFatorMultiplicador());
        $this->set('rankingAcumulado', $rankingAcumulado);

        $rankingDia->setInfoDia($metaCJ, $vendedores, $cjDAO, $vendasDAO);
        $rankingDia->setAjusteProjecao((float) $metaProporcionalCJ['meta']);
        $rankingDia->setFatorMultiplicador($rankingMes->getFatorMultiplicador());

        $this->set('rankingMes', $rankingMes);
        $this->set('rankingDia', $rankingDia);
    }


    public function metaDetalhada22($mes, $ano, $grupo) // Relatorio detalhado por vendedor para meta de SEGURO
    {
        $this->hideElements();

        $ano = (isset($_GET['ano']) === true) ? $_GET['ano'] : false;
        $mes = (isset($_GET['mes']) === true) ? $_GET['mes'] : false;

        $segurosDAO = new SegurosDAO('Seguros');
        $ranking = $segurosDAO->getDetalhadoPorVendedor($ano, $mes, Cupcake::$params[1]);
        $this->set('ranking', $ranking[Cupcake::$params[1]]);
    }

    public function metaDetalhada5($mes, $ano, $grupo) // Relatorio detalhado por vendedor para meta de ATIVACAO
    {
        $this->hideElements();

        $ano = (isset($_GET['ano']) === true) ? $_GET['ano'] : false;
        $mes = (isset($_GET['mes']) === true) ? $_GET['mes'] : false;

        $ativacoesDAO = new AtivacoesDAO('Ativacoes');
        $ranking = $ativacoesDAO->getDetalhadoPorVendedor($ano, $mes, Cupcake::$params[1]);
        $this->set('ranking', $ranking);

        $sql = "SELECT a.storeno loja,
                       date_format(a.date,'%m/%Y') mes_ano, 
                       count(distinct(a.xano)) AS conversions
                  FROM sqldados.xalog2 AS a
             LEFT JOIN sqldados.emp AS b ON(a.empno=b.no)
                 WHERE date between " . $ano . $mes . "01 
                   AND " . $ano . $mes . date('t', mktime(false, false, false, (int)$mes, 01, (int)$ano)) . "
                   AND a.doc not like '%TROCA%'
                   AND a.doc not like '%DEVOL%'
                   AND a.storeno in (" . Cupcake::$params[1] . ")
                   AND (a.empno NOT IN (30043,30044,203))
                   AND (a.payno not in (2,3,4,5,6,7,14,15,19,20,22,24,27,69,75,84,85,86,87,93,94,95,96,100,101,102,103,104,118,116,120,121,122,124,133,134,135,136,138,139,140,141,142,143,144,145,146,147,148,149,150,151,152,153,154,156,157,158,159,160,161,163,164,167,168,169,170,171,172,173,175,176))
          GROUP BY 1,2";

        $conversions = DB::restore($sql, array(), 2);
        $this->set('loja', $this->Lojas->getLoja(Cupcake::$params[1], 'saci_id'));
        $this->set('conversion', $conversions[0]["conversions"]);
    }

    public function consultarSeguro()
    {
        Auth::allowAllPermissions("Crediário");

        $ano = (isset($_GET['ano']) === true) ? $_GET['ano'] : date('Y');
        $mes = (isset($_GET['mes']) === true) ? $_GET['mes'] : date('m');
        $loja = (isset($_GET['loja']) === true) ? $_GET['loja'] : false;
        $diaIni = (isset($_GET['diaIni']) === true) ? str_pad($_GET['diaIni'], 2, '0', STR_PAD_LEFT) : '01';
        $diaFim = (isset($_GET['diaFim']) === true) ? str_pad($_GET['diaFim'], 2, '0', STR_PAD_LEFT) : str_pad(date('t', mktime(null, null, null, (int)$mes, 01, (int)$ano)), 2, '0', STR_PAD_LEFT);
        $maxDia = date('t', mktime(null, null, null, (int)$mes, 01, (int)$ano));

        $this->set('diaIni', $diaIni);
        $this->set('diaFim', $diaFim);
        $this->set('maxDia', $maxDia);

        $rankingMes = new RankingDetalhado('22', $loja, false, $mes, $ano);
        $this->set('rankingMes', $rankingMes);

        $segurosDAO = new SegurosDAO('Seguros');
        $seguros = ($loja !== false) ? $segurosDAO->getAll($ano . $mes . $diaIni, $ano . $mes . $diaFim, $loja) : [];
        $this->set('seguros', $seguros);

        $this->uses('Lojas');
        $this->set('lojas', $this->Lojas->getListaSimples('saci_id'));

        return Cupcake::render('vendas.consultarSeguro');
    }

    public function diasFora($loja)
    {
        $this->uses('MetasRanking');
        return $this->MetasRanking->getDiasFora($loja);
    }


    public function metaDetalhada14()
    {
        $this->hideElements();

        $ano = (isset($_GET['ano']) === true) ? $_GET['ano'] : false;
        $mes = (isset($_GET['mes']) === true) ? $_GET['mes'] : false;

        $this->set('mes', $mes);
        $this->set('ano', $ano);
        $this->set('loja', Cupcake::$params[1]);

        $chargebackDAO = new ChargebackDAO('Chargeback');
        $dados = $chargebackDAO->getAnaliticoChargeback($ano . $mes, Cupcake::$params[1]);
        $this->set('dados', $dados);
    }


    // public function metaDetalhada2()
    // {
    //     $this->hideElements();
    //     $this->uses('Lojas');
    //     $loja = $this->Lojas->getLoja(Cupcake::$params[1], 'saci_id');
    //     $this->set('loja', $loja);

    //     $this->uses('MetasCargos');
    //     $cargos = $this->MetasCargos->getGrupo($loja['emp_grupo']);
    //     $this->set('cargos', $cargos);

    //     $this->uses('MetasLotacao');
    //     $lotacao = $this->MetasLotacao->getResultado($_GET['mes'], $_GET['ano'], Cupcake::$params[1]);
    //     $lotacao = Cupcake::$models['MetasLotacaoModel']->keyUp($lotacao, 'tipo_id');
    //     $this->set('lotacao', $lotacao);

    // }


    public function marcas180()
    {
        $this->set('loja', Cupcake::$params[1]);

        $this->uses('ProdutosNFEntrada');
        $table = $this->ProdutosNFEntrada->geraDadosTemporarios(Cupcake::$params[1]);

        $this->uses('CentrosDeLucro');
        $this->set('centroDeLucro', $this->CentrosDeLucro->getCentroDeLucro(Cupcake::$params[0]));

        (Cupcake::$params[0] !== '0') ? $filtro = array('groupno = ' . Cupcake::$params[0]) : $filtro = array();

        $this->uses('Estoque');
        $total = $this->Estoque->getTotal(Cupcake::$params[1], $filtro, array(
            'GROUP BY' => 'Produtos.mfno'
        ));
        $parados = $this->Estoque->getParado(Cupcake::$params[1], $table, $filtro, array(
            'GROUP BY' => 'Produtos.mfno'
        ));
        $parados = Cupcake::$models['EstoqueModel']->keyUp($parados, 'marca');

        foreach ($total->result as $k => $marca) {
            $cod = $marca['marcaCod'];
            if (isset($parados[$cod]) === true) {
                $total->result[$k]['totalParado'] = $parados[$cod]['total'];
                $total->result[$k]['valorTotalParado'] = $parados[$cod]['valorTotal'];
                $total->result[$k]['custoMedioParado'] = $parados[$cod]['custoMedio'];
                $total->result[$k]['giro180'] = ((($total->result[$k]['total'] - $parados[$cod]['total']) * 100) / $total->result[$k]['total']);
            }
        }

        $navData = array_merge(array(
            'CupcakeLimit' => 25,
            'CupcakePage' => 1
        ), (array) unserialize(Criptonita::decode(@$_GET['navData'])));
        $this->set('navData', $navData);

        $total->page = $navData['CupcakePage'];
        $total->pageSize = $navData['CupcakeLimit'];

        usort($total->result, array(
            'VendasController',
            'order180'
        ));
        $this->set('lista', $total);

        return Cupcake::render('vendas.marcas180');
    }


    public function produtos180()
    {
        $this->set('loja', Cupcake::$params[2]);

        $this->uses('ProdutosNFEntrada');
        $table = $this->ProdutosNFEntrada->geraDadosTemporarios(Cupcake::$params[2]);

        $this->uses('CentrosDeLucro');
        $this->set('centroDeLucro', $this->CentrosDeLucro->getCentroDeLucro(Cupcake::$params[0]));

        $this->uses('Fornecedores');
        $this->set('fornecedor', $this->Fornecedores->getFornecedor(Cupcake::$params[1]));

        $this->uses('CompraGrupos');

        $filtros = array();
        (Cupcake::$params[0] !== '0') ? $filtros[] = 'groupno = ' . Cupcake::$params[0] : false;
        (Cupcake::$params[1] !== '0') ? $filtros[] = 'Produtos.mfno = ' . Cupcake::$params[1] : false;

        $this->uses('Estoque');
        $total = $this->Estoque->getTotal(Cupcake::$params[2], $filtros, array(
            'GROUP BY' => 'Estoque.prdno'
        ));
        $parados = $this->Estoque->getParado(Cupcake::$params[2], $table, $filtros, array(
            'GROUP BY' => 'Estoque.prdno'
        ));
        $parados = Cupcake::$models['EstoqueModel']->keyUp($parados, 'codigoInterno');

        $i = 0;
        foreach ($total->result as $k => $v) {
            $cod = $v['codigoInterno'];
            if (isset($parados[$cod]) === true) {
                if ($parados[$cod]['total'] > 0 && $i < 5) {
                    $total->result[$k]['destaque'] = true;
                }

                $total->result[$k]['totalParado'] = $parados[$cod]['total'];
                $total->result[$k]['valorTotalParado'] = $parados[$cod]['valorTotal'];
                $total->result[$k]['custoMedioParado'] = $parados[$cod]['custoMedio'];
                $total->result[$k]['giro180'] = ((($total->result[$k]['total'] - $parados[$cod]['total']) * 100) / $total->result[$k]['total']);
            }

            $i++;
        }

        $navData = array_merge(array(
            'CupcakeLimit' => 25,
            'CupcakePage' => 1
        ), (array) unserialize(Criptonita::decode(@$_GET['navData'])));
        $this->set('navData', $navData);

        $total->page = $navData['CupcakePage'];
        $total->pageSize = $navData['CupcakeLimit'];

        usort($total->result, array(
            'VendasController',
            'order180'
        ));
        $this->set('lista', $total);

        return Cupcake::render('vendas.produtos180');
    }


    public function order180($a, $b)
    {
        if ($a['valorTotalParado'] === $b['valorTotalParado']) {
            return 0;
        }

        ($a['valorTotalParado'] < $b['valorTotalParado']) ? $return = (1) : $return = (-1);
        return $return;
    }


    public function getParesPorCategoriaNoSemestre($loja, $semestre, $ano)
    {
        $dataIni = $this->Vendas->getPrimeiraDataSemestre($semestre . '/' . $ano);
        $dataFim = $this->Vendas->getUltimaDataSemestre($semestre . '/' . $ano);

        $pares = $this->newSelect(array(
            'cache' => true,
            'fields' => array(
                'CONCAT(SUBSTRING(Produtos.clno, 1, 3), \'00\') AS dep',
                'Vendas.price/100 as preco',
                'ROUND(SUM(Vendas.qtty/1000), 0) AS qtd'
            ),
            'joins' => array(
                'Produtos' => array(
                    'T' => 'prd',
                    'PK' => 'no',
                    'FK' => 'Vendas.prdno',
                    'Type' => 'LEFT'
                )
            ),
            'conditions' => array(
                'Vendas.storeno = ' . $loja,
                'Vendas.date BETWEEN ' . $dataIni . ' AND ' . $dataFim,
                'Vendas.empno NOT IN (202)'
            ),
            'options' => array(
                'GROUP BY' => 'Vendas.prdno',
                'ORDER BY' => 'Vendas.clno'
            )
        ))->listAll();
        return $pares->result;
    }


    public function liquidacao()
    {
        $FornecedoresController = $this->uses('Fornecedores');
        Cupcake::set("fornecedores", $this->Fornecedores->getListaSimplesSaci());

        $CompradoresController = $this->uses('Compradores');
        Cupcake::set("compradores", $this->Compradores->getListaSimples());

        $LojasController = $this->uses('Lojas');
        Cupcake::set("lojas", $this->Lojas->getListaSimples());

        $CentrosDeLucroController = $this->uses('CentrosDeLucro');
        Cupcake::set("grupos", $this->CentrosDeLucro->getListaAgrupada());
        Cupcake::set("cls", $this->CentrosDeLucro->getListaSimplesCentrosDeLucro());

        return Cupcake::render('vendas.liquidacao');
    }

    public function planejamentoAnual()
    {
        $this->set('title', "Vendas");
        return $this->planejamentoAnualMeta('1');
    }

    public function planejamentoAnualCp()
    {
        $this->set('title', "CP");
        return $this->planejamentoAnualMeta('6');
    }

    public function planejamentoAnualCj()
    {
        $this->set('title', "CJ");
        return $this->planejamentoAnualMeta('7');
    }

    public function planejamentoAnualAtivacao()
    {
        $this->set('title', "Ativações");
        return $this->planejamentoAnualMeta('5');
    }

    public function planejamentoAnualSeguro()
    {
        $this->set('title', "Seguros");
        return $this->planejamentoAnualMeta('22');
    }

    public function planejamentoAnualMeta($metaId)
    {
        $edita = (Cupcake::$userSession['tp_usr_id'] != '1' && Cupcake::$userSession['tp_usr_id'] != '61') ? false : true;
        $this->set('edita', $edita);
        $this->set('metaId', $metaId);
        $planejamento = new planejamentoAnual($metaId, Cupcake::param(1), Cupcake::param(2));

        $this->uses('MetasRanking');
        $this->uses('Lojas');

        $VendasDAO = new VendasDAO('Vendas');
        $planejamento->setLojas($this->Lojas);

        foreach ($planejamento->getlojas() as $loja) {
            foreach ($planejamento->getMeses() as $mes) {
                $ranking = new RankingDetalhado($metaId, $loja['saci_id'], false, $mes, $planejamento->getAno());
                $metaRanking = $this->MetasRanking->getMeta($metaId, $mes, $planejamento->getAno(), $loja['saci_id']);
                $meta = (float) $metaRanking['meta'];
                $ranking->setInfoMes($meta, 1, $VendasDAO);
                $planejamento->addRanking($loja['saci_id'], $mes, $ranking);
            }
        }

        $this->set("planejamento", $planejamento);
        return Cupcake::render('vendas.planejamento-anual');
    }

    public function importarResultadoDeSeguros()
    {
        return Cupcake::render('vendas.importa-resultado-de-seguros');
    }

    public function salvaResultadoDeSeguros($conteudo = false)
    {
        if ($conteudo === false) {
            $handle = fopen($_FILES['retorno']['tmp_name'], 'r');
            $conteudo = fread($handle, filesize($_FILES['retorno']['tmp_name']));
        }
        $conteudo = explode("\n", $conteudo);
        $data = explode(';', $conteudo[0]);

        array_shift($conteudo);

        $newFile = '';
        $array = [];
        foreach ($conteudo as $row) {
            $data = explode(',', $row);
            if (@$data[29] === 'ATIVO' && substr(@$data[5], 3, 7) === $_POST['mes'] . '/' . $_POST['ano']) {
                $splitName = explode(' ', $data[3]);
                $loja = (int) str_replace("L", "", $splitName[0]);

                if ((int) $loja !== 0) {
                    array_shift($splitName);
                }
                $vendedor = implode(' ', $splitName);
                $valor = str_replace('"R$ ', "", $data[12]) . "." . str_replace('"', "", $data[13]);
                $array[$loja][$vendedor][date('Ymd', strtotime(str_replace("/", "-", @$data[5])))][] = "{$valor},{$data[2]},{$data[8]},{$data[10]},{$data[11]}";
            }
        }

        ksort($array);
        foreach ($array as $loja => $vendedores) {
            ksort($array[$loja]);
            foreach ($vendedores as $vendedor => $datas) {
                ksort($array[$loja][$vendedor]);
                foreach ($datas as $data => $valores) {
                    foreach ($valores as $valor) {
                        $newFile .= $loja . "," . $vendedor . "," . $data . "," . $valor . "\n";
                    }
                }
            }
        }
        file_put_contents(dirname(__DIR__) . '/server/seguros/' . $_POST['ano'] . $_POST['mes'], $newFile);

        Flash::setAlert('Dados salvos com sucesso');
        header('location:' . Cupcake::url() . 'vendas/importar-resultado-de-seguros');
    }

    public function getNappVendas($dias)
    {
        $sql = "SELECT storeno cod_loja, 
                        xano cod_venda, 
                        CONCAT (date_format(date,'%d/%m/%Y'), ' ', SEC_TO_TIME(time)) data_hora, 
                        IF (doc like '%TROCA%','1', '0') troca, 
                        '0' cancelado, 
                        SUM((ABS(qtty/1000)*(price/100))-(discount/100)) total
                FROM sqldados.xalog2 
                WHERE storeno IN (13,18,21,22,27,37,52,53,55,58,60,61,66,72)
                    AND date BETWEEN DATE_SUB(Curdate(),interval {$dias} day)+0 AND curdate()+0 
                GROUP BY xano
                union
                SELECT loja cod_loja, 
                        sequencia cod_venda, 
                        CONCAT(date_format(datavenda,'%d/%m/%Y'), ' ', SEC_TO_TIME(ifnull(horaVenda,0))) data_hora, 
                        IF(valorvenda<0,'1', '0')  troca, 
                        '0' cancelado, 
                        SUM(valorvenda)/100 total
                FROM sqldados.tagVendas
                WHERE loja IN (13,18,21,22,27,37,52,53,55,58,60,61,66,72)
                    AND datavenda BETWEEN DATE_SUB(Curdate(),interval {$dias} day)+0 AND curdate()+0 
                GROUP BY sequencia";
        return DB::restore($sql, [], '2');
    }

    public function getVendasParaCupomDoDia($ini, $end)
    {
        $sql1 = "drop temporary table  IF EXISTS  sqltmp.cupom;";
        DB::run($sql1, [], '2');

        $sql2 = "create temporary table sqltmp.cupom
                    select a.storeno, 
                            a.date, 
                            a.xano, 
                            SUM(a.amt) ValorStiloA, 
                            (floor((SUM(amt))/25000))*2  Cupom
                	from sqlpdv.pxacrd as a
                    where a.date BETWEEN {$ini} AND {$end} 
                    and a.cardno=118
                    group by a.xano;";
        DB::run($sql2, [], '2');

        $sql = "SELECT a.storeno,
                        a.pdvno,
                        a.xano,
                        a.date,
                        a.custno client,
                        b.cpf_cgc cpf,
                        b.name,
                        a.storeno,
                        a.pdvno,
                        a.xano,
                        round(SUM(((ABS(a.qtty/1000)*(a.price/100)) - a.discount/100)),2) valor_compra,
                IF((SUM(((ABS(a.qtty/1000)*(a.price/100)) - a.discount/100)) / 100) > 0, 
                FLOOR((SUM(((ABS(a.qtty/1000)*(a.price/100)) - a.discount/100)) / 100)), 
                CEIL((SUM(((ABS(a.qtty/1000)*(a.price/100)) - a.discount/100)) / 100))) cupom_compra,
                ROUND(SUM(IF(a.vendno IN (14,433,13110,297), ((ABS(a.qtty/1000)*(a.price/100)) - a.discount/100), 0)),2) valor_patrocinado,
                IF((SUM(IF(a.vendno IN (14,433,13110,297), ((ABS(a.qtty/1000)*(a.price/100)) - a.discount/100), 0)) /100) > 0,
                FLOOR((SUM(IF(a.vendno IN (14,433,13110,297), ((ABS(a.qtty/1000)*(a.price/100)) - a.discount/100), 0)) /100)),
                CEIL((SUM(IF(a.vendno IN (14,433,13110,297), ((ABS(a.qtty/1000)*(a.price/100)) - a.discount/100), 0)) /100))) cupom_patrocinado
                FROM sqldados.xalog2 AS a 
                LEFT JOIN sqldados.custp AS b ON(a.custno=b.no)
                WHERE a.date BETWEEN {$ini} AND {$end}
                AND a.storeno in (11,18,47,48,53,56,37)
                    AND b.cpf_cgc <> 0
                GROUP BY a.custno, a.xano, a.pdvno, a.storeno
                HAVING cupom_compra <> 0
                ORDER BY storeno,pdvno, xano";
        return DB::restore($sql, [], '2');
    }
}
