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

use GuzzleHttp\Client;

Requirer::file('Core.Controller');
Requirer::file('Core.SaciWS');
Requirer::file('Core.FbitsAPI');
Requirer::file('DAO.OrderItemDAO');
Requirer::file('DAO.BrokenStockItemDAO');
Requirer::file('DAO.SqldadosPrdDAO');
Requirer::file('model.Fbits.FbitsStockUpdater');
Requirer::file('model.OrderItem');

class EstoqueController extends Controller
{

    public function __construct()
    {
        $controller = Cupcake::defineController();
        Cupcake::defineAction($controller);

        if (Cupcake::$action === 'adicionaFilaEtiqueta') {
            $this->allowToAll = true;
        }
        Auth::allowAllPermissions("Estoquista");
        Auth::allowAllPermissions("Gerente");

        parent::__construct();
    }

    public $allow = "Gerentes";

    /**
     * Retorna O total em estoque
     *
     * @param int $loja
     * @param array $conditions
     * @param array $options
     *
     * @return array
     */
    public function getTotal($lojas, $conditions = array(), $options = array())
    {
        $conditions = array_merge(array(
            'Estoque.storeno IN( ' . $lojas . ' )',
            'groupno NOT IN (990000,900000)',
            '(qtty_atacado + qtty_varejo) > 0',

        ), $conditions);

        $total = $this->newSelect(array(
            'cache'      => true,
            'fields'     => array(
                '(SUM(qtty_atacado + qtty_varejo) / 1000) total',
                'SUM(((qtty_atacado + qtty_varejo) / 1000) * (cm_varejo/10000)) valorTotal',
                'AVG(cm_varejo/10000) custoMedio',
                'groupno centroDeLucro',
                'Fornecedores.no marcaCod',
                'Fornecedores.sname marcaNome',
                'Estoque.prdno codigoInterno',
                'Produtos.mfno_ref referencia',
                'Produtos.name prodNome',
                '0 AS totalParado',
                '0 AS valorTotalParado',
                '0 AS custoMedioParado',
                '100 AS giro180',
                '\'\' AS nome',
            ),
            'joins'      => array(
                'Fornecedores' => array(
                    'T'    => 'vend',
                    'type' => 'LEFT',
                    'PK'   => 'no',
                    'FK'   => 'Produtos.mfno',
                ),
            ),
            'conditions' => $conditions,
            'options'    => $options,
        ))->listAll();

        return $total;

    }

    public function geraPrecos()
    {
        $this->uses('Lojas');
        $lojas = $this->Lojas->getLista();
        $this->set('lojas', $lojas);

        $grupos = array(
            1 => array(
                'label' => 'Calçados Feminino',
                'ids'   => '2,5,12,17,32,62,78,80,91,99,150,159,165,172,73',
                'file'  => 'Feminino.txt',
            ),
            2 => array(
                'label' => 'Calçados Masculino',
                'ids'   => '1,4,7,11,14,16,19,93,151,164',
                'file'  => 'Masculino.txt',
            ),
            3 => array(
                'label' => 'Calçados Infantis',
                'ids'   => '3,6,8,10,13,15,18,20,25,33,63,92,100,106,153,154,166,167,170',
                'file'  => 'Infantil.txt',
            ),
            4 => array(
                'label' => 'Tênis e Chuteiras',
                'ids'   => '9,24,94,108,114',
                'file'  => 'Tenis.txt',
            ),
            5 => array(
                'label' => 'Artigos em Couro',
                'ids'   => '31,32,44,45,47,48,95,96,101,102,103,169,171,174',
                'file'  => 'Couro.txt',
            ),
            6 => array(
                'label' => 'Meias e Malhas',
                'ids'   => '28,29,30,36,40,42,55,61,71,76,81,82,107,115,116,117,118,137,161,168,169,176,177',
                'file'  => 'Meia.txt',
            ),
            7 => array(
                'label' => 'Chinelo',
                'ids'   => '11,12,13',
                'file'  => 'Chinelo.txt',
            ),
            8 => array(
                'label' => 'Artigos Esportivos',
                'ids'   => '34,35,36,41,66,67,75,84,88,119,120,121,122,123,124,125,126,128,129,130,131,132,133,134,135,136,138,139,140,141,142,143,144,145,146,147,148,149,152,155,156,157,158,160',
                'file'  => 'Esporte.txt',
            ),
            9 => array(
                'label' => 'Artigos Escolar e Para Viagem',
                'ids'   => '49,50,51,52,53,54,56,57,58,60,64,83,90,97,175',
                'file'  => 'Mochila.txt',
            ),
        );
        $this->set('grupos', $grupos);

//         $this->uses('CentrosDeLucro');
        //            $cl = $this->CentrosDeLucro->getCentrosDeLucro();
        //            print_r($cl); die('!!');

        if (isset($_POST['actionForm']) === true) {
            $sql = 'SELECT MID(prdbar.barcode,7,16) AS codigo,
                           LEFT(prd.name,30) AS nome,
                           LEFT(prd.mfno_ref,10) AS ref,
                           LEFT(prd.sp,7)   AS preco
                      FROM sqldados.stk AS stk
                 LEFT JOIN sqldados.prd AS prd ON(stk.prdno = prd.no)
                 LEFT JOIN sqldados.prdbar AS prdbar ON(stk.prdno = prdbar.prdno AND stk.grade = prdbar.grade)
                     WHERE stk.storeno = ' . $_POST['loja'] . '
                       AND prd.typeno IN (' . $grupos[$_POST['grupo']]['ids'] . ')
                       AND (stk.qtty_varejo + stk.qtty_atacado) <> 0';

            $precos = DB::restore($sql, array(), 2);
            /* $precos = array(
            Array(
            'codigo' => false,
            'nome' => 'TENIS ALL STAR CT AS CORE OX C',
            'ref' => '2309',
            'preco' => '4990',
            ),
            Array(
            'codigo' => '0295030001',
            'nome' => 'LIQUIDANITA FEMININO 02',
            'ref' => '02',
            'preco' => '999',
            ),
            Array(
            'codigo' => '0295040001',
            'nome' => 'LIQUIDANITA FEMININO 03',
            'ref' => '03',
            'preco' => '19990',
            ),
            Array(
            'codigo' => '0295120001',
            'nome' => 'LIQUIDANITA FEMININO 11',
            'ref' => '11',
            'preco' => '9990'
            ),
            Array(
            'codigo' => '1804330032',
            'nome' => 'SANDALIA CAMPESI 116L5324 S',
            'ref' => '116L5324 S',
            'preco' => '113999'
            )
            ); */

            $fileContent = '';
            foreach ($precos as $preco) {
                $linha = array(
                    str_pad($preco['codigo'], 10, " ", STR_PAD_RIGHT),
                    str_pad($preco['nome'], 30, " ", STR_PAD_RIGHT),
                    str_pad($preco['ref'], 10, " ", STR_PAD_RIGHT),
                    str_pad(str_replace(".", ",", ((int) $preco['preco'] / 100)), 5, " ", STR_PAD_LEFT),
                );
                $fileContent .= implode('!', $linha) . "\n";
            }

            $dir      = '/home/coletor/l' . $_POST['loja'] . '/';
            $filename = $grupos[$_POST['grupo']]['file'];

            if (file_exists($dir . $filename) === true) {
                unlink($dir . $filename);
            }

            $newFile = fopen($dir . $filename, 'w');

            fwrite($newFile, trim($fileContent));
            fclose($newFile);

            Flash::setAlert('<i class="fa fa-check"></i>' . $filename . ' criado com ' . number_format(count($precos), 0, ',', '.') . ' produtos.');
        }

        return $this->render('estoque.geraPrecos');
    }

    public function getParado($loja, $tempTables, $conditions = array(), $options = array(), $interval = '180')
    {
        $tempTables = explode(',', $tempTables);

        if (count($tempTables) > 1) {
            die('Relatório desativado.');
        }

        $tempTableConditionos = array();
        foreach ($tempTables as $tempTable) {
            $tempTableConditions[] = 'ProdutosNFEntrada.prdno NOT IN (SELECT ' . $tempTable . '.prdno FROM ' . $tempTable . ')';
        }

        $conditions = array_merge(array(
            'ProdutosNFEntrada.date < (DATE_SUB(curdate(), INTERVAL ' . $interval . ' DAY)) + 0',
            'NFsEntrada.account LIKE \'02.17.03\'',
            'ProdutosNFEntrada.cfop IN (2102,1102,2403,1403,2923,1923)',
            'NFsEntrada.vendno NOT IN (507,3134,1556,1418,627,1349,8756,7883,11934,3136,62,170)',
            'NFsEntrada.storeno IN( ' . $loja . ' )',
            'NFsEntrada.invse <> \'DV\'',
            '(qtty_atacado + qtty_varejo) > 0',
            'groupno NOT IN (990000,900000)',
        ), $conditions, $tempTableConditions);

        $options = array_merge($options, array('ORDER BY' => 'SUM(((qtty_atacado + qtty_varejo) / 1000) * (cm_varejo/10000))'));
        $parado  = $this->newSelect(array(
            'cache'      => true,
            'debug'      => true,
            'fields'     => array(
                '(SUM(qtty_atacado + qtty_varejo) / 1000) total',
                'SUM(((qtty_atacado + qtty_varejo) / 1000) * (cm_varejo/10000)) valorTotal',
                '(AVG(cm_varejo/10000)) custoMedio',
                'Produtos.groupno centroDeLucro',
                'Produtos.mfno marca',
                'Estoque.prdno codigoInterno',
            ),
            'joins'      => array(
                'ProdutosNFEntrada' => array(
                    'T'    => 'iprd',
                    'PK'   => 'prdno',
                    'FK'   => 'Estoque.prdno AND ProdutosNFEntrada.storeno = Estoque.storeno AND ProdutosNFEntrada.grade = Estoque.grade',
                    'type' => 'LEFT',
                ),
                'NFsEntrada'        => array(
                    'FK'   => 'ProdutosNFEntrada.invno AND ProdutosNFEntrada.storeno = NFsEntrada.storeno',
                    'type' => 'INNER',
                ),
                'Fornecedores'      => array(
                    'T'    => 'vend',
                    'type' => 'LEFT',
                    'PK'   => 'no',
                    'FK'   => 'Produtos.mfno',
                ),
            ),
            'conditions' => $conditions,
            'options'    => $options,
        ))->listAll();

        return $parado->result;

    }

    public function limpaEtiquetas($redir = true)
    {
        if (isset($_GET['loja']) && isset($_GET['fila'])) {
            $sqlDelete = "DELETE FROM fila_etiqueta WHERE loja = {$_GET['loja']} AND fila = '{$_GET['fila']}'";
            DB::delete($sqlDelete);

            if ($redir === true) {
                Flash::setAlert('Fila limpa com sucesso');
                header('location:' . Cupcake::url() . "estoque/etiquetas?loja={$_GET['loja']}&fila={$_GET['fila']}");
                die;
            }
        }

        if ($redir === true) {
            header('location:' . Cupcake::url() . "estoque/etiquetas");
            die;
        }

    }

    public function adicionaFilaEtiqueta()
    {
        $loja = (isset($_POST['loja'])) ? $_POST['loja'] : $_GET['loja'];
        $code = (isset($_POST['code'])) ? $_POST['code'] : $_GET['code'];
        $fila = (isset($_POST['fila'])) ? $_POST['fila'] : $_GET['fila'];

        // DB::run('SET SQL_SAFE_UPDATES = 0;');
        $sqlInsert = 'INSERT INTO fila_etiqueta VALUES (NULL, ' . $loja . ', ' . $code . ', "' . $fila . '")';
        DB::insert($sqlInsert);

        $filasNames = [
            'avista'         => 'Acrílico a vista',
            'promocao'       => 'Acrílico promoção',
            'parcelado'      => 'Acrílico parcelado',
            'saldoAvista'    => 'Outlet a vista',
            'saldoParcelado' => 'Outlet promoção',
            'go_100_mais'    => 'StiloA GO Acima de R$ 100,00',
            'go_100_menos'   => 'StiloA GO Abaixo de R$ 100',
        ];

        header("location:" . Cupcake::url() . "consulta-preco?loja=" . $loja . "&alert=Na fila: " . $filasNames[$fila]);
        die();

    }

    public function etiquetas()
    {
        Auth::allowAllPermissions("Estoquista");
        return Cupcake::render('estoque.etiquetas');
    }

    public function consultaPrecoPorCodigo($codigo, $loja)
    {
        $this->uses('Lojas');
        $lojaCompleta = $this->Lojas->getLoja($loja, 'saci_id');

        if($lojaCompleta['emp_grupo'] === '2') {
            $promo = '18';
        } else if ($lojaCompleta['emp_grupo'] === '6') {
            $promo = '20';
        } else {
            $promo = '19';

        }
        
        $sql   = 'SELECT LTRIM(c.barcode) AS barra,
                                   (a.qtty_varejo + a.qtty_atacado)/1000 AS qtd,
                                   LEFT(b.name,26) AS descricao,
                                   LEFT(b.mfno_ref,10) AS referencia,
                                   a.grade AS grade,
                                   (d.refprice/100) AS preco,
                                   (b.sp/100) AS preco_inicial,
                                   a.storeno AS loja,
                                   (IFNULL(e.auxmy2,d.refprice)/100) AS preco_cartao
                              FROM sqldados.stk a
                         LEFT JOIN sqldados.prd b ON(a.prdno = b.no)
                         LEFT JOIN sqldados.prdbar c ON(a.prdno = c.prdno AND a.grade = c.grade)
                         LEFT JOIN sqldados.prp d ON(a.prdno = d.prdno AND a.storeno = d.storeno)
                         LEFT JOIN sqldados.promoprd e ON(a.prdno=e.prdno and e.promono = ' . $promo . ')
                             WHERE a.storeno = ' . $loja . ' AND a.prdno = ' . substr($codigo, 0, 6) . ' AND c.barcode = ' . $codigo;

        return DB::restore($sql, array(), 2);
    }

    public function consultar()
    {
        if (isset($_GET['codigo'])) {
            $Updater            = new FbitsStockUpdater();
            $SaciWS             = new SaciWS();
            $OrderItemDAO       = new OrderItemDAO();
            $BrokenStockItemDAO = new BrokenStockItemDAO();
            $SqldadosPrdDAO     = new SqldadosPrdDAO();

            $sku          = $_GET['codigo'];
            $internalCode = substr($_GET['codigo'], 0, 6);
            $tipo         = ($sku != $internalCode) ? 'sku' : 'internal';

            $reserved    = $OrderItemDAO->getReservedByCodeBar($sku);
            $SaciProduct = $Updater->getSaciProduct($internalCode, $SqldadosPrdDAO, $SaciWS);

            if ($tipo === 'sku') {
                $_GET['cor'] = $SaciProduct->getColorFromSku($sku);
            }

            $this->set('sku', $sku);
            $this->set('tipo', $tipo);
            $this->set('produto', $SaciProduct);
            $this->set('BrokenStockItemDAO', $BrokenStockItemDAO);
            $this->set('reserved', $reserved);
        }

        return $this->render('estoque.consultar');
    }

    public function atualizaSite()
    {
        $Updater            = new FbitsStockUpdater(false);
        $FbitsAPI           = new FbitsApi();
        $SaciWS             = new SaciWS();
        $SqldadosPrdDAO     = new SqldadosPrdDAO();
        $OrderItemDAO       = new OrderItemDAO();
        $BrokenStockItemDAO = new BrokenStockItemDAO();

        $internalCode = substr($this->request['params'][0], 0, 6);
        $SaciProduct  = $Updater->getSaciProduct($internalCode, $SqldadosPrdDAO, $SaciWS);
        $Updater->logActive($internalCode);

        foreach ($SaciProduct->siteStock() as $sku => $stock) {
            if ($sku) {
                $saciStockSite = $SaciProduct->skuSiteStock($sku);
                $reserved      = $OrderItemDAO->getReservedByCodeBar($sku);

                // var_dump($sku);
                // var_dump($reserved->countCodeBar($sku));
                $saciStockSite->setReserved($reserved->countCodeBar($sku));

                $brokenItems = $BrokenStockItemDAO->sumBrokenItems($sku);
                // var_dump($sku);
                // var_dump($brokenItems);
                $saciStockSite->decreaseQuantity((string) $brokenItems);

                $Updater->addStockFromSaci($sku, $saciStockSite);
                $Updater->logProductStockUpdated($internalCode);
                $Updater->logSkuStockUpdated($sku);
                $trigger = $Updater->triggerStockAt(50, $FbitsAPI);
                if ($trigger !== false) {
                    $Updater->echoOngoingLite();
                }
            }
        }

        $Updater->triggerStockAt(false, $FbitsAPI);
        $Updater->triggerPriceAt(false, $FbitsAPI);
        $Updater->echoOngoingLite();

        Flash::setAlert('<i class="fa fa-check"></i> ' . $Updater->getLogSkuStockUpdated() . " SKUs atualizados com sucesso no site! u-hu :-)");
        return '5';
    }

    public function siteSyncFromSaciUpdates()
    {
        set_time_limit(0);
        Cupcake::$layout = 'blank';

    }

    public function siteSyncFromXml()
    {
        set_time_limit(0);
        Cupcake::$layout = 'blank';

        try {
            $echoAndFlush = (isset($_GET['echo']) === true) ? $_GET['echo'] : false;
            $Updater      = new FbitsStockUpdater($echoAndFlush);
            $Updater->log('from-xml');
            // $Updater->debug();
            $Updater->echoAndFlush('<h1>Iniciando atualização do estoque no site via Fbits XML</h1>');

            $FbitsAPI           = new FbitsApi();
            $SaciWS             = new SaciWS();
            $FbitsAPI           = new FbitsApi();
            $OrderItemDAO       = new OrderItemDAO();
            $SqldadosPrdDAO     = new SqldadosPrdDAO();
            $BrokenStockItemDAO = new BrokenStockItemDAO();
            $jump               = (isset($_GET['jump'])) ? $_GET['jump'] : false;

            $httpClient = new Client(['base_uri' => 'http://download.xml.fbits.net']);
            $response   = $httpClient->request('get', '/Anita/1703/fstore-to-saci.xml');

            $body = $response->getBody();

            $xml = '';
            while (!$body->eof()) {
                $xml .= $body->read(4096);
            }

            $xml  = str_replace("g:", "", $xml);
            $json = $SaciWS->xmlToStdClass($xml);
            unset($xml);
            unset($doby);
            unset($response);

            $internalCodes = [];
            $codeColor     = [];
            $countCodeCor  = 0;
            $Updater->echoAndFlush('<ul><li><h2>' . count($json->channel->item) . ' SKUs carregados via Google XML</h2></li></ul>');

            foreach ($json->channel->item as $item) {
                $internalCode                 = preg_replace('/[^0-9]/', '', substr($item->mpn, 0, 6));
                $internalCodes[$internalCode] = $item;

                if (isset($codeColor[$internalCode][$item->color]) === false) {
                    $codeColor[$internalCode][$item->color] = 1;
                    $countCodeCor++;
                } else {
                    $codeColor[$internalCode][$item->color]++;
                }
            }
            unset($json);

            $Updater->echoAndFlush('<ul><li><h2>' . count($internalCodes) . ' produtos carregados via Google XML</h2></li></ul>');
            $loop = 0;
            foreach ($internalCodes as $internalCode => $item) {
                $Updater->resetSaciProductCollection();

                $SaciProduct = $Updater->getSaciProduct($internalCode, $SqldadosPrdDAO, $SaciWS);
                $jump        = ($internalCode === $jump) ? false : $jump;
                if ($SaciProduct !== false && $jump === false) {
                    $Updater->logActive($internalCode);
                    foreach ($SaciProduct->siteStock() as $sku => $stock) {
                        if ($sku) {
                            $saciStockSite = $SaciProduct->skuSiteStock($sku);

                            $reserved = $OrderItemDAO->getReservedByCodeBar($sku);
                            $saciStockSite->setReserved($reserved->countCodeBar($sku));

                            $brokenItems = $BrokenStockItemDAO->sumBrokenItems($sku);
                            $saciStockSite->decreaseQuantity($brokenItems);

                            $Updater->addStockFromSaci($sku, $saciStockSite);
                            $Updater->logProductStockUpdated($internalCode);
                            $Updater->logSkuStockUpdated($sku);
                            $trigger = $Updater->triggerStockAt(50, $FbitsAPI);
                            if ($trigger !== false) {
                                $Updater->echoOngoingLite();
                                $loop++;
                            }

                            $Updater->updatePrice($sku, $item->price_from, $item->price_to, $SaciProduct->getPrice());
                            $trigger = $Updater->triggerPriceAt(50, $FbitsAPI);
                            if ($trigger !== false) {
                                $Updater->echoOngoingLite();
                                $loop++;
                            }

                            if ($loop === 100) {
                                $Updater->triggerPriceAt(false, $FbitsAPI);
                                $Updater->triggerStockAt(false, $FbitsAPI);

                                $Updater->log('from-xml');
                                $loop = 0;
                            }
                        }
                    }
                } else {
                    $Updater->logInvalidSaci();
                }
            }

            $Updater->triggerStockAt(false, $FbitsAPI);
            $Updater->triggerPriceAt(false, $FbitsAPI);
            $Updater->echoOngoingLite();
            $Updater->echoAndFlush('<h1>FIM</h1>');
        } catch (Exception $e) {
            $Updater->echoAndFlush($e->getMessage());
        }
        die();
    }

    public function siteFullSync()
    {
        set_time_limit(0);
        Cupcake::$layout = 'blank';
        try {
            $echoAndFlush = (isset($_GET['echo']) === true) ? $_GET['echo'] : false;
            $Updater      = new FbitsStockUpdater($echoAndFlush);
            $Updater->log('full-sync');
            if (isset($_GET['continue']) === false) {
                $Updater->echoAndFlush('<h1>Iniciando atualização do estoque no site</h1>');
            }
            // $Updater->debug();

            $products = 1;
            $i        = (isset($_GET['page']) === true) ? $_GET['page'] : 1;
            $l        = 0;
            while ($products > 0) {
                $FbitsAPI = new FbitsApi();

                $FbitsCollection = $Updater->listFbitsProducts($i, $FbitsAPI);
                $products        = $FbitsCollection->countProducts();

                if ($products === 0) {
                    break;
                }

                $internalCodes = [];
                foreach ($FbitsCollection->products() as $FbitsProduct) {
                    $SaciWS = new SaciWS();

                    $sku          = $FbitsProduct->getSku();
                    $internalCode = $FbitsProduct->getInternalCode();

                    $BrokenStockItemDAO = new BrokenStockItemDAO();
                    $SqldadosPrdDAO     = new SqldadosPrdDAO();
                    if ($FbitsProduct->isVisible()) {
                        $SaciProduct = $Updater->getSaciProduct($internalCode, $SqldadosPrdDAO, $SaciWS);

                        if ($SaciProduct === false) {
                            $Updater->KillProduct($internalCode, $SqldadosPrdDAO, $FbitsProduct, $FbitsAPI);
                            $Updater->logInvalidSaci();
                        } else {
                            $Updater->addSaciProduct($SaciProduct);
                            $saciStockSite = $SaciProduct->skuSiteStock($sku);

                            if ($Updater->isZombie($FbitsProduct, $SaciProduct)) {
                                $Updater->KillProduct($internalCode, $SqldadosPrdDAO, $FbitsProduct, $FbitsAPI);
                            } else {
                                $Updater->logActive($internalCode);
                                if ($FbitsProduct->getQuantity() !== $saciStockSite->getQuantity()) {
                                    $saciStockSite->setReserved($FbitsProduct->getReserved());

                                    $brokenItems = $BrokenStockItemDAO->sumBrokenItems($sku);
                                    $saciStockSite->decreaseQuantity($brokenItems);

                                    $Updater->addStockFromSaci($sku, $saciStockSite);
                                    $Updater->logProductStockUpdated($internalCode);
                                    $Updater->logSkuStockUpdated($sku);
                                    $Updater->triggerStockAt($FbitsCollection->countProducts(), $FbitsAPI);
                                } else {
                                    $Updater->logProductStockRight($internalCode);
                                    $Updater->logSkuStockRight($sku);
                                }

                                $Updater->updatePrice($sku, $FbitsProduct->getPriceFrom(), $FbitsProduct->getPriceTo(), $SaciProduct->getPrice());
                                $Updater->triggerPriceAt($FbitsCollection->countProducts(), $FbitsAPI);
                            }
                        }

                    } else {
                        $Updater->logInactive($internalCode);
                        $SqldadosPrdDAO->inactiveSite($internalCode);
                    }

                }
                $i++;

                $Updater->triggerStockAt(false, $FbitsAPI);
                $Updater->triggerPriceAt(false, $FbitsAPI);
                $Updater->echoOngoing();
                $Updater->echoAndFlush('<a target="_blank" href="../../estoque/site-full-sync?continue=1&page=' . $i . '&' . $Updater->getLogsToParams() . '">Continue</a>');

                $l++;
                if ($l === 100) {
                    $Updater->log('full-sync');
                    $l = 0;
                }

                // if ($Updater->getLogPage() == 1) {
                //     die('3 loop end');
                // }
            }

            $Updater->echoAndFlush('<h1>FIM</h1>');
        } catch (Exception $e) {
            $Updater->echoAndFlush($e->getMessage());
        }

        die();
    }

    public function syncItensPedidos()
    {
        $echoAndFlush = (isset($_GET['echo']) === true) ? $_GET['echo'] : true;
        $Updater      = new FbitsStockUpdater($echoAndFlush);
        $Updater->log('sync-itens-pedidos');
        $Updater->echoAndFlush('<h1>Iniciando atualização do itens vendidos e encaminhamento para separação</h1>');

        $OrderItemDAO   = new OrderItemDAO();
        $FbitsApi       = new FbitsApi();
        $SaciWS         = new SaciWS();
        $SqldadosPrdDAO = new SqldadosPrdDAO();

        try {
            $lastOrder = $OrderItemDAO->getLastOrder();
            // $orderCollection = $FbitsApi->getOrdersBetweenDates(date('Y-m-d H:i:s', $lastOrder['itc_data']), date('Y-m-d H:i:s'), null);
            $orderCollection = $FbitsApi->getOrdersBetweenDates('2019-03-09 00:00:00', date('Y-m-d H:i:s'), null);

            foreach ($orderCollection->orders() as $order) {
                // if ($lastOrder['com_id'] != $order->getId()) {
                if ($order->situacaoPedidoId == 1) {
                    foreach ($order->itens as $item) {
                        if ($OrderItemDAO->jaIntegrado($order->getId(), $item->sku) === false) {
                            $SaciProduct = $SaciWS->getProduct(substr($item->sku, 0, 6), $SqldadosPrdDAO);
                            for ($i = 0; $i < $item->quantidade; $i++) {
                                $FbitsProduct = $FbitsApi->getProduct($item->sku);

                                $OrderItem = new OrderItemModel();
                                $photos    = $FbitsApi->getProductImages($item->sku);

                                $availiable = $SaciProduct->getAvailiableStores($item->sku);
                                $OrderItem->defineStore($availiable);
                                $OrderItem->hydrateFromFbits($order, $FbitsProduct, $photos);

                                $OrderItemDAO->create($OrderItem);
                                $Updater->echoAndFlush('<h3>Importado item: <span style="color:blue">' . $item->sku . '</span> do pedido: <span style="color:blue">' . $order->getId() . '</span></h3>');
                            }
                        }
                    }
                }
                // }
            }

            $Updater->echoAndFlush('<h1>FIM</h1>');
        } catch (Exception $e) {
            $Updater->echoAndFlush($e->getMessage());
        }
        die();
    }

    public function geraEtiquetas()
    {
        $sql  = "SELECT * from fila_etiqueta WHERE loja = {$_POST['loja']} AND fila = '{$_POST['fila']}' ORDER BY id ASC";
        $fila = DB::restore($sql);

        $modelo           = $this->getModeloEtiqueta($_POST['fila']);
        $etiquetas        = [];
        $numeroDeParcelas = 5;
        while (count($fila)) {
            $etiqueta = array_shift($fila);
            $result   = $this->consultaPrecoPorCodigo($etiqueta['code'], $etiqueta['loja']);
            if(count($fila)) {
                if($_POST["fila"] == "go_100_menos" || $_POST["fila"] == "go_100_mais") {
                    $etiqueta2 = array_shift($fila);
                    $result2 = $this->consultaPrecoPorCodigo($etiqueta2['code'], $etiqueta2['loja']);
                } elseif ($_POST['fila'] === 'saldoAvista' || $_POST['fila'] === 'saldoParcelado') {
                    $etiqueta2 = $etiqueta;
                    $result2   = $result;
                } 
            }
            
            // if(!count($fila)) {
            //     unset($etiqueta2);
            //     unset($result2);
            // }

            $modeloAtual = $modelo;
            // Preço
            $preco1 = number_format($result[0]['preco'], 2, ',', '.');
            $preco2 = number_format($result2[0]['preco'], 2, ',', '.');
            $modeloAtual = str_replace('[PPV]', number_format($result[0]['preco'], 2, ',', '.'), $modeloAtual);
            $modeloAtual = str_replace('[PPV1     ]', str_pad(number_format($result[0]['preco'], 2, ',', '.'), 7, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PPV2     ]', ((isset($etiqueta2)) ? str_pad(number_format($result2[0]['preco'], 2, ',', '.'), 7, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);
            $modeloAtual = str_replace('[PPV1    ]', str_pad(number_format($result[0]['preco'], 2, ',', '.'), 8, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PPV2    ]', ((isset($etiqueta2)) ? str_pad(number_format($result2[0]['preco'], 2, ',', '.'), 8, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);
            $modeloAtual = str_replace('[PPV1   ]', str_pad(number_format($result[0]['preco'], 2, ',', '.'), 8, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PPV2   ]', ((isset($etiqueta2)) ? str_pad(number_format($result2[0]['preco'], 2, ',', '.'), 8, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);

            $preco1Truncado = explode(",", $preco1);
            $preco2Truncado = explode(",", $preco2);
            $modeloAtual = str_replace('[PPV1]', str_pad($preco1Truncado[0], 2, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PPV2]', ((isset($etiqueta2)) ? str_pad($preco2Truncado[0], 2, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);
            $modeloAtual = str_replace('[PPV1C]', str_pad($preco1Truncado[1], 2, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PPV2C]', ((isset($etiqueta2)) ? str_pad($preco2Truncado[1], 2, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);

            // Descrição do produto
            $modeloAtual = str_replace('[PNA]', $result[0]['descricao'], $modeloAtual);
            $modeloAtual = str_replace('[PNA1                         ]', str_pad($result[0]['descricao'], 29, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PNA1                        ]', str_pad($result[0]['descricao'], 29, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PNA2                        ]', (isset($etiqueta2) ? str_pad($result2[0]['descricao'], 29, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);
            $modeloAtual = str_replace('[PNA1                 ]', str_pad($result[0]['descricao'], 21, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PNA2                 ]', (isset($etiqueta2) ? str_pad($result2[0]['descricao'], 21, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);
            $modeloAtual = str_replace('[PNA1                ]', str_pad($result[0]['descricao'], 20, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PNA2                ]', (isset($etiqueta2) ? str_pad($result2[0]['descricao'], 20, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);

            // Código de rerefrência
            $modeloAtual = str_replace('[PRF1            ]', str_pad($result[0]['referencia'], 16, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PRF1       ]', str_pad($result[0]['referencia'], 16, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PRF2       ]', ((isset($etiqueta2)) ? str_pad($result2[0]['referencia'], 16, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);
            $modeloAtual = str_replace('[PRF1          ]', str_pad($result[0]['referencia'], 14, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PRF2          ]', ((isset($etiqueta2)) ? str_pad($result2[0]['referencia'], 14, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);

            // Código de barras - 6 dígitos
            $modeloAtual = str_replace('[PNO]', substr($etiqueta['code'], 0, 6), $modeloAtual);
            $modeloAtual = str_replace('[PNO1            ]', str_pad(substr($etiqueta['code'], 0, 6), 16, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PNO1      ]', str_pad(substr($etiqueta['code'], 0, 6), 10, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PNO1   ]', str_pad(substr($etiqueta['code'], 0, 6), 7, ' ', STR_PAD_RIGHT), $modeloAtual);

            // Data em branco :-/
            $modeloAtual = str_replace('[DTR]', str_pad('   /   ', 13, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[DTR1         ]', str_pad('   /   ', 13, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[DTR1  ]', str_pad('   /   ', 13, ' ', STR_PAD_RIGHT), $modeloAtual);

            // Número de parcelas e valor das parcelas
            $modeloAtual = str_replace('[NPC]', $numeroDeParcelas, $modeloAtual);
            $modeloAtual = str_replace('[VPC]', number_format(floor(($result[0]['preco'] / $numeroDeParcelas) * pow(10, 2)) / pow(10, 2), 2, ',', '.'), $modeloAtual);

            $valorParcela1 = explode(".", (((float) $result[0]['preco']) / $numeroDeParcelas));
            $valorParcela2 = explode(".", (((float) $result2[0]['preco']) / $numeroDeParcelas));
            $modeloAtual = str_replace('[VPC1]', $valorParcela1[0].",".substr($valorParcela1[1], 0, 2), $modeloAtual);
            $modeloAtual = str_replace('[VPC2]', $valorParcela2[0].",".substr($valorParcela2[1], 0, 2), $modeloAtual);
            $modeloAtual = str_replace('[VPC1A]', $valorParcela1[0], $modeloAtual);
            $modeloAtual = str_replace('[VPC2A]', $valorParcela2[0], $modeloAtual);
            $modeloAtual = str_replace('[VPC1C]', substr($valorParcela1[1], 0, 2), $modeloAtual);
            $modeloAtual = str_replace('[VPC2C]', substr($valorParcela2[1], 0, 2), $modeloAtual);

//             var_dump($result[0]['descricao']);
//             var_dump($result[0]['preco_inicial']);
//             var_dump($result[0]['preco']);
//             var_dump($valorParcela1[0].",".substr($valorParcela1[1], 0, 2));
            
//             var_dump($result2[0]['descricao']);
//             var_dump($result2[0]['preco_inicial']);
//             var_dump($result2[0]['preco']);
//             var_dump($valorParcela2[0].",".substr($valorParcela2[1], 0, 2));
// die;
            // Data
            $modeloAtual = str_replace('[DATA]', date('d/m/Y', time()), $modeloAtual);
            $modeloAtual = str_replace('[DATA            ]', str_pad(date('d/m/Y'), 16, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[DATA     ]', str_pad(date('d/m/Y'), 16, ' ', STR_PAD_RIGHT), $modeloAtual);

            // Preço inicial
            $preco1 = number_format($result[0]['preco_inicial'], 2, ',', '.');
            $preco2 = number_format($result2[0]['preco_inicial'], 2, ',', '.');
            $modeloAtual = str_replace('[       PAP1]', str_pad($preco1, 9, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[       PAP2]', ((isset($etiqueta2)) ? str_pad($preco2, 9, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);
            $modeloAtual = str_replace('[PAP1     ]', str_pad($preco1, 9, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PAP2     ]', ((isset($etiqueta2)) ? str_pad($preco2, 9, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);
            
            $preco1Truncado = explode(",", $preco1);
            $preco2Truncado = explode(",", $preco2);
            $modeloAtual = str_replace('[PAP1]', str_pad($preco1Truncado[0], 2, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PAP2]', ((isset($etiqueta2)) ? str_pad($preco2Truncado[0], 2, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);
            $modeloAtual = str_replace('[PAP1C]', str_pad($preco1Truncado[1], 2, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PAP2C]', ((isset($etiqueta2)) ? str_pad($preco2Truncado[1], 2, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);

            // Preço pelo cartão
            $modeloAtual = str_replace('[PPF1   ]', str_pad(number_format($result[0]['preco_cartao'], 2, ',', '.'), 7, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PPF2   ]', ((isset($etiqueta2)) ? str_pad(number_format($result2[0]['preco_cartao'], 2, ',', '.'), 7, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);

            // Grade (númeração)
            $modeloAtual = str_replace('[G2C1 ]', str_pad(substr($result[0]['grade'], 6, 2), 5, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[G2C2 ]', ((isset($etiqueta2)) ? str_pad(substr($result2[0]['grade'], 6, 2), 5, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);

            // Grade (numeração) * CONFIRMAR
            $modeloAtual = str_replace('[GRD1    ]', str_pad(substr($result[0]['grade'], 6, 2), 5, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[GRD2    ]', ((isset($etiqueta2)) ? str_pad(substr($result2[0]['grade'], 6, 2), 5, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);

            // Grade (cor)
            $modeloAtual = str_replace('[G1C1          ]', str_pad(substr($result[0]['grade'], 0, 6), 14, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[G1C2          ]', ((isset($etiqueta2)) ? str_pad(substr($result2[0]['grade'], 0, 6), 14, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);
            $modeloAtual = str_replace('[G1C1  ]', str_pad(substr($result[0]['grade'], 0, 6), 6, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[G1C2  ]', ((isset($etiqueta2)) ? str_pad(substr($result2[0]['grade'], 0, 6), 6, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);

            // Código de barras
            $modeloAtual = str_replace('[PBB1      ]', str_pad($etiqueta['code'], 10, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PBB2      ]', ((isset($etiqueta2)) ? str_pad($etiqueta2['code'], 10, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);
            $modeloAtual = str_replace('[PBB1  ]', str_pad($etiqueta['code'], 6, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PBB2  ]', ((isset($etiqueta2)) ? str_pad($etiqueta2['code'], 6, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);
            $modeloAtual = str_replace('[PBBINI1]', str_pad(substr($etiqueta['code'], 0, 3), 3, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PBBINI2]', ((isset($etiqueta2)) ? str_pad(SUBSTR($etiqueta2['code'], 0, 3), 3, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);
            $modeloAtual = str_replace('[PBBFIM1]', str_pad(substr($etiqueta['code'], 3, 3), 3, ' ', STR_PAD_RIGHT), $modeloAtual);
            $modeloAtual = str_replace('[PBBFIM2]', ((isset($etiqueta2)) ? str_pad(SUBSTR($etiqueta2['code'], 3, 3), 3, ' ', STR_PAD_RIGHT) : ''), $modeloAtual);

            $etiquetas[] = $modeloAtual;
        }
        $exit = implode("\n\r\n\r", $etiquetas);
        echo $exit;

        $_GET['loja'] = $_POST['loja'];
        $_GET['fila'] = $_POST['fila'];
        // die();
        $this->limpaEtiquetas(false);

        header('Content-disposition: attachment; filename=etiquetas_' . $_POST['loja'] . '_' . date('Y-m-d-h-i-s') . '.txt');
        header('Content-type: text/txt');
        die;
    }
    public function getModeloEtiqueta($modelo)
    {
        $modelos = [
'go_100_menos' => '^XA~TA000~JSN^LT0^MNW^MTT^PON^PMN^LH0,0^JMA^PR6,6~SD17^JUS^LRN^CI0^XZ
^XA
^MMT
^PW799
^LL0320
^LS0
^FT8,84^A0N,36,33^FH\^FDR$^FS

^FT128,138^A0N,164,103^FB100,1,0,R^FH\^FD[PPV1]^FS
^FT216,137^A0N,130,76^FH\^FD,^FS
^FT256,138^A0N,164,103^FB100,1,0,R^FH\^FD[PPV1C]^FS

^FT320,165^A0N,23,24^FH\^FDcada^FS
^FT167,205^A0N,27,19^FH\^FDNO STILO A CARD^FS
^FT56,205^A0N,27,12^FH\^FD[NPC]^FS
^FT64,205^A0N,27,14^FH\^FDX DE R$^FS
^FT120,205^A0N,27,16^FH\^FD[VPC1]^FS
^FO8,216^GB357,0,6^FS
^FT16,245^A0N,18,9^FH\^FD[PNA1                ]^FS
^BY1,3,46^FT13,295^BCN,,Y,N
^FD>;[PBB1  ]>77774^FS
^FT180,294^A0N,18,16^FH\^FD[PBBINI1]^FS
^FT257,296^A0N,43,33^FH\^FD[G1C1  ]^FS
^FT213,295^A0N,42,26^FH\^FD[PBBFIM1]^FS
^FT408,84^A0N,36,33^FH\^FDR$^FS

^FT528,138^A0N,164,103^FB100,1,0,R^FH\^FD[PPV2]^FS
^FT616,137^A0N,130,76^FH\^FD,^FS
^FT656,138^A0N,164,103^FB100,1,0,R^FH\^FD[PPV2C]^FS

^FT720,165^A0N,23,24^FH\^FDcada^FS
^FT567,205^A0N,27,19^FH\^FDNO STILO A CARD^FS
^FT456,205^A0N,27,12^FH\^FD[NPC]^FS
^FT464,205^A0N,27,14^FH\^FDX DE R$^FS
^FT520,205^A0N,27,16^FH\^FD[VPC2]^FS
^FO408,216^GB357,0,6^FS
^FT416,245^A0N,18,9^FH\^FD[PNA2                ]^FS
^BY1,3,46^FT413,295^BCN,,Y,N
^FD>;[PBB2  ]>77774^FS
^FT580,294^A0N,18,16^FH\^FD[PBBINI2]^FS
^FT657,296^A0N,43,33^FH\^FD[G1C2  ]^FS
^FT613,295^A0N,42,26^FH\^FD[PBBFIM2]^FS

^PQ1,0,1,Y^XZ',

'go_100_mais' => '^XA~TA000~JSN^LT0^MNW^MTT^PON^PMN^LH0,0^JMA^PR6,6~SD17^JUS^LRN^CI0^XZ
^XA
^MMT
^PW799
^LL0320
^LS0
^FT8,84^A0N,36,33^FH\^FDR$^FS

^FT80,168^A0N,164,103^FB150,1,0,R^FH\^FD[PPV1]^FS
^FT208,164^A0N,83,163^FH\^FD,^FS
^FT256,168^A0N,164,103^FB100,1,0,R^FH\^FD[PPV1C]^FS

^FT320,183^A0N,23,24^FH\^FDcada^FS
^FT167,205^A0N,27,19^FH\^FDNO STILO A CARD^FS
^FT56,205^A0N,27,12^FH\^FD[NPC]^FS
^FT64,205^A0N,27,14^FH\^FDX DE R$^FS
^FT120,205^A0N,27,16^FH\^FD[VPC1]^FS
^FO8,216^GB357,0,6^FS
^FT16,245^A0N,18,9^FH\^FD[PNA1                ]^FS
^BY1,3,46^FT13,295^BCN,,Y,N
^FD>;[PBB1  ]>77774^FS
^FT180,294^A0N,18,16^FH\^FD[PBBINI1]^FS
^FT257,296^A0N,43,33^FH\^FD[G1C1  ]^FS
^FT213,295^A0N,42,26^FH\^FD[PBBFIM1]^FS
^FT408,84^A0N,36,33^FH\^FDR$^FS

^FT480,168^A0N,164,103^FB150,1,0,R^FH\^FD[PPV2]^FS
^FT608,164^A0N,83,163^FH\^FD,^FS
^FT656,168^A0N,164,103^FB100,1,0,R^FH\^FD[PPV2C]^FS

^FT720,165^A0N,23,24^FH\^FDcada^FS
^FT567,205^A0N,27,19^FH\^FDNO STILO A CARD^FS
^FT456,205^A0N,27,12^FH\^FD[NPC]^FS
^FT464,205^A0N,27,14^FH\^FDX DE R$^FS
^FT520,205^A0N,27,16^FH\^FD[VPC2]^FS
^FO408,216^GB357,0,6^FS
^FT416,245^A0N,18,9^FH\^FD[PNA2                ]^FS
^BY1,3,46^FT413,295^BCN,,Y,N
^FD>;[PBB2  ]>77774^FS
^FT580,294^A0N,18,16^FH\^FD[PBBINI2]^FS
^FT657,296^A0N,43,33^FH\^FD[G1C2  ]^FS
^FT613,295^A0N,42,26^FH\^FD[PBBFIM2]^FS

^PQ1,0,1,Y^XZ',



// 'go_100_mais' => '^XA~TA000~JSN^LT0^MNW^MTT^PON^PMN^LH0,0^JMA^PR6,6~SD17^JUS^LRN^CI0^XZ
// ^XA
// ^MMT
// ^PW799
// ^LL0320
// ^LS0
// ^FT26,112^A0N,27,21^FH\^FDR$^FS
// ^FT64,168^A0N,164,249^FB240,1,0,R^FH\^FD[VPC1A]^FS
// ^FT296,92^A0N,48,55^FH\^FD,[VPC1C]^FS
// ^FT320,113^A0N,23,24^FH\^FDcada^FS
// ^FO18,216^GB347,0,6^FS
// ^FT26,245^A0N,18,9^FH\^FD[PNA1                ]^FS
// ^BY1,3,46^FT23,295^BCN,,Y,N
// ^FD>;[PBB1  ]>77774^FS
// ^FT185,294^A0N,18,16^FH\^FD[PBBINI1]^FS
// ^FT259,296^A0N,43,33^FH\^FD[G1C1  ]^FS
// ^FT217,295^A0N,42,26^FH\^FD[PBBFIM1]^FS
// ^FT16,79^A0N,38,42^FH\^FD5X^FS
// ^FT88,203^A0N,27,26^FH\^FDAVISTA R$^FS
// ^FT216,201^A0N,25,24^FH\^FD[PPV1     ]^FS
// ^FT426,112^A0N,27,21^FH\^FDR$^FS
// ^FT464,168^A0N,164,249^FB240,1,0,R^FH\^FD[VPC2A]^FS
// ^FT696,92^A0N,48,55^FH\^FD,[VPC2C]^FS
// ^FT720,113^A0N,23,24^FH\^FDcada^FS
// ^FO418,216^GB347,0,6^FS
// ^FT426,245^A0N,18,9^FH\^FD[PNA2                ]^FS
// ^BY1,3,46^FT423,295^BCN,,Y,N
// ^FD>;[PBB2  ]>77774^FS
// ^FT585,294^A0N,18,16^FH\^FD[PBBINI2]^FS
// ^FT659,296^A0N,43,33^FH\^FD[G1C2  ]^FS
// ^FT617,295^A0N,42,26^FH\^FD[PBBFIM2]^FS
// ^FT416,79^A0N,38,42^FH\^FD5X^FS
// ^FT488,203^A0N,27,26^FH\^FDAVISTA R$^FS
// ^FT616,201^A0N,25,24^FH\^FD[PPV2     ]^FS
// ^PQ1,0,1,Y^XZ',



'avista'         => '^XA
^LL1500
^LH002
^PRE
^MTT
^PMI
^SD20

^FO100,010^AQN,300,150^FD[PPV1     ]^FS

^FO350,280^AR^FD COMPRE COM SEU STILOA CARD^FS

^FO210,340^AQ^FD[PNA1                         ]^FS
^FO260,365^AQ^FD CONFIRA A DESCRICAO^FS
^FO330,410^BY2,,027^B2N,060,N,N^FD[PNO1      ]^FS

^FO050,460^AQ^FD I/E [DATA            ]^FS
^FO600,460^AR^FD[DTR1  ]  M/A^FS

^FO305,480^AUN,19,8^FD[PNO1   ]^FS

^XZ',



'parcelado'      => '^XA
^LL1500
^LH002
^PRE
^MTT
^PMI
^SD20

^FO060,040^AR^CFD A VISTA^FS
^FO300,010^AQN,200,100^FD[PPV]^FS

^FO010,260^AUN,30,15^FD[NPC] X ^FS
^FO110,160^AQN,200,100^FD[VPC]^FS
^FO410,280^AR^FD S/JUROS NO STILOA CARD^FS

^FO210,340^AQ^FD[PNA]^FS
^FO260,365^AQ^FD CONFIRA A DESCRICAO^FS
^FO330,410^BY2,,027^B2N,060,N,N^FD[PNO]^FS

^FO050,460^AQ^FD I/E [DATA]^FS
^FO600,460^AR^FD[DTR]  M/A^FS

^FO305,480^AUN,19,8^FD[PNO]^FS

^XZ',




'promocao'       => '^XA
^LL1500
^LH002
^PRE
^MTT
^PMI
^SD20


^FO020,050^AUN,30,15^FD De:^FS
^FO070,005^AQN,120,60^FD [       PAP1]^FS

^FO350,050^AUN,30,15^FD Por:^FS
^FO450,005^AQN,120,60^FD [PPV1     ]^FS

^FO020,140^GB740,180,4^FS

^FO030,155^AQ^FD No seu Cartao  ^FS
^FO040,180^AUN,30,15^FDSTILO A CARD: ^FS

^FO400,140^AQN,120,60^FD[PPF1   ]^FS

^FO210,340^AQ^FD[PNA1                         ]^FS
^FO260,365^AQ^FD CONFIRA A DESCRICAO^FS
^FO330,410^BY2,,027^B2N,060,N,N^FD[PNO1      ]^FS

^FO050,460^AQ^FD I/E [DATA            ]^FS
^FO600,460^AR^FD[DTR1  ]  M/A^FS

^FO305,480^AUN,19,8^FD[PNO1   ]^FS

^XZ',



    'saldoAvista'    => '^^XA
    ^MMT
    ^PW800
    ^LL0360
    
    ^FT34,57^A0N,32,28^FH^FDDe:^FS
    ^FT34,145^A0N,32,28^FH^FDPor:^FS
    ^FT104,86^A0N,70,69^FH^FD[PAP1   ]^FS
    ^FT124,174^A0N,70,69^FH^FD[PPV1  ]^FS
    ^BY2,3,31^FT42,319^BCN,,Y,N
    ^FD>;[PBB1      ]>77774^FS
    ^FT35,220^A0N,21,21^FH^FD[PNA1                 ]^FS
    ^FT34,277^A0N,21,24^FH^FDRef: ^FS
    ^FT82,276^A0N,20,21^FH^FD[PRF1    ]^FS
    ^FT34,252^A0N,20,21^FH^FD[G1C1]^FS
    ^FO234,232^GB56,48,3^FS
    ^FT244,273^A0N,40,40^FH^FD[G2C1]^FS
    
    ^FT384,57^A0N,32,28^FH^FDDe:^FS
    ^FT384,145^A0N,32,28^FH^FDPor:^FS
    ^FT455,86^A0N,70,69^FH^FD[PAP2   ]^FS
    ^FT474,174^A0N,70,69^FH^FD[PPV2  ]^FS
    ^BY2,3,31^FT382,319^BCN,,Y,N
    ^FD>;[PBB2      ]>77774^FS
    ^FT385,220^A0N,21,21^FH^FD[PNA2                 ]^FS
    ^FT384,277^A0N,21,24^FH^FDRef: ^FS
    ^FT432,276^A0N,20,21^FH^FD[PRF2    ]^FS
    ^FT384,252^A0N,20,21^FH^FD[G1C2]^FS
    ^FO584,232^GB56,48,3^FS
    ^FT594,273^A0N,40,40^FH^FD[G2C2]^FS
    ^PQ1,0,1,Y
    
    ^XZ ',
'saldoParcelado' => '^XA
^LL1500
^LH002
^PRE
^MTT
^PMI
^SD20


^FO010,010^AQ^FD De:^FS
^FO350,010^AQ^FD De:^FS
^FO040,010^AR^FD[PAP1     ]^FS
^FO380,010^AR^FD[PAP2     ]^FS

^FO150,010^AQ^FD Por:^FS
^FO490,010^AQ^FD Por:^FS

^FO190,005^AQN,80,38^FD[PPV1   ]^FS
^FO525,005^AQN,80,38^FD[PPV2   ]^FS

^FO030,075^GB300,95,4^FS
^FO370,075^GB300,95,4^FS

^FO040,080^AQ^FD No seu  ^FS
^FO380,080^AQ^FD No seu  ^FS
^FO050,100^AQN,35,10^FDSTILO A CARD: ^FS
^FO390,100^AQN,35,10^FDSTILO A CARD: ^FS

^FO190,090^AQN,80,38^FD[PPF1   ]^FS
^FO525,090^AQN,80,38^FD[PPF2   ]^FS

^FO050,185^BY2,,018^B2N,050,Y,N^FD[PBB1      ]^FS
^FO390,185^BY2,,018^B2N,050,Y,N^FD[PBB2      ]^FS

^FO020,260^AQ^FD[PNA1                        ]^FS
^FO360,260^AQ^FD[PNA2                        ]^FS

^FO020,285^AQ^FDRef:[PRF1       ]^FS
^FO360,285^AQ^FDRef:[PRF2       ]^FS
^FO180,285^AQ^FD[GRD1    ]^FS 
^FO530,285^AQ^FD[GRD2    ]^FS

^FO020,310^AQ^FDI/E [DATA     ]^FS
^FO360,310^AQ^FDI/E [DATA     ]^FS


^FO060,340^AQ^FD CONFIRA A DESCRICAO^FS
^FO390,340^AQ^FD CONFIRA A DESCRICAO^FS

^XZ',

'goAvista' => '^XA~TA000~JSN^LT0^MNW^MTT^PON^PMN^LH0,0^JMA^PR6,6~SD17^JUS^LRN^CI0^XZ
^XA
^MMT
^PW799
^LL0320
^LS0
^FT26,112^A0N,27,21^FH\^FDR$^FS
^FT64,168^A0N,164,249^FB240,1,0,R^FH\^FD99^FS
^FT296,92^A0N,48,55^FH\^FD,99^FS
^FT320,113^A0N,23,24^FH\^FDcada^FS
^FO18,216^GB347,0,6^FS
^FT26,245^A0N,18,9^FH\^FDTAMANCO MOLEQUINHO^FS
^BY1,3,46^FT23,295^BCN,,Y,N
^FD>;262626>77774^FS
^FT185,294^A0N,18,16^FH\^FD235^FS
^FT259,296^A0N,43,33^FH\^FDPRETO.^FS
^FT217,295^A0N,42,26^FH\^FD090^FS
^FT16,79^A0N,29,33^FH\^FD5X^FS
^FT88,203^A0N,27,26^FH\^FDAVISTA R$^FS
^FT216,201^A0N,25,24^FH\^FD499,99^FS
^FT426,112^A0N,27,21^FH\^FDR$^FS
^FT464,168^A0N,164,249^FB240,1,0,R^FH\^FD99^FS
^FT696,92^A0N,48,55^FH\^FD,99^FS
^FT720,113^A0N,23,24^FH\^FDcada^FS
^FO418,216^GB347,0,6^FS
^FT426,245^A0N,18,9^FH\^FDTAMANCO MOLEQUINHO^FS
^BY1,3,46^FT423,295^BCN,,Y,N
^FD>;262626>77774^FS
^FT585,294^A0N,18,16^FH\^FD235^FS
^FT659,296^A0N,43,33^FH\^FDPRETO.^FS
^FT617,295^A0N,42,26^FH\^FD090^FS
^FT416,79^A0N,29,33^FH\^FD5X^FS
^FT488,203^A0N,27,26^FH\^FDAVISTA R$^FS
^FT616,201^A0N,25,24^FH\^FD499,99^FS
^PQ1,0,1,Y^XZ',
'goParcelado' => '',

        ];

        return $modelos[$modelo];
    }

}
