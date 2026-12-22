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
Requirer::file('model.RetPgtoCEF');

class PessoalController extends Controller
{

    public $allow = "Pessoal";


    /**
     * form para inserir e editar metas
     */
    public function definicoesRanking()
    {
        if (Cupcake::$userSession['tp_usr_id'] != '1' && Cupcake::$userSession['tp_usr_id'] != '61' && Cupcake::$userSession['tp_usr_id'] != '2') {
            header('location:'. Cupcake::url());
            die;
        }

        $this->allow = 'Pessoal';

        $this->uses('Vendas');
        $this->uses('MetasTipo');

        Cupcake::$params[0] = '0';
        $dados = $this->Vendas->getDadosBasicosRanking();
        extract($dados);

        $metasTipo = $this->MetasTipo->getConfiguracoes();
        $this->set('metasTipo', $metasTipo);

        $this->set('lojas', $lojas);
        $this->set('titulo', 'Defini��es do Ranking');
        $this->set('salvar', 'Salvar Defini��es');

        return Cupcake::render('vendas.defineMetas');

    }


    /**
     * Salva todas as metas de um per�odo
     * @return string
     */
    public function salvaMetas()
    {
        $this->allow = 'Administrador';
        $this->uses('MetasRanking');

        foreach ($this->request['metas'] as $loja => $tipos) {
            foreach ($tipos as $tipo => $valor) {
                $this->MetasRanking->atualizaMetas($tipo, $this->request['mes'], $this->request['ano'], $loja, $valor);
            }
        }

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
        }//end if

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
            $timeUmAntes = mktime(null, null, null, date('m'), date('d'), (date('Y') - 1));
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
                ($vendas[($i + 2)]['vendas'] !== null) ? $filtroVendas = $vendas[$i]['tipo'] : $filtroVendas = 'futuro';
                ($vendas[($i + 2)]['vendas'] !== null) ? $filtroValorComparacao = $vendas[($i + 2)]['vendas'] : $filtroValorComparacao = 0;
                ($vendas[($i + 2)]['vendas'] !== null) ? $filtroDiferenca = ($vendas[($i + 2)]['vendas'] - $vendas[$i]['vendas']) : $filtroDiferenca = 0;
                ($vendas[($i + 2)]['vendas'] !== null && $vendas[$i]['vendas'] > 0) ? $filtroVariacao = round(((($vendas[($i + 2)]['vendas'] - $vendas[$i]['vendas']) * 100) / $vendas[$i]['vendas']), 2) : $filtroVariacao = 0;

                $variacoes[] = array(
                        'tipo' => $filtroVendas,
                        'base' => $vendas[$i]['semestre'],
                        'valorBase' => $vendas[$i]['vendas'],
                        'comparacao' => $vendas[($i + 2)]['semestre'],
                        'valorComparacao' => $filtroValorComparacao,
                        'diferenca' => $filtroDiferenca,
                        'variacao' => $filtroVariacao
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
        }//end if

        $this->render('vendas.metas');

    }


    /**
     * Sempre o pr�ximo semestre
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


    public function recuperaPagmaentos()
    {
        if (Cupcake::$userSession['tp_usr_id'] != '1' && Cupcake::$userSession['tp_usr_id'] != '61') {
            header('location:'. Cupcake::url());
            die;
        }
        
        return Cupcake::render('pessoal.recuperaPagamentos');

    }


    public function relatorioPagamentos()
    {
        $filename = $_FILES['retorno']['tmp_name'];
        $handle = fopen($filename, "r");

        $conteudo = fread($handle, filesize($filename));
        $linhas = explode("\n", $conteudo);

        $RetPgtoCEF = new RetPgtoCEF($linhas);
        $this->set('data', $RetPgtoCEF);

        return Cupcake::render('pessoal.relatorioPagamentos');

    }


    public function salvaPagamentosRecuperados()
    {
        header('Content-disposition: attachment; filename=pagamentos_' . date('Y-m-d') . '.xml');
        header('Content-type: text/xml');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<?mso-application progid="Excel.Sheet"?>
    <Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
        xmlns:o="urn:schemas-microsoft-com:office:office"
        xmlns:x="urn:schemas-microsoft-com:office:excel"
        xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
        xmlns:html="http://www.w3.org/TR/REC-html40">
        <Styles>
            <Style ss:ID="Default" ss:Name="Normal">
                <Alignment ss:Vertical="Bottom"/>
                <Borders/>
                    <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000"/>
                    <Interior/>
                    <NumberFormat/>
                    <Protection/>
            </Style>
            <Style ss:ID="s64">
                <Alignment ss:Horizontal="Right" ss:Vertical="Bottom"/>
                <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000" ss:Bold="1"/>
            </Style>
            <Style ss:ID="s66">
                <Alignment ss:Horizontal="Right" ss:Vertical="Bottom"/>
                    <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000" ss:Bold="1"/>
            </Style>
            <Style ss:ID="s67">
                <Alignment ss:Horizontal="Left" ss:Vertical="Bottom"/>
                    <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000" ss:Bold="1"/>
                </Style>
                <Style ss:ID="s68">
                    <Alignment ss:Horizontal="Left" ss:Vertical="Bottom"/>
                    <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000" ss:Bold="1"/>
                </Style>
                <Style ss:ID="s70">
                    <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000" ss:Bold="1"/>
                </Style>
                <Style ss:ID="s72">
                    <Alignment ss:Horizontal="Center" ss:Vertical="Bottom"/>
                    <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000" ss:Bold="1"/>
                </Style>
                <Style ss:ID="s75">
                    <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000" ss:Bold="1"/>
                </Style>
                <Style ss:ID="s78">
                    <Alignment ss:Vertical="Bottom"/>
                    <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000" ss:Bold="1"/>
                </Style>
                <Style ss:ID="s80">
                    <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000"/>
                </Style>
                <Style ss:ID="s82">
                    <Alignment ss:Horizontal="Center" ss:Vertical="Bottom" ss:WrapText="1"/>
                </Style>
                <Style ss:ID="s83">
                    <Alignment ss:Vertical="Center" ss:WrapText="1"/>
                </Style>
                <Style ss:ID="s84">
                    <Alignment ss:Horizontal="Center" ss:Vertical="Bottom" ss:WrapText="1"/>
                    <Font ss:FontName="Calibri" x:Family="Swiss" ss:Size="11" ss:Color="#000000" ss:Bold="1"/>
                </Style>
            </Styles>
            <Worksheet ss:Name="Pagamentos">
                <Table ss:ExpandedColumnCount="5" ss:ExpandedRowCount="99" x:FullColumns="1" x:FullRows="1" ss:DefaultRowHeight="15">
                    <Column ss:Index="2" ss:AutoFitWidth="0" ss:Width="154.5"/>
                    <Column ss:AutoFitWidth="0" ss:Width="189.75"/>
                    <Column ss:AutoFitWidth="0" ss:Width="77.25"/>
                    <Column ss:AutoFitWidth="0" ss:Width="71.25"/>
                    <Row>
                        <Cell ss:MergeAcross="4" ss:StyleID="s64"><Data ss:Type="String">HOME : Pagamentos : Pesquisa de Itens</Data></Cell>
                    </Row>
                    <Row>
                        <Cell ss:StyleID="s66"/>
                        <Cell ss:StyleID="s66"/>
                        <Cell ss:StyleID="s66"/>
                        <Cell ss:StyleID="s66"/>
                        <Cell ss:StyleID="s66"/>
                    </Row>
                    <Row>
                        <Cell ss:MergeAcross="4" ss:StyleID="s67"><Data ss:Type="String">Resultado da pesquisa</Data></Cell>
                    </Row>
                    <Row>
                        <Cell ss:StyleID="s68"/>
                        <Cell ss:StyleID="s68"/>
                        <Cell ss:StyleID="s68"/>
                        <Cell ss:StyleID="s68"/>
                        <Cell ss:StyleID="s68"/>
                    </Row>
                    <Row>
                        <Cell ss:StyleID="s72"><Data ss:Type="String">T�TULO</Data></Cell>
                        <Cell ss:StyleID="s72"><Data ss:Type="String">SERVI�O</Data></Cell>
                        <Cell ss:StyleID="s72"><Data ss:Type="String">FAVORECIDO</Data></Cell>
                        <Cell ss:StyleID="s72"><Data ss:Type="String">VALOR PAGTO</Data></Cell>
                        <Cell ss:StyleID="s72"><Data ss:Type="String">DATA PAGTO</Data></Cell>
                    </Row>
';

        foreach ($_POST['pagamentos'] as $k => $v) {
            $xml .= '<Row>
                        <Cell ss:StyleID="s70"><Data ss:Type="String">' . $k . '</Data></Cell>
                        <Cell><Data ss:Type="String">' . $v['servico'] . '</Data></Cell>
                        <Cell><Data ss:Type="String">' . $v['favorecido'] . '</Data></Cell>
                        <Cell><Data ss:Type="String">' . $v['valor'] . '</Data></Cell>
                        <Cell><Data ss:Type="String">' . $v['dataPagamento'] . '</Data></Cell>
                    </Row>
';
        }

        $xml .= '<Row>
                        <Cell ss:StyleID="s66"/>
                        <Cell ss:StyleID="s66"/>
                        <Cell ss:StyleID="s66"/>
                        <Cell ss:StyleID="s66"/>
                        <Cell ss:StyleID="s66"/>
                    </Row>
                    <Row>
                        <Cell ss:MergeAcross="4" ss:StyleID="s78"><Data ss:Type="String">TOTAL: ' . $_POST['total'] . '</Data></Cell>
                    </Row>
                </Table>
            </Worksheet>
        </Workbook>';

        echo utf8_encode($xml);

    }


}
