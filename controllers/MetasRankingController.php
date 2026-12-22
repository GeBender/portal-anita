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
Requirer::file('DAO.VendasDAO');
Requirer::file('DAO.SegurosDAO');
Requirer::file('model.Vendas');
Requirer::file('model.TransacoesDeVenda');

class MetasRankingController extends Controller
{

    public function __construct()
    {
        // $controller = Cupcake::defineController();
        // Cupcake::defineAction($controller);

        // if (Cupcake::$action === 'etiquetas' || Cupcake::$action === 'geraPrecos') {
            Auth::allowAllPermissions("gerente");
            Auth::allowAllPermissions("Pessoal");
        // }
        parent::__construct();
    }

    public $diasFora = [
            20150822,
            20150823,
            20150904,
            20150905,
            20150906,
            20150907,
            20150908,
            20170523,
            20170524,
            20170525,
            20170526,
            20170527,
            20170528,
            20170529,
            20170530,
            20170531
    ];

    public $diasFora18 = [
            20160907,
            20160908,
            20160909,
            20160910,
            20160911,
            20160912,
            20160913,
            20160914
    ];

    public $diasFora13 = [20170803];

    public function getDiasFora($loja)
    {
        if ((int) $loja === 18) {
            return array_merge($this->diasFora, $this->diasFora18);
        } else if ((int) $loja === 13) {
            return array_merge($this->diasFora, $this->diasFora18, $this->diasFora13);
        } else {
            return $this->diasFora;
        }
    }

    /**
     * Retorna lista simplificada de compradores
     *
     * @param int $mes
     * @param int $ano
     *
     * @return array
     */
    public function getMetasDoMes($mes, $ano)
    {
        $metas = $this->newSelect(array(
                'conditions' => array(
                        'mes = ' . $mes,
                        'ano = ' . $ano
                )
        ))->listAll();
        return $this->MetasRanking->agrupaPorLojaTipo($metas->result);

    }

    public function getMetasDoAno($ano, $tipo)
    {
        $metas = $this->newSelect(array(
            'conditions' => array(
                'ano = ' . $ano,
                'tipo_id = ' . $tipo
            ),
            'options' => array(
                'ORDER BY' => 'loja, ano, mes'
            )
        ))->listAll();
        return $metas->result;

    }

    /**
     * Retorna uma meta
     *
     * @param int $tipo
     * @param int $mes
     * @param int $ano
     * @param int $loja
     *
     * @return void
     */
    public function getMeta($tipo, $mes, $ano, $loja)
    {
        return $this->newSelect(array(
                'conditions' => array(
                        'tipo_id = ' . $tipo,
                        'loja = ' . $loja,
                        'mes = ' . $mes,
                        'ano = ' . $ano,
                        'meta > 0.01'
                )
        ))->first();

    }

    public function getMetaObj($tipo, $mes, $ano, $loja)
    {
        return $this->newSelect(array(
                'conditions' => array(
                        'tipo_id = ' . $tipo,
                        'loja = ' . $loja,
                        'mes = ' . $mes,
                        'ano = ' . $ano
                )
        ))->result;

    }

    public function getRanking1($lojas, $ini, $fim)
    {
        return $this->getRankingDeVendas($lojas, $ini, $fim);

    }

    /**
     * Seleciona o ranking de vendas das lojas informadas, no periodo informado
     *
     * @param array $lojas
     * @param int $ini
     * @param int $fim
     *
     * @return array
     */
    public function getRankingDeVendas($lojas, $ini, $fim)
    {
        $ranking = array();
        $this->uses('Vendas');

        foreach ($lojas as $k => $loja) {
            $vendas = $this->Vendas->newSelect(array(
                    'cache' => true,
                    'clear' => true,
                    'table' => 'xalog2',
                    'fields' => array(
                            '((SUM(ABS(xalog2.qtty/1000) * xalog2.price - xalog2.discount)) / 100) AS valor'
                    ),
                    'conditions' => array(
                            'xalog2.storeno = ' . $k,
                            'date >= ' . $ini,
                            'date <= ' . $fim
                    ),
                    'options' => array(
                            'GROUP BY' => 'xalog2.storeno',
                            'ORDER BY' => 'xalog2.storeno'
                    )
            ))->listAll();

            $newVendasSQL = "SELECT SQL_CACHE sum(valorVenda)/100 AS valor
            FROM sqldados.tagVendas xalog2
            WHERE 1=1 AND (xalog2.loja = {$k}) AND (datavenda >= {$ini}) AND (datavenda <= {$fim}) GROUP BY xalog2.loja ORDER BY xalog2.loja ASC;";
            $newVendas = DB::restore($newVendasSQL, [], 2);

            if (@$_GET['audita'] && $k == @$_GET["loja"] && @$_GET['meta'] == 1) {
                echo "Loja: <b> ".@$_GET['loja'].'</b><br>';
                echo "Meta: <b>".@$_GET['meta'].' (vendas)</b><br>';
                echo "Vendas: <b> R$ ".number_format((float) $vendas->result[0]['valor'], 2, ',', '.').'</b><br>';
            }

            (isset($vendas->result[0]) === false && isset($newVendas[0]) == false) ? $ranking[$k] = 0 : $ranking[$k] = ((float) $vendas->result[0]['valor'] + (float) $newVendas[0]['valor']);
        }
        arsort($ranking);
        return $ranking;
    }

    public function getRankingDeVendasSite($lojas, $ini, $fim)
    {
        $ranking = array();
        $this->uses('Vendas');

        foreach ($lojas as $k => $loja) {
            $vendasSiteSql = "SELECT ROUND(SUM((ABS(a.qtty/1000)*(a.price))-a.discount)/100, 2) AS valor
                        FROM sqldados.xalog2 AS a
                   LEFT JOIN sqldados.emp AS b on a.empno = b.no
                       WHERE a.storeno = 999 
                         AND a.date BETWEEN {$ini} AND {$fim}
                         AND b.storeno = {$k}
                         AND b.storeno <> 999
                    GROUP BY a.storeno, a.empno;";    
            $vendasSite = DB::restore($vendasSiteSql, [], 2);
            (isset($vendasSite[0]) === false) ? $ranking[$k] = 0 : $ranking[$k] = ((float) $vendasSite[0]['valor']);
        }
        arsort($ranking);
        return $ranking;
    }

    /**
     * Seleciona o ranking de vendas das lojas informadas, no periodo informado
     *
     * @param array $lojas
     * @param int $ini
     * @param int $fim
     *
     * @return array
     */
    public function getRankingCrediario($lojas, $ini, $fim)
    {

        $ranking = array();
        $absoluto = array();
        $this->uses('TransacoesDeVenda');

        $this->uses('Lojas');
        $stiloA = $this->Lojas->getPorGrupo(2);
        $stiloA = Cupcake::$models['LojasModel']->keyUp($stiloA, 'saci_id');

        $sql = "SELECT SUM(ifnull(pxacrd.amt,0))/100 AS valor,
                       pxa.storeno AS loja
                  FROM sqlpdv.pxa
             LEFT JOIN sqldados.ecflogc ON (pxa.storeno = ecflogc.storeno AND pxa.pdvno = ecflogc.pdvno AND pxa.xano = ecflogc.xano)
             LEFT JOIN sqlpdv.pxacrd ON (pxa.storeno = pxacrd.storeno AND pxa.pdvno = pxacrd.pdvno AND pxa.xano = pxacrd.xano AND pxacrd.cardno = 118)
                 WHERE pxa.date BETWEEN {$ini} AND {$fim}
                   AND pxa.nfse NOT IN ('XA')
                   AND pxa.amt > 0
                   AND NOT (pxa.bits&pow(2,0))
                   AND NOT (pxa.bits&pow(2,4))
                   AND ifnull(pxacrd.cardno,0) = 118
              GROUP BY pxa.storeno";
        $cartoes = DB::restore($sql, array(), "3");

        foreach ($cartoes as $cartoes_loja) {
            $ranking[$cartoes_loja["loja"]] = (float)$cartoes_loja["valor"];
        }
        
        foreach ($lojas as $k => $loja) {
            $newCrediarioSQL = "SELECT SQL_CACHE sum(cartaoproprio/100) AS valor
            FROM sqldados.tagVendas xalog2
            WHERE 1=1 AND (xalog2.loja = {$k}) AND (datavenda >= {$ini}) AND (datavenda <= {$fim}) GROUP BY xalog2.loja ORDER BY xalog2.loja ASC;";
            $newCrediario = DB::restore($newCrediarioSQL, [], 2);

            @$valor = (float) $ranking[$k] + (float)$newCrediario[0]["valor"];
            $ranking[$k] = @(($valor * 100) / $loja['1']['meta']);
            $absoluto[$k] = $valor;
        }

        arsort($ranking);
        $crediarios = array();
        foreach ($ranking as $k => $v) {
            $crediarios[$k]['proporcional'] = $v;
            @$crediarios[$k]['absoluto'] = $absoluto[$k];
        }

        return $crediarios;

    }

    /**
     * Seleciona o ranking de descontos das lojas informadas, no periodo informado
     *
     * @param array $lojas
     * @param int $ini
     * @param int $fim
     *
     * @return array
     */
    public function getRankingDesconto($lojas, $ini, $fim)
    {
        $ranking = array();
        $this->uses('Vendas');

        foreach ($lojas as $k => $loja) {
            if ($k === 18) {
                $this->diasFora = array_merge($this->diasFora, $this->diasFora18);
            } else if ($k === 13) {
                $this->diasFora = array_merge($this->diasFora, $this->diasFora18, $this->diasFora13);
            }

            $sql2 = 'SELECT (sum(IF(b.storeno <> 0, 0, a.discount) + 0) / 100) desconto_automatico
                       FROM sqldados.eord as a
                  LEFT JOIN sqldados.desclog as b USING (storeno , ordno , pdvno , date)
                      WHERE a.date BETWEEN '.$ini.' AND '.$fim.'
                        AND a.date NOT IN('.implode(',', $this->diasFora).')
                        AND a.status = 3
                        AND a.discount <> 0
                        AND a.storeno = '.$k;
            $ativaDesconto = DB::restore($sql2, array(), 2);
            $descontoAtiva = 0;

            foreach ($ativaDesconto as $v) {
                $descontoAtiva += $v['desconto_automatico'];
            }

            $descontos = $this->Vendas->newSelect(array(
                    'cache' => true,
                    'clear' => true,
                    'table' => 'xalog2',
                    'fields' => array(
                            'ROUND(SUM(ABS(xalog2.qtty / 1000) * (xalog2.price / 100)), 2) AS venda_bruta',
                            'ROUND(((SUM(IF(xalog2.date NOT IN('.implode(',', $this->diasFora).'), (discount), 0)) / 100) / SUM(ABS(xalog2.qtty / 1000) * (xalog2.price / 100)) ), 2) AS proporcional',
                            'ROUND((SUM(IF(xalog2.date NOT IN('.implode(',', $this->diasFora).'), (discount), 0)) / 100), 2) absoluto',
                            'xalog2.storeno'
                    ),
                    'joins' => array(
                            'emp' => array(
                                    'T' => 'emp',
                                    'PK' => 'no',
                                    'FK' => 'xalog2.empno'
                            )
                    ),
                    'conditions' => array(
                            'xalog2.storeno = ' . $k,
                            'date >= ' . $ini,
                            'date <= ' . $fim,
                            '(s4 <> \'9999\')',
                            'empno <> 202'
                    ),
                    'options' => array(
                            'GROUP BY' => 'xalog2.storeno',
                            'ORDER BY' => 'xalog2.storeno'
                    )
            ))->listAll();

            (isset($descontos->result[0]['proporcional']) === true) ? $ranking[$k] = ((($descontos->result[0]['absoluto'] - $descontoAtiva) / ($lojas[$k][1]['realizado'])) * 100) : $ranking[$k] = 0;
            (isset($descontos->result[0]['absoluto']) === true) ? $absoluto[$k] = ($descontos->result[0]['absoluto'] - $descontoAtiva) : $absoluto[$k] = 0;
        }//end foreach

        arsort($ranking);
        $descontosArray = array();
        foreach ($ranking as $k => $v) {
            $descontosArray[$k]['proporcional'] = $v;
            $descontosArray[$k]['absoluto'] = $absoluto[$k];
        }
//dbg($descontosArray);
        return $descontosArray;

    }

    /**
     * Seleciona o ranking de vendas das lojas informadas, no periodo informado
     *
     * @param array $lojas
     * @param int $ini
     * @param int $fim
     *
     * @return array
     */
    public function getRankingAproveitamento($lojas, $ini, $fim)
    {
        $ranking = [];
        foreach ($lojas as $k => $loja) {
            $sqlItens = "SELECT (SUM(qtty) / 1000) AS itens
                           FROM xalog2
                          WHERE date BETWEEN $ini AND $fim
                            AND storeno = $k
                            AND doc NOT LIKE '%DEVOL%'
                            AND prdno NOT IN (88186, 88187, 88188)
                       GROUP BY storeno";

            $itens = DB::restore($sqlItens, [], 2);

            $sqlItens2 = "SELECT SUM(quantidade) AS itens
                            FROM sqldados.tagVendas 
                           WHERE datavenda >= $ini
                             AND datavenda <= $fim
                             AND loja = $k";

            $itens2 = DB::restore($sqlItens2, [], 2);

            $sqlVendas = "SELECT COUNT(distinct xano) AS vendas
                            FROM xalog2
                           WHERE storeno = $k
                             AND date BETWEEN $ini AND $fim
                             AND doc NOT LIKE '%TROCA%'
                             AND doc NOT LIKE '%DEVOL%'
                             AND prdno NOT IN (88186, 88187, 88188);";
            $vendas = DB::restore($sqlVendas, [], 2);

            $sqlVendas2 = "SELECT COUNT(DISTINCT venda) AS vendas
                             FROM sqldados.tagVendas 
                            WHERE datavenda >= $ini
                              AND datavenda <= $fim 
                              AND loja = $k
                              AND valorVenda > 0";
            $vendas2 = DB::restore($sqlVendas2, [], 2);

            $total_items = ((int) $itens[0]['itens'] + (int) $itens2[0]['itens']);
            $total_vendas = ((int) $vendas[0]['vendas'] + (int) $vendas2[0]['vendas']);
            $resultado = ($total_vendas > 0) ? round(($total_items / $total_vendas), 2) : 0;
            
            // echo "<!--";
            // echo $sqlVendas . "<br><br>";
            // echo $sqlVendas2 . "<br><br>";
            // echo $k . ": <br>";
            // echo "itens: " . $itens[0]['itens'] . " + " . $itens2[0]['itens'] . " = " . $total_items . "<br>";
            // echo "vendas: " . $vendas[0]['vendas'] . " + " . $vendas2[0]['vendas'] . " = " . $total_vendas . "<br>";
            // echo "resultado: " . $resultado;
            // echo "<br><br>-->";
            
            $ranking[$k]['proporcional'] = ($total_vendas > 0) ? round(($total_items / $total_vendas), 2) : 0;
            $ranking[$k]['absoluto'] = @$vendas[0]['vendas'];
        }
        arsort($ranking);
        return $ranking;
    }

    /**
     * Seleciona o ranking de vendas das lojas informadas, no periodo informado
     *
     * @param array $lojas
     * @param int $ini
     * @param int $fim
     *
     * @return array
     */ 
    public function getRankingDeMargem($lojas, $ini, $fim)
    {
        $ranking = array();
        $this->uses('Vendas');
        foreach ($lojas as $k => $loja) {
            $sql = "SELECT ROUND(SUM(Vendas.qtty / 1000), 0) AS itens,
                           ((SUM(ABS(Vendas.qtty / 1000) * Vendas.price - Vendas.discount)) / 100) AS valor,
                           date_format(Vendas.date, '%m/%Y') AS mes,
                           -- ROUND(((((SUM(ABS(Vendas.qtty / 1000) * Vendas.price - Vendas.discount) / 100) - (SUM((Vendas.qtty / 1000) * (Vendas.cost_cm / 100)) / 100)) * 100) / (SUM(ABS(Vendas.qtty / 1000) * Vendas.price - Vendas.discount) / 100)) , 2) margem,
                           ROUND(SUM((Vendas.qtty / 1000) * IFNULL(a.custo_bruto, Vendas.cost_cm / 100)) / 100, 2) AS absoluto,
                           ROUND(((((SUM(ABS(Vendas.qtty / 1000) * Vendas.price - Vendas.discount) / 100) - (SUM((Vendas.qtty / 1000) * IFNULL(a.custo_bruto, Vendas.cost_cm / 100)) / 100)) * 100) / (SUM(ABS(Vendas.qtty / 1000) * Vendas.price - Vendas.discount) / 100)) ,2) margem_bruta
                      FROM xalog2 Vendas
                        LEFT JOIN pxaprd AS pxaprd ON
                            pxaprd.storeno = Vendas.storeno
                            AND Vendas.pdvno = pxaprd.pdvno
                            AND Vendas.xano = pxaprd.xano
                            AND Vendas.prdno = pxaprd.prdno
                            AND Vendas.grade = pxaprd.grade
                        left join educ as a ON
                            (Vendas.prdno = a.prdno
                            and a.ym = MID(date_sub(curdate(), interval 1 month)+ 0, 1, 6) )
                        WHERE
                            1 = 1
                            AND (Vendas.storeno = {$k})
                            AND (date >= {$ini})
                            AND (date <= {$fim})
                            AND (Vendas.empno NOT IN (202))
                        GROUP BY
                            Vendas.storeno
                        ORDER BY
                            Vendas.date ASC";
            $margens = DB::restore($sql, array(), 2);
            (isset($margens[0]['margem_bruta']) === true) ? $ranking[$k]['proporcional'] = $margens[0]['margem_bruta'] : $ranking[$k]['proporcional'] = 0;
            (isset($margens[0]['absoluto']) === true) ? $ranking[$k]['absoluto'] = $margens[0]['absoluto'] : $ranking[$k]['absoluto'] = 0;
        }//end foreach

        arsort($ranking);
        return $ranking;

    }

    public function getRankingDeSeguro($lojas, $ano, $mes) {
        $segurosDAO = new SegurosDAO('Seguros');
        $seguros = $segurosDAO->getDetalhadoPorVendedor($ano, $mes, false);
        $seguros = $segurosDAO->getDetalhadoPorVendedor($ano, $mes, false);
        $ranking = [];
        foreach ($seguros as $loja => $tipos) {
            foreach($tipos as $tipo => $vendedores) {
                if (isset($ranking[$loja]) === false) {
                    $ranking[$loja]['absoluto'] = 0;
                }
                foreach ($vendedores as $vendedor => $seguros) {
                    $ranking[$loja]['absoluto'] += (int) @$vendedores[$vendedor]['RESULTADO'];
                }
            }
        }

        foreach ($ranking as $key => $value) {
            $proporcional = ((float) @$lojas[$key][5]['meta'] > 0) ? (($ranking[$key]['absoluto'] * 100) / (float) @$lojas[$key][5]['meta']) : 0;
            $ranking[$key]['proporcional'] = $proporcional;
        }
        arsort($ranking);
        return $ranking;
    }

    /**
     * Seleciona o ranking de ativacao das lojas informadas, no periodo informado
     *
     * @param array $lojas
     * @param int $ini
     * @param int $fim
     *
     * @return array
     */

    public function getRankingDeAtivacao($lojas, $ini, $fim) {
        $this->getRankingAtivacao($lojas, $ini, $fim);
    }

    public function getRankingAtivacao($lojas, $ini, $fim)
    {
        $ativacoesDAO = new AtivacoesDAO('Ativacoes');
        $mes = substr($fim, 4, 2);
        $ano = substr($fim, 0, 4);
        
        $ranking = $ativacoesDAO->getAtivacoesPorLoja($ano, $mes);

        arsort($ranking);
        return $ranking;
    }

    /**
     * Seleciona o ranking de ativacao das lojas informadas, no periodo informado
     *
     * @param array $lojas
     * @param int $ini
     * @param int $fim
     *
     * @return array
     */
    public function getRankingAbertura($lojas, $ini, $fim)
    {
        $ranking = array();
        foreach ($lojas as $loja) {
            $ranking[$loja['saci_id']] = 0;
        }

        $this->uses('Crediario');
        $ativacoes = $this->Crediario->newSelect(array(
                'cache' => true,
                'clear' => true,
                'table' => 'custp',
                'fields' => array(
                        'storeno loja',
                        'count(*) aberturas'
                ),
                'conditions' => array(
                        'sincedt >= ' . $ini,
                        'sincedt <= ' . $fim,
                        'no <> id_sname',
                        'crlimit > 0',
                        'storeno not in(999,36,0,50)'
                ),
                'options' => array(
                        'GROUP BY' => 'storeno',
                        'ORDER BY' => 'storeno'
                )
        ))->listAll();

        foreach ($ativacoes->result as $cadaLoja) {
            $ranking[$cadaLoja['loja']] = $cadaLoja['aberturas'];
        }

        arsort($ranking);
        return $ranking;

    }

    /**
     * Seleciona o ranking de ativacao das lojas informadas, no periodo informado
     *
     * @param array $lojas
     * @param int $ini
     * @param int $fim
     *
     * @return array
     */
    public function getRankingDeCanceladas($lojas, $ini, $fim)
    {
        $ConductorHelper =  Cupcake::usesHelper("conductor");
        $mes = (int) substr($fim, 4, 2);
        $ano = (int) substr($fim, 0, 4);
        $ConductorHelper->setFiles("", $mes, $ano);

        $ranking = array();
        foreach ($lojas as $loja) {
            if (isset($loja['saci_id']) === true) {
                $MetasRanking = new MetasRankingModel();
                foreach($ConductorHelper->chargeback[$loja['saci_id']] as $line) {
                    $value = str_replace("\"", "", implode("", $line));
                    // var_dump($value);
                    // var_dump(floatval($value));
                    @$ranking[$loja['saci_id']]['absoluto'] += (float) $value;
                    // dbg(@$ranking[$loja['saci_id']]['absoluto']);
                }
                $conta = $MetasRanking->getMetaAbsoluta($lojas[$loja['saci_id']][7]);
                @$ranking[$loja['saci_id']]['proporcional'] = ($conta > 0) ? @(($ranking[$loja['saci_id']]['absoluto'] * 100) / $conta) : 0; 
            }
        }
        arsort($ranking);
        return $ranking;

    }

    /**
     * Seleciona o ranking de ativacao das lojas informadas, no periodo informado
     *
     * @param int $ini
     * @param int $fim
     *
     * @return array
     */
    public function getRankingDeFixas($lojas, $ini, $fim)
    {
        $ranking = array();
        $sql = "
                SELECT a.storeno AS loja,
                       SUM(e.auxMy5/100) AS valor
                  FROM sqlpdv.pxa a
            INNER JOIN sqldados.ecflogc e ON
                      ( a.date = e.date
                    AND a.storeno = e.storeno
                    AND a.pdvno = e.pdvno
                    AND a.xano = e.xano )
                  WHERE a.date BETWEEN {$ini} AND {$fim}
               GROUP BY a.storeno";
        $juros = DB::restore($sql, array(), 3);

        foreach ($juros as $juros_loja) {
            $ranking[$juros_loja["loja"]] = $juros_loja["valor"];
        }

        $mes = substr($ini, 4, 2);
        $ano = substr($ini, 0, 4);
        foreach ($lojas as $k => $loja) {
            $newJurosSQL = "SELECT SQL_CACHE sum(valorjuros/100) AS valor
            FROM sqldados.tagVendas xalog2
            WHERE 1=1 AND (xalog2.loja = {$k}) AND (datavenda >= {$ini}) AND (datavenda <= {$fim}) GROUP BY xalog2.loja ORDER BY xalog2.loja ASC;";
            $newJuros = DB::restore($newJurosSQL, [], 2);

            $metaVenda = $this->getMeta(1, $mes, $ano, $k);
            $metaCartao = $this->getMeta(6, $mes, $ano, $k);
            $meta_absoluto_cartao = (((float) $metaCartao['meta'] * $metaVenda['meta']) / 100);

            @$valor = $ranking[$k] + (float) $newJuros[0]['valor'];
            // dbg((float) $metaVenda['meta']);
            // dbg((float) $metaCartao['meta']);
            // dbg((float) $valor);
            // dbg($meta_absoluto_cartao);
            $proporcional = @(($valor * 100) / (float) $meta_absoluto_cartao);
            $ranking[$k] = array("absoluto" => $valor, "proporcional" => $proporcional);

            // dbg($metaVenda);
            // dbg($metaCartao);
            // dbg($ranking[$k]);
            // dbg($this->MetasRanking->getMetaAbsoluta($metaCartao), true);
        }

        return $ranking;
    }

    /**
     * Seleciona o ranking de ativacaoo das lojas informadas, no periodo informado
     *
     * @param int $tipo
     * @param array $lojas
     * @param int $ano
     * @param int $mes
     *
     * @return array
     */
    public function getRankingSalvo($tipo, $lojas, $ano, $mes)
    {
        $ranking = array();
        $this->uses('MetasRealizadas');

        $salvo = $this->MetasRealizadas->getRealizadasPorLoja($tipo, $ano, $mes);
        foreach ($salvo as $k => $realizado) {
            if (isset($lojas[$k]) === true) {
                $ranking[$k] = $realizado;
            }
        }

        arsort($ranking);
        return $ranking;

    }

    /**
     * Pega os funcionarios por loja em um mes/ano
     *
     * @param int $mes
     * @param int $ano
     *
     * @return array
     */
    public function getFuncionarios($mes, $ano)
    {
        $funcionarios = $this->newSelect(array(
                'conditions' => array(
                        'mes = ' . $mes,
                        'ano = ' . $ano,
                        'tipo_id = 11'
                )
        ))->listAll();

        $funcionarioLoja = array();
        foreach ($funcionarios->result as $funcionario) {
            $funcionarioLoja[$funcionario['loja']] = (int) $funcionario['meta'];
        }

        return $funcionarioLoja;

    }

    /**
     * Pega os salarios por loja em um mes/ano
     *
     * @param int $mes
     * @param int $ano
     *
     * @return array
     */
    public function getSalarios($mes, $ano)
    {
        $salarios = $this->newSelect(array(
                'conditions' => array(
                        'mes = ' . $mes,
                        'ano = ' . $ano,
                        'tipo_id = 12'
                )
        ))->listAll();

        $salariosLoja = array();
        foreach ($salarios->result as $salario) {
            $salariosLoja[$salario['loja']] = $salario['meta'];
        }

        return $salariosLoja;

    }

    /**
     * Pega os salarios por loja em um mes/ano
     *
     * @param int $mes
     * @param int $ano
     *
     * @return array
     */
    public function getSalariosSubGerencia($mes, $ano)
    {
        $salarios = $this->newSelect(array(
                'conditions' => array(
                        'mes = ' . $mes,
                        'ano = ' . $ano,
                        'tipo_id = 15'
                )
        ))->listAll();

        $salariosLoja = array();
        foreach ($salarios->result as $salario) {
            $salariosLoja[$salario['loja']] = $salario['meta'];
        }

        return $salariosLoja;

    }

    /**
     * Pega os funcionarios por loja em um mes/ano
     *
     * @param array $vendas
     * @param array $funcionarios
     *
     * @return array
     */
    public function getRankingProdutividade($vendas, $funcionarios)
    {
        $ranking = array();
        foreach ($funcionarios as $k => $funcionario) {
            if (isset($vendas[$k]) === true) {
                ((int) $funcionario > 0) ? $ranking[$k] = ($vendas[$k] / $funcionario) : $ranking[$k] = 0;
            }
        }

        arsort($ranking);
        return $ranking;

    }

    /**
     * Ranking de inadimmplencias
     *
     * @param array $lojas
     * @param int $periodo
     *
     * @return array
     */
    public function getRankingInadimplencia($lojas, $periodo)
    {
        $ranking = array();
        $this->uses('ParcelasDoCrediario');
        foreach ($lojas as $k => $loja) {
            $inadimplencia = $this->ParcelasDoCrediario->newSelect(array(
                    'cache' => true,
                    'clear' => true,
                    'table' => 'itxa',
                    'fields' => array(
                            'storeno loja',
                            'ROUND((((SUM(instamt) - SUM(paidamt)) / SUM(instamt))*100), 2) as inadimplencia',
                            '(SUM(instamt) - SUM(paidamt)) AS absoluto'
                    ),
                    'conditions' => array(
                            'duedate BETWEEN ((DATE_SUB(CURDATE(), INTERVAL ' . ($periodo + 1) . ' MONTH)) + 0) AND ((DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) + 0)',
                            'itxa.status <> 5',
                            'storeno = ' . $k
                    ),
                    'options' => array(
                            'GROUP BY' => 'itxa.storeno',
                            'ORDER BY' => 'itxa.storeno'
                    )
            ))->listAll();

            if (isset($inadimplencia->result[0]) === true) {
                $ranking[$k]['proporcional'] = $inadimplencia->result[0]['inadimplencia'];
                $ranking[$k]['absoluto'] = $inadimplencia->result[0]['absoluto'];
            }
        }//end foreach

        asort($ranking);
        return $ranking;

    }

    /**
     * Deixa o array de lojas com os campos necessarios para o ranking
     *
     * @param array $lojas
     * @param array $metasTipo
     *
     * @return array
     */
    public function acoplaMetasAAsLojas($lojas, $metasTipo)
    {
        foreach ($lojas as $k => $loja) {
            foreach ($metasTipo as $meta) {
                $lojas[$k]['posicao'] = 0;
                $lojas[$k]['pontos'] = 0;
                $lojas[$k][$meta['id']] = array(
                        'meta' => 0,
                        'realizado' => 0,
                        'posicao' => 0,
                        'proporcao' => 0
                );
            }
        }

        return $lojas;

    }

    /**
     * Deixa o array de lojas com as metas
     *
     * @param array $lojas
     * @param array $metas
     *
     * @return array
     */
    public function acoplaMetas($lojas, $metas)
    {
        foreach ($lojas as $k => $loja) {
            (isset($metas[$k]) === true) ? $metasLoja = $metas[$k] : $metasLoja = array();
            foreach ($metasLoja as $meta) {
                $lojas[$k][$meta['tipo_id']]['meta'] = $meta['meta'];
            }
        }

        return $lojas;

    }

    /**
     * Deixa o array de lojas com o realizado de um tipo
     *
     * @param array $lojas
     * @param int $tipoMeta
     * @param array $realizados
     *
     * @return array
     */
    public function acoplaRealizado($lojas, $tipoMeta, $realizados)
    {
        foreach ($realizados as $k => $realizado) {
            if (isset($lojas[$k]) === true) {
                $lojas[$k][$tipoMeta]['realizado'] = $realizado;
            }
        }

        return $lojas;

    }

    /**
     * Deixa o array de lojas com o realizado do tipo "fixas"
     *
     * @param array $lojas
     * @param array $realizados
     *
     * @return array
     */
    public function acoplaComAbsoluto($lojas, $tipo, $realizados)
    {
        foreach (@$realizados as $k => $realizado) {
            if (@isset($lojas[$k]) === true) {
                @$lojas[$k][$tipo]['realizado'] = $realizado['proporcional'];
                @$lojas[$k][$tipo]['absoluto'] = $realizado['absoluto'];
                @$lojas[$k][$tipo]['compara'] = $realizado['compara'];
            }
        }

        return $lojas;

    }

    /**
     * Deixa o array de lojas com as proporcoes entre metas e realizados
     *
     * @param array $lojas
     * @param array $metasTipo
     *
     * @return array
     */
    public function acoplaProporcoes($lojas, $metasTipo)
    {
        $i = 0;
        foreach ($lojas as $k => $loja) {
            foreach ($metasTipo as $metaTipo) {
                if (isset($lojas[$k][$metaTipo['id']]) === true && (bool) $lojas[$k][$metaTipo['id']]['proporcao'] === false) {
                    $lojas[$k][$metaTipo['id']]['proporcao'] = $this->calculaProporcao((float) $lojas[$k][$metaTipo['id']]['meta'], (float) $lojas[$k][$metaTipo['id']]['realizado']);
                }
            }
        }

        return $lojas;

    }

    /**
     * Calcula uma proporcao entre dois numeros
     *
     * @param float $meta
     * @param float $realizado
     *
     * @return float
     */
    public function calculaProporcao($meta, $realizado)
    {
        if ($meta === 0) {
            return 0;
        }

        (is_array($realizado) === true) ? $dif = ($realizado['proporcional'] - $meta) : $dif = ($realizado - $meta);

        ($meta > 0) ? $proporcao = (($dif * 100) / $meta) : $proporcao = 0;
        return $proporcao;

    }

    /**
     * Acopla as pontuacoes das metas
     *
     * @param array $lojas
     * @param array $metasTipo
     *
     * @return array
     */
    public function acoplaPosicoes($lojas, $metasTipo, $lojasDiretoria)
    {
        foreach ($metasTipo as $metaTipo) {
            $ranking = array();
            foreach ($lojas as $k => $loja) {
                $ranking[$k] = $loja[$metaTipo['id']]['proporcao'];
            }

            ($metaTipo['direcao'] === 'DESC') ? arsort($ranking) : asort($ranking);
            $i = 1;
            $proporcaoAnterior = false;
            foreach ($ranking as $k => $posicao) {
                if (in_array($k, $lojasDiretoria) === false) {
                    if ($lojas[$k][$metaTipo['id']]['proporcao'] === $proporcaoAnterior) {
                        $i--;
                    }
                    // Peso ranking
                    if (
                        $metaTipo['tipo'] != 'configuracao' &&
                        $metaTipo['id'] != 2 &&  // Lotacao
                        $metaTipo['id'] != 3 &&  // Margem
                        $metaTipo['id'] != 4 &&  // Giro 180
                        $metaTipo['id'] != 8 &&  // Desconto
                        // || ($metaTipo['id'] == 8 && $lojas[$k]['emp_grupo'] == 1) // Desconto grupo Anita
                        $metaTipo['id'] != 9 &&  // Inadimpencia 6 meses
                        $metaTipo['id'] != 10 && // Inadimpencia 12 meses
                        $metaTipo['id'] != 13 && // Abertura
                        // $metaTipo['id'] != 14 && // Chargeback
                        // $metaTipo['id'] != 16 && // Aproveitamento
                        $metaTipo['id'] != 17 && // Giro 150
                        $metaTipo['id'] != 18 && // Giro 120
                        $metaTipo['id'] != 20 && // Energia
                        $metaTipo['id'] != 21 // Perdas
                    ) {
                        $lojas[$k][$metaTipo['id']]['posicao'] = $i;
                    } else {
                        $lojas[$k][$metaTipo['id']]['posicao'] = 0;
                    }

                    $i++;
                    $proporcaoAnterior = $lojas[$k][$metaTipo['id']]['proporcao'];
                }
            }
        }//end foreach

        return $lojas;

    }

    /**
     * Acopla as posicoes nas lojas somando as posicoes das metas
     *
     * @param array $lojas
     * @param array $metasTipo
     *
     * @return array
     */
    public function acoplaPontos($lojas, $metasTipo)
    {
        foreach ($lojas as $k => $loja) {
            $pontos = 0;
            foreach ($metasTipo as $metaTipo) {
                $pontos += $loja[$metaTipo['id']]['posicao'];
            }

            $lojas[$k]['pontos'] = $pontos;
        }

        return $lojas;

    }

    /**
     * Ordena lojas pelos pontos, gerando a posicao geral do ranking
     *
     * @param array $lojas
     *
     * @return array
     */
    public function ordena($lojas, $lojasDiretoria)
    {
        $ranking = array();
        $diretoria = array();

        foreach ($lojas as $k => $loja) {
            if (in_array($k, $lojasDiretoria) === true) {
                $diretoria[$k] = $loja;
                $loja['diretoria'] = true;
                $loja['posicao'] = 0;
            } else {
                $ranking[$k] = $loja['pontos'];
            }
        }

        asort($ranking);
        $novaOrdem = array();
        $i = 1;
        foreach ($ranking as $k => $posicao) {
            $lojas[$k]['posicao'] = $i;
            $novaOrdem[$k] = $lojas[$k];
            $i++;
        }

        foreach ($diretoria as $k => $v) {
            $novaOrdem[$k] = $v;
        }

        return $novaOrdem;

    }

    /**
     * Ordena por um tipo de meta
     *
     * @param array $lojas
     * @param int $tipo
     *
     * @return array
     */
    public function ordenaPorTipo($lojas, $tipo)
    {
        $ranking = array();
        foreach ($lojas as $k => $loja) {
            $ranking[$k] = $loja[$tipo]['posicao'];
        }

        asort($ranking);
        $novaOrdem = array();
        $i = 1;
        foreach ($ranking as $k => $posicao) {
            $novaOrdem[$k] = $lojas[$k];
            $i++;
        }

        return $novaOrdem;

    }

    /**
     * Retira algumas lojas
     *
     * @param array $lojas
     * @param array $exclude
     *
     * @return array
     */
    public function excludeLojas($lojas, $exclude)
    {
        foreach ($exclude as $loja) {
            unset($lojas[$loja]);
        }

        return $lojas;

    }

    public function salvaDinamicas()
    {
        set_time_limit(0);
        ini_set("display_errors", 1);

        $sql1 = 'CREATE TEMPORARY TABLE sqltmp.portal_ativacao
                      SELECT a.custno custno
                        FROM sqldados.inst AS a
                       WHERE a.date between 20080101 AND '.date('Ymd').'
                         AND a.status <> 2
                    GROUP BY a.custno;';
        DB::run($sql1, array(), 2);

        echo '<h1>Cron Metas din�micas...</h1>';

        $this->uses('MetasTipo');
        $metas = $this->MetasTipo->getDinamicas();

        $this->uses('Vendas');
        Cupcake::$params = array('0');
        $lojas = $this->Vendas->index(false, false, true);

        (isset($_GET['mes']) === false) ? $mes = date('m') : $mes = $_GET['mes'];
        (isset($_GET['ano']) === false) ? $ano = date('Y') : $ano = $_GET['ano'];

        $this->uses('MetasRealizadas');
        foreach ($lojas as $k => $loja) {
            foreach ($metas as $meta) {
                echo '<h3> Loja ' . $k . ', meta ' . $meta['nome'] . ': ' . @$loja[$meta['id']]['proporcao'] . '...</h3>';
                $this->MetasRealizadas->atualiza($k, $meta['id'], @$loja[$meta['id']]['proporcao'], @$loja[$meta['id']]['realizado'], @$loja[$meta['id']]['realizado'], @$loja[$meta['id']]['posicao'], $mes, $ano);
            }

            echo '<br/><br/>';
            flush();
        }

    }

    public function salvaInadimplencias()
    {
        set_time_limit(0);
        ini_set("display_errors", 1);

        (isset($_GET['mes']) === false) ? $mes = date('m') : $mes = $_GET['mes'];
        (isset($_GET['ano']) === false) ? $ano = date('Y') : $ano = $_GET['ano'];

        echo '<h1>Cron Inadimplencias...</h1>';
        $this->uses('Lojas');
        $lojas = $this->Lojas->getLista('saci_id', 'emp_sigla');
        $inadimplencias6 = $this->getRankingInadimplencia($lojas, 6);
        $inadimplencias12 = $this->getRankingInadimplencia($lojas, 12);

        $this->uses('MetasRealizadas');
        foreach ($inadimplencias6 as $loja => $inadimplencia6) {
            echo 'Inadimp�ncia 6 meses loja <b>' . $loja . '</b>: ' . $inadimplencia6['proporcional'] . '<br>';
            $this->MetasRealizadas->atualiza($loja, 9, $inadimplencia6['proporcional'], false, $inadimplencia6['absoluto']);
        }

        flush();
        echo '<br/><br/>';

        foreach ($inadimplencias12 as $loja => $inadimplencia12) {
            echo 'Inadimp�ncia 12 meses loja <b>' . $loja . '</b>: ' . $inadimplencia12['proporcional'] . '<br>';
            $this->MetasRealizadas->atualiza($loja, 10, $inadimplencia12['proporcional'], false, $inadimplencia12['absoluto'], false, $mes, $ano);
        }

    }

    public function salvaManuais()
    {
        $this->uses('MetasRanking');
        $this->uses('MetasRealizadas');
        foreach ($this->request['resultados'] as $loja => $metas) {
            foreach ($metas as $tipo => $realizado) {
                $meta = $this->MetasRanking->getMeta($tipo, $this->request['mes'], $this->request['ano'], $loja);
                $proporcao = $this->MetasRanking->calculaProporcao((float) $meta['meta'], (float) $realizado);
                $this->MetasRealizadas->atualiza($loja, $tipo, (float) str_replace(',', '.', str_replace('.', '', $realizado)), false, false, false, $this->request['mes'], $this->request['ano']);
            }
        }
        return '6;Resultados salvos com sucesso!';
    }

    /**
     * Salva dados da meta 180 dias na tabela
     *
     * @return void
     */
    public function salvaGiro()
    {
        $interval = $this->identificaParametro('interval', 1);
        set_time_limit(0);
        ini_set("display_errors", 1);

        $metasGiro = array('180' => 4, '150' => 17, '120' => 18);

        (isset($_GET['mes']) === false) ? $mes = date('m') : $mes = $_GET['mes'];
        (isset($_GET['ano']) === false) ? $ano = date('Y') : $ano = $_GET['ano'];

        echo '<h1>Cron '.$interval.' dias...</h1>';
        $this->uses('Lojas');
        $lojas = $this->Lojas->getLista('saci_id', 'emp_sigla');
        $this->uses('ProdutosNFEntrada');
        $this->uses('Estoque');
        $this->uses('MetasRealizadas');

        foreach ($lojas as $loja) {
            $id = $loja['saci_id'];
            echo '<b>Loja: ' . $id . '</b><br/>';

            $tempTable = $this->ProdutosNFEntrada->geraDadosTemporarios($id, $interval);
            echo 'Criada tabela tempor�ria: <b>' . $tempTable . '</b>...<br>';

            $parado = $this->Estoque->getParado($id, $tempTable, [], [], $interval);
            (isset($parado[0]) === true) ? $estoqueParado = $parado[0]['total'] : $estoqueParado = 0;
            echo 'Estoque parado '.$interval.' dias: <b>' . number_format($estoqueParado, 0, ',', '.') . '</b><br/>';

            $total = $this->Estoque->getTotal($id);
            $total = $total->result[0];
            $estoqueTotal = $total['total'];
            echo 'Estoque total: <b>' . number_format($estoqueTotal, 0, ',', '.') . '</b><br/>';

            ($estoqueTotal > 0) ? $proporcao = ((($estoqueTotal - $estoqueParado) * 100) / $estoqueTotal) : $proporcao = 0;
            echo 'Propor��o de parados: <b>' . number_format($proporcao, 2, ',', '') . '%</b><br>';

            $this->MetasRealizadas->atualiza($id, $metasGiro[$interval], $proporcao, false, $estoqueParado, false, $mes, $ano);
            echo 'Gravado no banco da intranet...<br/>';

            $SQL4 = '--------------------------------------------------------<br/><br/>';

            flush();
        }//end foreach

    }

    public function lotaciograma()
    {
        $this->uses('MetasCargos');
        $this->set('cargosAnita', $this->MetasCargos->getGrupo('1,5'));
        $this->set('cargosStiloA', $this->MetasCargos->getGrupo('2,6'));
        $this->set('cargosSite', $this->MetasCargos->getGrupo(3));
        $this->set('cargosCD', $this->MetasCargos->getGrupo(4));
        
        $this->uses('Lojas');

        $this->set('lojasAnita', $this->Lojas->getPorGrupo('1,5'));
        $this->set('lojasStiloA', $this->Lojas->getPorGrupo('2,6'));
        $this->set('lojasSite', $this->Lojas->getPorGrupo(3));
        $this->set('lojasCD', $this->Lojas->getPorGrupo(4));

        (isset($_GET['mes']) === false) ? $mes = date('m') : $mes = $_GET['mes'];
        (isset($_GET['ano']) === false) ? $ano = date('Y') : $ano = $_GET['ano'];
        $this->set('mes', $mes);
        $this->set('ano', $ano);

        $udataMes = mktime(null, null, null, $mes, 1, $ano);
        $this->set('mesAtual', $udataMes);
        $this->set('mesAnterior', ($udataMes - 86400));
        $this->set('proximoMes', ($udataMes + (86400 * 32)));

    }

    public function metasLotacao()
    {
        if (Cupcake::$userSession['tp_usr_id'] != '1' && Cupcake::$userSession['tp_usr_id'] != '61' && Cupcake::$userSession['tp_usr_id'] != '2' && Cupcake::$userSession['tp_usr_id'] != '73') {
            header('location:'. Cupcake::url());
            die;
        }

//        $this->allow(array('Administrador', 'Suporte', 'Pessoal'));

        $this->lotaciograma();
        $this->set('titulo', 'Metas do lotaciograma');
        $this->set('subTitulo', 'Lota��o ideal');
        $this->set('campo', 'meta');

        $mes = $this->get('mes');
        $ano = $this->get('ano');
        $this->set('metas',true);

        $this->uses('MetasLotacao');
        $lotacao = $this->MetasLotacao->getMetas($mes, $ano, 'meta');

        $this->set('lotacao', $lotacao);

        return Cupcake::render('vendas.defineLotacao');

    }

    public function defineLotacao()
    {
        if (Cupcake::$userSession['tp_usr_id'] != '1' && Cupcake::$userSession['tp_usr_id'] != '61' && Cupcake::$userSession['tp_usr_id'] != '2' && Cupcake::$userSession['tp_usr_id'] != '73') {
            header('location:'. Cupcake::url());
            die;
        }       

        $this->lotaciograma();
        $this->set('titulo', 'Defini��es do lotaciograma');
        $this->set('subTitulo', 'Lota��o do m�s');
        $this->set('campo', 'executado');

        $mes = $this->get('mes');
        $ano = $this->get('ano');
        $this->set('metas', false);

        $this->uses('MetasLotacao');
        $lotacao = $this->MetasLotacao->getMetas($mes, $ano, 'executado');
        $this->set('lotacao', $lotacao);

        return Cupcake::render('vendas.defineLotacao');

    }

    public function atualizaMetas($tipo, $mes, $ano, $loja, $valor)
    {
        $meta = $this->getMeta($tipo, $mes, $ano, $loja);
        if ($meta === false) {
            $this->newCreate(array(
                    'fields' => array(
                            'mes',
                            'ano',
                            'loja',
                            'meta',
                            'tipo_id'
                    ),
                    'values' => array(
                            $mes,
                            $ano,
                            $loja,
                            (float) str_replace(',', '.', str_replace('.', '', $valor)),
                            $tipo
                    )
            ))->run();
        } else {
            $this->newUpdate(array(
                    'fields' => array(
                            'meta = \'' . (float) str_replace(',', '.', str_replace('.', '', $valor)) . '\''
                    ),
                    'conditions' => array(
                            'mes = ' . $mes,
                            'ano = ' . $ano,
                            'loja = ' . $loja,
                            'tipo_id = ' . $tipo
                    )
            ))->run();
        }//end if

    }

    function salvaDadosStiloA()
    {
        ini_set('display_errors', true);

        $dia = @($_GET['dia']) ? $_GET['dia'] : date('d');
        $mes = @($_GET['mes']) ? $_GET['mes'] : date('m');
        $ano = @($_GET['ano']) ? $_GET['ano'] : date('Y');

        $salvaData = (mktime(0,0,0,$mes,$dia,$ano) - 86400);
        $salvaMes = date("m", $salvaData);
        $salvaAno = date("Y", $salvaData);

        $host = dirname(__DIR__) . '/server/Stiloacard/';
        $vendefixas = 'vendafixas'.$dia.$mes.$ano.'.csv';
        $handle = fopen($host.$vendefixas, 'r');

        $conteudo = fread($handle, filesize($host.$vendefixas));
        $conteudo = explode("\n", $conteudo);
        array_shift($conteudo);
        array_shift($conteudo);

        $this->uses('Lojas');
        $this->uses('MetasRealizadas');

        foreach ($conteudo as $row) {
            if ($row) {
                $dados = explode(";", $row);
                $id_stiloacard = (int) trim($dados[0]);
                $vendas = (float) trim(str_replace(",", ".", $dados[1]));
                $fixas = (float) trim(str_replace(",", ".", $dados[2]));

                $loja = $this->Lojas->getLojaPorIdStiloACard($id_stiloacard);

                $this->MetasRealizadas->atualiza_stiloa_card($loja['saci_id'], 6, $vendas, $salvaMes, $salvaAno);
                echo "Gravado CP da loja StiloA/Saci {$id_stiloacard}/{$loja['saci_id']}: R$ <b> ".number_format($vendas, 2, ',', '.')."</b><br/>";

                $this->MetasRealizadas->atualiza_stiloa_card($loja['saci_id'], 7, $fixas, $salvaMes, $salvaAno);
                echo "Gravado CJ da loja StiloA/Saci {$id_stiloacard}/{$loja['saci_id']}: R$ <b>".number_format($fixas, 2, ',', '.')."</b><br/><br/>";
            }
        }

        $vendefixas = 'ativacoes'.$dia.$mes.$ano.'.csv';
        $handle = fopen($host.$vendefixas, 'r');
        $conteudo = fread($handle, filesize($host.$vendefixas));
        $conteudo = explode("\n", $conteudo);
        array_shift($conteudo);
        array_shift($conteudo);

        foreach ($conteudo as $row) {
            if ($row) {
                $dados = explode(";", $row);
                $id_stiloacard = (int) trim($dados[0]);
                $ativacoes = (float) trim($dados[2]);

                $loja = $this->Lojas->getLojaPorIdStiloACard($id_stiloacard);
                $this->MetasRealizadas->atualiza_stiloa_card($loja['saci_id'], 5, $ativacoes, $salvaMes, $salvaAno);
                echo "Gravado fixas da loja StiloA/Saci {$id_stiloacard}/{$loja['saci_id']}: <b>{$ativacoes}</b><br/>";
            }
        }
    }

    public function salvaPlanejamentoDeVendas() {
        $this->uses('Vendas');
        $VendasDAO = new VendasDAO('Vendas');
        $ini = mktime(null, null, null, (int) Cupcake::param(2), 01, ((int) Cupcake::param(3) -1 ));
        $fim = mktime(null, null, null, (int) Cupcake::param(2), date('t', $ini), ((int) Cupcake::param(3) -1 ));
        $compara = round($VendasDAO->getVendasDaLoja(date('Ymd', $ini), date('Ymd', $fim), Cupcake::param(1)),0);

        $metaCrescimento = round((($compara * round(@$_POST['meta'],1)) / 100),0);
        $novaMeta = round(((float) $compara + $metaCrescimento), 0);

        $metaAtual = $this->getMeta(1, Cupcake::param(2), Cupcake::param(3), Cupcake::param(1));
        if ($metaAtual !== false) {
            $this->newUpdate(array(
                'fields' => array(
                        'meta = \'' . $novaMeta . '\''
                ),
                'conditions' => array(
                        'mes = ' . Cupcake::param(2),
                        'ano = ' . Cupcake::param(3),
                        'loja = ' . Cupcake::param(1),
                        'tipo_id = 1'
                )
            ))->run();
        } else {
            $this->newCreate(array(
                    'fields' => array(
                            'mes',
                            'ano',
                            'loja',
                            'meta',
                            'tipo_id'
                    ),
                    'values' => array(
                            Cupcake::param(2),
                            Cupcake::param(3),
                            Cupcake::param(1),
                            $novaMeta,
                            '1'
                    )
            ))->run();
        }//end if
    }

}
