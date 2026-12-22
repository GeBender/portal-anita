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
Requirer::file('DAO.MarcasDAO');
Requirer::file('DAO.CompraDatasDAO');
Requirer::file('DAO.ParcelasAPagarDAO');

class ComprasController extends Controller
{

    public $allow = "Compras";


    /**
     * Inicia, informando regra de aceso
     */
    public function __construct()
    {
        parent::__construct();
        if (Cupcake::$action === 'carteiraDeComprasAbertasCsv') {
            $this->allowToAll = true;
        }

        $this->restrito();
        Auth::allowAllPermissions("Compras");
    }


    public function index()
    {
        return Cupcake::render('compras.index');
    }

    public function carteiraDeCompras() {
        if ($_GET['start_date'] && $_GET['end_date']) {
            $sql = 'SELECT p.ped_id AS order_number,
                            FROM_UNIXTIME(p.ped_data_entrega+720, "%d/%m/%Y") AS delivery_date,
                            CAST(TRIM(TRAILING "0" FROM SUBSTRING(g.grupo_descricao, 1, 1)) AS SIGNED) AS department,
                            CAST(TRIM(TRAILING "0" FROM SUBSTRING(g.grupo_descricao, 1, 3)) AS SIGNED) AS `group`,
                            g.grupo_descricao AS subgroup,
                            e.saci_id AS store,
                            g.grupo_modelo AS model,
                            p.marca_id AS brand,
                            u.cont_nome AS seller,
                            (SELECT SUM(gi.item_qtd) FROM `compra_grupo_itens` gi WHERE gi.`grupo_id` = g.grupo_id AND `item_qtd` > 0) AS items,
                            ROUND(((SELECT SUM(gi.item_qtd) FROM `compra_grupo_itens` gi WHERE gi.`grupo_id` = g.grupo_id AND `item_qtd` > 0) * g.grupo_valor), 2) AS buy_price,
                            ROUND(((SELECT SUM(gi.item_qtd) FROM `compra_grupo_itens` gi WHERE gi.`grupo_id` = g.grupo_id AND `item_qtd` > 0) * g.grupo_valor_venda), 2) AS sale_price,
                            p.ped_status AS status
                    FROM `compra_grupo_empresas` ge
                    JOIN `compra_pedido_grupos` g ON g.grupo_id = ge.grupo_id
                    JOIN `crm_empresa` e ON e.emp_id = ge.emp_id
                    JOIN `compra_pedidos` p ON g.ped_id = p.ped_id
                    JOIN `adm_usuario` u ON p.usr_id = u.usr_id
                    WHERE ped_data_entrega+720 BETWEEN UNIX_TIMESTAMP("'.$_GET["start_date"].' 00:00:00") AND UNIX_TIMESTAMP("'.$_GET["end_date"].  ' 23:59:59")
                ORDER BY p.ped_data_entrega ASC,
                            p.ped_id,
                            e.emp_id';
            $compras = DB::restore($sql);
            
            $CentrosDeLucroController = $this->uses('CentrosDeLucro');
            Cupcake::set("departments", $this->CentrosDeLucro->getListaSimplesAll());

            $FornecedoresController = $this->uses('Fornecedores');
            Cupcake::set("fornecedores", $this->Fornecedores->getListaSimplesSaci());

            $this->set('compras', $compras);
        }

        if($_GET["exportar"]) {
            header('Content-disposition: attachment; filename=carteira-compras-' . $_GET["start_date"] . '-'.$_GET["end_date"].'.csv');
            header('Content-type: text/csv');

            Cupcake::$layout = 'blank';
            return Cupcake::render('compras.carteiraDeComprasCSV');
            die;
        } else {
            return $this->render('compras.carteiraDeCompras');
        }
    }
    
     /**
     * Seleciona o total de compras feitas por um comprador, por status
     *
     * @param int $usr_id
     * @param int $status
     *
     * @return int
     */
    public function getTotaisDoCompradorPorStatus($usr_id, $status)
    {
        $Compras = Cupcake::usesModel("Compras");

        $Sql = new Select($Compras);
        $Sql->setFields(array(
                'COUNT(ped_status) total',
                'ped_status status'
        ));
        $Sql->setOptions(array(
                'GROUP BY' => 'ped_status'
        ));
        $Sql->addConditions(array(
                "Compras.usr_id = :usr_id",
                "ped_status " . $Sql->Helper->options($status)
        ), array(
                ":usr_id" => $usr_id
        ));

        $status = $Sql->listAll();
        $totais = array();
        foreach ($status->result as $cadaStatus) {
            $totais[$cadaStatus['status']] = $cadaStatus['total'];
        }

        return $totais;

    }

    public function uploadDropzone()
    {
    	$uploaddir = dirname(dirname(__DIR__)) . '/portal/server/php/files/thumbnail/';
    	$uploadfile = $uploaddir . basename($_FILES['file']['name']);
    	//echo $uploaddir.$_FILES['file']['tmp_name']; die;
    	echo '<pre>';
    	if (move_uploaded_file($_FILES['file']['tmp_name'], $uploadfile)) {
    		echo "File is valid, and was successfully uploaded.\n";
    		$w = 680;
    		$h = 480;

    		$type = strtolower(substr(strrchr($uploadfile,"."),1));
    		if ($type == 'jpeg') {
    			$type = 'jpg';
    		}

    		switch($type){
    			case 'bmp': $img = imagecreatefromwbmp($uploadfile); break;
    			case 'gif': $img = imagecreatefromgif($uploadfile); break;
    			case 'jpg': $img = imagecreatefromjpeg($uploadfile); break;
    			case 'png': $img = imagecreatefrompng($uploadfile); break;
    			default : return "Unsupported picture type!";
    		}

    		// Redimensiona
    		list($width, $height) = getimagesize($uploadfile);
    		$r = $width / $height;
   			if ($w/$h > $r) {
   				$newwidth = $h*$r;
   				$newheight = $h;
   			} else {
   				$newheight = $w/$r;
   				$newwidth = $w;
   			}

    		$new = imagecreatetruecolor($newwidth, $newheight);

    		// preserve transparency
    		if($type == "gif" or $type == "png"){
    			imagecolortransparent($new, imagecolorallocatealpha($new, 0, 0, 0, 127));
    			imagealphablending($new, false);
    			imagesavealpha($new, true);
    		}

    		imagecopyresampled($new, $img, 0, 0, 0, 0, $newwidth, $newheight, $width, $height);

    		switch($type){
    			case 'bmp': imagewbmp($new, $uploaddir.basename($_FILES['file']['name'])); break;
    			case 'gif': imagegif($new, $uploaddir.basename($_FILES['file']['name'])); break;
    			case 'jpg': imagejpeg($new, $uploaddir.basename($_FILES['file']['name'])); break;
    			case 'png': imagepng($new, $uploaddir.basename($_FILES['file']['name'])); break;
    		}

    	} else {
    		echo "Possible file upload attack!\n";
    	}

    	echo 'Here is some more debugging info:';
    	print "</pre>";
    }
    /**
     * Prepara e renderiza tela principal de listagens de compras
     */
    public function listar()
    {
        $this->identificaParametroEmArray("usr_ids", 0);
        $this->identificaParametroEmArray("ped_status", 1);

        (isset($this->request["CupcakeTab"]) === true) ? $CupcakeTab = $this->request["CupcakeTab"] : $CupcakeTab = false;
        $Select = $this->preparaBusca();
        $navLista = $this->getNavLista();

        if ($CupcakeTab === '#fornecedores') {
            $Select->addOption('GROUP BY', 'Compras.marca_id');
            $Select->addField('marca_id');
            unset($navLista['fornecedor_ids']);
        } else if ($CupcakeTab === "#departamentos") {
            $Select->addOption('GROUP BY', 'CONCAT(SUBSTRING(grupo_descricao, 1, (LENGTH(grupo_descricao)-2)))');

            $this->uses("CentrosDeLucro");
            $centrosDeLucro = $this->CentrosDeLucro->getCentrosDeLucro();
            $centrosDeLucro = Cupcake::$models['CentrosDeLucroModel']->keyUp($centrosDeLucro, 'cod_centro_de_lucro');
            $this->set('centrosDeLucro', $centrosDeLucro);

            $departamentos = $this->CentrosDeLucro->getDepartamentos();
            $departamentos = Cupcake::$models['CentrosDeLucroModel']->keyUp($departamentos, 'cod_departamento');
            $this->set('departamentos', $departamentos);
        } else if ($CupcakeTab === "#compradores") {
            $Select->addOption('GROUP BY', 'Compras.usr_id');
            $Select->addField('cont_nome AS comprador');
            $Select->addJoins(array(
                    'Compradores' => array(
                            'T' => 'adm_usuario',
                            'PK' => 'usr_id',
                            'FK' => 'Compras.usr_id'
                    )
            ));
        } else if ($CupcakeTab === '#lojas') {
            $Select->addOption('GROUP BY', 'GrupoEmpresas.emp_id');
            $Select->addField('emp_nome AS loja');
            $Select->addJoins(array(
                    'Lojas' => array(
                            'T' => 'crm_empresa',
                            'PK' => 'emp_id',
                            'FK' => 'GrupoEmpresas.emp_id'
                    )
            ));
        } else if ($CupcakeTab === '#meses') {
            $Select->addOption('GROUP BY', 'FROM_UNIXTIME(ped_data_entrega, \'%m%Y\')');
            $Select->addFields(array(
                    'FROM_UNIXTIME(ped_data_entrega, \'%m\') AS mes',
                    'FROM_UNIXTIME(ped_data_entrega, \'%Y\') AS ano'
            ));
            $this->set('meses', array(
                    '01' => 'Janeiro',
                    '02' => 'Fevereiro',
                    '03' => 'Março',
                    '04' => 'Abril',
                    '05' => 'Maio',
                    '06' => 'Junho',
                    '07' => 'Julho',
                    '08' => 'Agosto',
                    '09' => 'Setembro',
                    '10' => 'Outubro',
                    '11' => 'Novembro',
                    '12' => 'Dezembro'
            ));
        }//end if

        $this->set('navLista', Criptonita::encode(serialize($navLista)));
        $lista = $this->buscar($Select);

        Cupcake::set("lista", $lista);
        (isset($this->request["print"]) === true) ? $layout = "listarComprasPrint" : $layout = "listarCompras";

        return $this->render($layout);

    }


    /**
     * Prepara as vari?veis para navegacao entre a lista de pedidos e a de produtos
     *
     * @return array
     */
    public function getNavLista()
    {
        $navLista = $this->request;
        $navLista['formId'] = 'busca-rapida-compra-grupos';
        $navLista['CupcakePage'] = '1';
        if (isset($navLista['CupcakeTab']) === true) {
            unset($navLista['CupcakeTab']);
        }

        return $navLista;

    }


    public function porPares()
    {
        $this->uses('Lojas');
        $this->set('lojas', $this->Lojas->getListaSimples('saci_id'));

        $this->uses('CentrosDeLucro');
        $centrosDeLucro = $this->CentrosDeLucro->getListaSimplesCentrosDeLucro();
        $this->set('centrosDeLucro', $centrosDeLucro);

        $this->uses('Vendas');
        $this->Vendas->defineSemestreDeTrabalho();

        Cupcake::usesHelper("Form");
        $this->setRelatorioPorPares();

        return Cupcake::render('compras.porPares');

    }


    public function setRelatorioPorPares()
    {
        if (count($this->request) === 0) {
            return false;
        }

        $this->uses('MetasDeVenda');
        $metaVenda = $this->MetasDeVenda->carregar();
        (isset($metaVenda['meta']) === true) ? $meta = $metaVenda['meta'] : $meta = 0;
        $this->set('meta', $meta);

        $this->set('loja', $this->Lojas->getLoja($this->request['emp_id'], 'saci_id'));
        if (isset($this->request['centroLucro']) === true) {
            $this->set('cl', $this->CentrosDeLucro->getCentroDeLucro($this->request['centroLucro']));
        }

        $cls = $this->CentrosDeLucro->listAgrupadores();
        $vendidos = $this->Vendas->getParesPorCategoriaNoSemestre($this->request['emp_id'], $this->request['semestre'], ($this->request['ano'] - 1));

        foreach ($cls as $k => $cl) {
            if (isset($this->request['centroLucro']) === false || @$this->request['centroLucro'] === $cl['cod_centro_de_lucro']) {
                $departamentos = $this->Compras->keyUp($this->CentrosDeLucro->getDepartamentosDoCentroDeLucro($cl['cod_centro_de_lucro']), 'cod_departamento');
                $cls[$k]['departamentos'] = $departamentos;
            } else {
                unset($cls[$k]);
            }
        }

        foreach ($vendidos as $v) {
            foreach ($cls as $k2 => $v2) {
                if (isset($cls[$k2]['departamentos'][$v['dep']]) === true) {
                    $faixa = $this->faixa($v['preco'], $this->request['faixas']);
                    $CT = ($v['qtd'] + (($v['qtd'] * $meta) / 100));
                    $VD = $v['qtd'];

                    @$cls[$k2]['departamentos'][$v['dep']]['faixas'][$faixa]['CT'] += $CT;
                    @$cls[$k2]['departamentos'][$v['dep']]['faixas'][$faixa]['VD'] += $VD;
                    @$cls[$k2]['departamentos'][$v['dep']]['total']['CT'] += $CT;
                    @$cls[$k2]['departamentos'][$v['dep']]['total']['VD'] += $VD;

                    @$cls[$k2]['faixas'][$faixa]['CT'] += $CT;
                    @$cls[$k2]['faixas'][$faixa]['VD'] += $VD;
                    @$cls[$k2]['total']['CT'] += $CT;
                    @$cls[$k2]['total']['VD'] += $VD;

                    @$total['faixas'][$faixa]['CT'] += $CT;
                    @$total['faixas'][$faixa]['VD'] += $VD;
                    @$total['geral']['CT'] += $CT;
                    @$total['geral']['VD'] += $VD;
                }
            }//end foreach
        }//end foreach

        $loja = $this->Lojas->getLoja($this->request['emp_id'], 'saci_id');

        $this->uses('CompraGrupos');
        $comprados = $this->CompraGrupos->getParesPorCategoriaNoSemestre($loja['emp_id'], $this->request['semestre'], $this->request['ano'], @$this->request['centroLucro']);

        foreach ($comprados as $v) {
            foreach ($cls as $k2 => $v2) {
                ($v['preco'] === null || $v['preco'] === '0') ? $v['preco'] = ($v['custo'] * 2.4) : $v['preco'] = (float) $v['preco'];
                if (isset($cls[$k2]['departamentos'][$v['cod_departamento']]) === true) {
                    $faixa = $this->faixa($v['preco'], $this->request['faixas']);
                    $CP = $v['qtd'];

                    @$cls[$k2]['departamentos'][$v['cod_departamento']]['faixas'][$faixa]['CP'] += $CP;
                    @$cls[$k2]['departamentos'][$v['cod_departamento']]['total']['CP'] += $CP;

                    @$cls[$k2]['faixas'][$faixa]['CP'] += $CP;
                    @$cls[$k2]['total']['CP'] += $CP;

                    @$total['faixas'][$faixa]['CP'] += $CP;
                    @$total['geral']['CP'] += $CP;
                }
            }//end foreach
        }//end foreach

        $this->set('cls', $cls);
        $this->set('total', @$total);

    }


    public function faixa($preco, $faixas)
    {
        foreach ($faixas as $faixa) {
            if ((float) $preco <= (float) $faixa) {
                return $faixa;
            }
        }

        return ((float) $faixa + 0.01);

    }


    /**
     * Seta lojas por cidade
     */
    public function setLojasPorCidade()
    {
        $this->uses("Lojas");
        $lojas = $this->Lojas->getSiglasPorCidade();
        Cupcake::set("lojasPorCidade", $lojas->getResult());

    }


    /**
     * Busca uma compra apenas, pela busca do layout
     *
     * @return string
     */
    public function buscarUma()
    {
        $Select = $this->preparaBusca();
        $retorno = $this->buscar($Select);
        if ($retorno->tem() === false) {
            return '0;Pedido de compra n?o encontrado';
        } else {
            $Sql = new Select($this->Compras);
            $ped_id = $Sql->Helper->inteiro($this->request["ped_id"]);

            Cupcake::set("ped_id", $ped_id);
            return '1;' . Cupcake::url() . 'app/compra_pedido.php?per=138&pop=1&id=' . $ped_id;
        }

    }


    /**
     * Atalho para execucao da busca
     *
     * @param Select $Select
     *
     * @return Model
     */
    public function buscar($Select)
    {
        $lista = $Select->paginate();
        return $lista;

    }


    /**
     * Seta o que foi comprado para o plano de vendas
     *
     * @param int $ini
     * @param int $fim
     * @param int $centroLucro
     * @param string $loja
     */
    public function setCompradosParaPlanoDeVendas($ini, $fim, $centroLucro, $loja = false)
    {
        $ini = mktime(null, null, null, substr($ini, 4, 2), substr($ini, 6, 2), substr($ini, 0, 4));
        $fim = mktime(null, null, null, substr($fim, 4, 2), substr($fim, 6, 2), substr($fim, 0, 4));

        $Select = $this->preparaBusca();
        $Select->addConditions(array(
                'ped_data_entrega >= ' . $ini,
                'ped_data_entrega <= ' . $fim,
                'CONCAT(SUBSTRING(grupo_descricao, 1, (LENGTH(grupo_descricao)-3)), \'000\') = ' . $centroLucro
        ));
        if ($loja !== false) {
            $Select->addCondition('Lojas.saci_id = ' . $loja);
        }

        $Select->setFields(array(
                'SUM((item_qtd)) AS itens',
                'ROUND(SUM((item_qtd*grupo_valor)), 2) AS valor',
                'FROM_UNIXTIME(ped_data_entrega, \'%m/%Y\') as mes'
        ));
        $Select->setOptions(array(
                'GROUP BY' => 'FROM_UNIXTIME(ped_data_entrega, \'%m/%Y\')',
                'ORDER BY' => 'FROM_UNIXTIME(ped_data_entrega, \'%m/%Y\')',
                'DIRECTION' => 'ASC'
        ));
        $comprados = $Select->listAll();

        $result = array();
        $acumulado = 0;
        foreach ($comprados->result as $comprado) {
            $result[$comprado['mes']] = $comprado;
        }

        $this->Compras->comprado = $result;

    }


    /**
     * Monta os padroes da busca para varios metodos
     *
     * @return Select
     */
    public function preparaBusca()
    {
        $Select = new Select($this->Compras);
        $Select->addFields(array('grupo_descricao AS cod_grupo',
                'CONCAT(SUBSTRING(grupo_descricao, 1, (LENGTH(grupo_descricao)-2)), \'00\') AS cod_departamento',
                'CONCAT(SUBSTRING(grupo_descricao, 1, (LENGTH(grupo_descricao)-4)), \'0000\') AS cod_centro_de_lucro',
                'group_concat(DISTINCT Compras.ped_id SEPARATOR \'|\') AS compras',
                'group_concat(DISTINCT emp_sigla SEPARATOR \'|\') AS lojas',
                'SUM(item_qtd) AS total_itens',
                'SUM((item_qtd*grupo_valor)) AS total',
                'ped_desconto_nf',
                'ped_desconto_boleto',
                'ped_desconto_adicional',
                'Lojas.emp_id'
        ));

        $Select->addJoins(array(
                "CompraGrupos" => array(
                        "T" => "compra_pedido_grupos",
                        "PK" => "ped_id"
                ),
                "GrupoEmpresas" => array(
                        "T" => "compra_grupo_empresas",
                        "PK" => "grupo_id",
                        "FK" => "CompraGrupos.grupo_id"
                ),
                "Lojas" => array(
                        "T" => "crm_empresa",
                        "PK" => "emp_id",
                        "FK" => "GrupoEmpresas.emp_id",
                        'fields' => array(
                                'emp_nome',
                                'emp_sigla'
                        )
                ),
                'GrupoItens' => array(
                        'T' => 'compra_grupo_itens',
                        'PK' => 'grupo_id',
                        'FK' => 'CompraGrupos.grupo_id',
                        'conditions' => 'AND item_qtd > 0'
                )
        ));

        if (isset($this->request["ped_id"]) === true) {
            $Select->addCondition("Compras.ped_id = :ped_id", array(
                    ":ped_id" => $Select->Helper->inteiro($this->request["ped_id"])
            ));
        }

        if (isset($this->request["ped_data_entrega_1"]) === true) {
            $Select->addCondition("Compras.ped_data_entrega >= :ped_data_entrega_1", array(
                    ":ped_data_entrega_1" => $Select->Helper->unixDate($this->request["ped_data_entrega_1"])
            ));
        }

        if (isset($this->request["ped_data_entrega_2"]) === true) {
            $Select->addCondition("Compras.ped_data_entrega <= :ped_data_entrega_2", array(
                    ":ped_data_entrega_2" => $Select->Helper->unixDate($this->request["ped_data_entrega_2"])
            ));
        }

        if (isset($this->request["fornecedor_ids"]) === true) {
            $Select->addCondition("Compras.marca_id " . $Select->Helper->options($this->request["fornecedor_ids"]));
        }

        if (isset($this->request["ped_etiqueta"]) === true) {
            $Select->addCondition("Compras.ped_etiqueta " . $Select->Helper->bool($this->request["ped_etiqueta"]));
        }

        if (isset($this->request["usr_ids"]) === true) {
            $Select->addCondition("Compras.usr_id " . $Select->Helper->options($this->request["usr_ids"]));
        }

        if (isset($this->request["emp_ids"]) === true) {
            $Select->joins["GrupoEmpresas"]["conditions"] = "AND GrupoEmpresas.emp_id " . $Select->Helper->options($this->request["emp_ids"]);
        }

        if (isset($this->request["grupo_ids"]) === true) {
            $Select->joins["CompraGrupos"]["conditions"] = "
                    AND CONCAT(SUBSTRING(CompraGrupos.grupo_descricao, 1, LENGTH(CompraGrupos.grupo_descricao) - 4),'0000') " . $Select->Helper->options($this->request["grupo_ids"]);
        }

        if (isset($this->request["ped_status"][0]) === true) {
            $Select->addCondition("Compras.ped_status " . $Select->Helper->options($this->request["ped_status"]));
        }

        $Select->addOptions(array(
                "GROUP BY" => "Compras.ped_id"
        ));

        return $Select;

    }


    /**
     * Tras a cor do label para cada status
     *
     * @param string $status
     *
     * @return string
     */
    public function getStatusColorLabel($status)
    {
        $labels = array(
                "Cancelado" => "important",
                "Em aberto" => "success",
                "Pedido feito" => "info"
        );
        return (isset($labels[$status]) === true) ? $labels[$status] : "default";

    }


    /**
     * Colcoa os filtros no select, de acordo com o passado pelo form
     *
     * @param array $fornecedores
     * @param array $compradores
     * @param array $lojas
     * @param array $grupos
     * @param string $style
     *
     * @return string
     */
    public function getLabelFiltros($fornecedores, $compradores, $lojas, $grupos, $style = false)
    {
        $View = Cupcake::usesHelper("View");
        $Sql = Cupcake::usesHelper("Sql");
        $pares = array();

        if (isset($this->request["ped_id"]) === true) {
            $pares[] = "N? " . $View->inteiro($this->request["ped_id"]);
        }

        if (isset($this->request["ped_data_entrega_1"]) === true) {
            $pares[] = "Entrega > " . $View->dateToData($this->request["ped_data_entrega_1"], "d/m/y");
        }

        if (isset($this->request["ped_data_entrega_2"]) === true) {
            $pares[] = "Entrega < " . $View->dateToData($this->request["ped_data_entrega_2"], "d/m/y");
        }

        if (isset($this->request["fornecedor_ids"]) === true) {
            foreach ($this->request["fornecedor_ids"] as $fornecedorId) {
                $nomesMarcas[] = ucfirst(strtolower($fornecedores[$fornecedorId]));
            }

            (count($this->request["fornecedor_ids"]) > 1) ? $s = "s" : $s = false;
            $pares[] = 'Marca' . $s . ': ' . implode(", ", $nomesMarcas);
        }

        if (isset($this->request["ped_etiqueta"]) === true) {
            $pares[] = "Etiquetas pendentes";
        }

        if (isset($this->request["usr_ids"]) === true) {
            foreach ($this->request["usr_ids"] as $id) {
                $nomesCompradores[] = ucfirst(strtolower($compradores[$id]));
            }

            (count($this->request["usr_ids"]) > 1) ? $s = "es" : $s = false;
            $pares[] = 'Comprador' . $s . ': ' . implode(', ', $nomesCompradores);
        }

        if (isset($this->request["emp_ids"]) === true) {
            foreach ($this->request["emp_ids"] as $id) {
                $nomesLojas[] = ucfirst(strtolower($lojas[$id]));
            }

            (count($this->request["emp_ids"]) > 1) ? $s = "s" : $s = false;
            $pares[] = 'Loja' . $s . ': ' . implode(", ", $nomesLojas);
        }

        if (isset($this->request["grupo_ids"]) === true) {
            foreach ($this->request["grupo_ids"] as $id) {
                foreach ($grupos as $grupo => $subgrupos) {
                    if ($grupo === (int) $id) {
                        $nomesGrupos[] = $subgrupos;
                    }
                }
            }

            (count($this->request["grupo_ids"]) > 1) ? $s = "s" : $s = false;
            $pares[] = 'Centros de lucro' . $s . ': ' . implode(", ", $nomesGrupos);
        }

        if (isset($this->request["ped_status"]) === true) {
            $pares[] = "Status: " . implode(", ", $this->request["ped_status"]);
        }

        $return = '';
        if ($style !== false) {
            foreach ($pares as $v) {
                $return .= "<span class='label label-" . $style . "'>" . $v . "</span>&nbsp;";
            }
        } else {
            foreach ($pares as $v) {
                $return .= $v . "<br/>";
            }
        }

        return $return;

    }


    /**
     * Identifica o mes que foi buscado
     *
     * @param int $data1
     * @param int $data2
     *
     * @return string|boolean
     */
    public function identificaMesBuscado($data1, $data2)
    {
        if (isset($this->request[$data1]) === true && isset($this->request[$data2]) === true) {
            $mes = array(
                    "01" => "Janeiro",
                    "02" => "Fevereiro",
                    "03" => "Mar?o",
                    "04" => "Abril",
                    "05" => "Maio",
                    "06" => "Junho",
                    "07" => "Julho",
                    "08" => "Agosto",
                    "09" => "Setembro",
                    "10" => "Outubro",
                    "11" => "Novembro",
                    "12" => "Dezembro"
            );

            $data1 = explode("-", $this->request[$data1]);
            $data2 = explode("-", $this->request[$data2]);
            $mesRef = mktime(null, null, null, $data1[1], 1, $data1[0]);

            if ($data1[1] === $data2[1] && $data1[2] === "01" && $data2[2] === date("t", $mesRef)) {
                return $mes[$data1[1]] . " de " . $data1[0];
            }
        }//end if

        return false;

    }

    public function datas() {
        Cupcake::$layout = 'pop';

        $fixGrupos = [
            0 => [],
            1 => [1,5],
            2 => [2,6],
            3 => [3],
            4 => [4],
            5 => [1,5],
            6 => [2,6],
            7 => [7,8],
            8 => [7,8]
        ];

        $grupos = $fixGrupos[Cupcake::$params[0]];

        $cc = Cupcake::$params[1];
        $mes = Cupcake::$params[2];
        $ano = Cupcake::$params[3];
        $ini = mktime(false, false, false, $mes, 1, $ano);
        $fim = mktime(false, false, false, $mes, date('t', $ini), $ano);

        $this->set('mes', $mes);
        $this->set('ano', $ano);

        $CompraDatasDAO = new CompraDatasDAO();
        $datas = $CompraDatasDAO->getDatas($mes, $ano, $cc, $grupos);
        $this->set('datas', $datas);

        $MarcasDAO = new MarcasDAO('Marcas');
        $marcas = $MarcasDAO->getMarcas();
        $this->set("marcas", $marcas);

        $CentrosDeLucroController = $this->uses('CentrosDeLucro');
        $centrosDeLucro = Cupcake::$models['CentrosDeLucroModel']->keyUp($CentrosDeLucroController->getCentrosDeLucro(), 'cod_centro_de_lucro');
        $this->set('centrosDeLucro', $centrosDeLucro);

        return $this->render('compras.datas');
    }


    public function fluxoDeCaixa()
    {
        $grupo = (int) @$_GET['grupo'];
        $grupo = ((bool) $grupo === true) ? $grupo : false;
        $this->set("grupo", $grupo);

        $gruposNomes = [
            false => 'Todos os grupos',
            1 => 'Anita Shoes',
            2 => 'StiloA',
            4 => 'CD',
        ];

        $grupoNome = $gruposNomes[$grupo];
        $this->set("grupoNome", $grupoNome);

        $regiao = (int) @$_GET['regiao'];
        $regiao = ((bool) $regiao === true) ? $regiao : false;
        $this->set("regiao", $regiao);

        if(isset($this->request['ano']) === false) {
            $this->request['ano'] = (date('Y') + 1);
        }
        $this->set('ano', $this->request['ano']);

        $CentrosDeLucroController = $this->uses('CentrosDeLucro');
        $centrosDeLucro = Cupcake::$models['CentrosDeLucroModel']->keyUp($CentrosDeLucroController->getCentrosDeLucro(), 'cod_centro_de_lucro');
        ksort($centrosDeLucro);
        $this->set('centrosDeLucro', $centrosDeLucro);

        $MarcasDAO = new MarcasDAO('Marcas');
        $marcas = $MarcasDAO->getMarcasToselect();
        $this->set("marcas", $marcas);
        if (@$_GET['marca_id'] === 'null') {
            $_GET['marca_id'] = false;
        }
        $this->set("marcas_id", explode(",",@$_GET['marca_id']));

        $tipoFluxo = (isset($_GET["tipoFluxo"]) === true) ? $_GET["tipoFluxo"] : 'cotaxcompras';
        $tipoFluxo = ((bool) $tipoFluxo === true) ? $tipoFluxo : 'cotaxcompras';
        $this->set('tipoFluxo', $tipoFluxo);

        $fluxo = $this->$tipoFluxo($grupo, $regiao, $centrosDeLucro);

        $totais = []; // Totais comprado
        $totaisCC = [];
        $totaisCCExec = [];
        $totalComprado = 0;
        $totalExecutado = 0;

        foreach ($fluxo as $mes => $cc) {
            foreach ($cc as $codCentroDeLucro => $valores) {
                @$totaisCC[$codCentroDeLucro] += $valores['comprado'];
                @$totaisCCExec[$codCentroDeLucro] += $valores['executado'];

                @$totalComprado += $valores['comprado'];
                @$totalExecutado += $valores['executado'];
                
                @$totais[$mes]['comprado'] += ($valores['comprado']);
                @$totais[$mes]['executado'] += ($valores['executado']);
            }
        }

        foreach ($centrosDeLucro as $k => $v) {
            if((bool) @$totaisCC[$k] == false && (bool) @$totaisCCExec[$k] == false) {
                unset($centrosDeLucro[$k]);
            }
        }

        $totais['total']['comprado'] = $totalComprado;
        $this->set('centrosDeLucro', $centrosDeLucro);
        $this->set('totaisCC', $totaisCC);
        $this->set('totaisCCExec', $totaisCCExec);
        $this->set('totais', $totais);
        $this->set('fluxo', $fluxo);

        $this->set('titulo', Cupcake::get('tituloFluxo') . ' | ' . Cupcake::get('grupoNome') . ' | '. Cupcake::get('ano'));

        return $this->render('compras.fluxoDeCaixa');
    }

    public function cotaxcompras($grupo, $regiao, $centrosDeLucro) {
        $fluxo = $this->getFluxoCota($grupo, $centrosDeLucro);
        $fluxo = $this->getFluxoCompras($grupo, $regiao, $fluxo);
        
        $this->set('tituloFluxo', "Fluxo do Limite de compras");
        return $fluxo;
    }

    public function comprasxnotas($grupo, $regiao, $centrosDeLucro) {
        $fluxo = $this->getFluxoCompras($grupo, $regiao);
        $fluxo = $this->getFluxoNotas($grupo, $regiao, $fluxo);
        
        $this->set('tituloFluxo', "Fluxo de duplicadas");
        return $fluxo;
    }

    public function cotaxnotas($grupo, $regiao, $centrosDeLucro) {
        $fluxo = $this->getFluxoCota($grupo, $centrosDeLucro);
        $fluxo = $this->getFluxoNotas($grupo, $regiao, $fluxo);
        
        $this->set('tituloFluxo', "fluxo do limite de duplicatas");
        return $fluxo;
    }

    public function getFluxoCota($grupo, $centrosDeLucro, $fluxo=[]) {
        $ComprasCotaController = $this->uses('ComprasCota');
        $cotas = $ComprasCotaController->getCotasDoAno($this->request['ano'], $grupo);
        $cotasMes = [];
        $totalCotas = [];
        foreach ($cotas->result as $cota) {
            if (!isset($cotasMes[$cota['mes']][$cota['centro_de_lucro']])) {
                $cotasMes[$cota['mes']][$cota['centro_de_lucro']] = 0;
            }
            $cotasMes[$cota['mes']][$cota['centro_de_lucro']] += $cota['valor'];
            @$totalCotas[$cota['mes']] += $cota['valor'];
        }

        for($i=1; $i<=12; $i++) {
            foreach ($centrosDeLucro as $k => $centroDeLucro) {
                @$fluxo[$i][$k]['cota'] = (float) $cotasMes[$i][$k];
            }
        }
        
        $this->set('totalCotas', $totalCotas);
        $this->set('fluxo', $fluxo);
        return $fluxo;
    }

    public function getFluxoCompras($grupo, $regiao, $fluxo=[]) {
        $fixGrupos = [
            0 => [],
            1 => [1,5],
            2 => [2,6],
            3 => [3],
            4 => [4],
            5 => [1,5],
            6 => [2,6],
            7 => [7,8],
            8 => [7,8]
        ];

        $CompraDatasDAO = new CompraDatasDAO();
        for($i=1; $i<=12; $i++) {
            $datas = $CompraDatasDAO->getDatas($i, $this->request['ano'], false, $fixGrupos[$grupo], [], $regiao);
            foreach ($datas as $data) {
                @$fluxo[$i][$data['centro_de_custo']]['comprado'] += $data['valor_parcela'];
            }
        }

        $this->set('fluxo', $fluxo);
        return $fluxo;
    }

    public function getFluxoNotas($grupo, $regiao, $fluxo=[]) {
        $ParcelasAPagarDAO = new ParcelasAPagarDAO();
        
        for($i=1; $i<=12; $i++) {
            $ini = mktime(false, false, false, $i, 1, $this->request['ano']);
            $fim = mktime(false, false, false, $i, date("t", $ini), $this->request['ano']);
            
            $parcelasAPagar = $ParcelasAPagarDAO->porDepartamento($ini, $fim, $grupo, $regiao, @$_GET['marca_id']);
            foreach ($parcelasAPagar as $parcela) {
                $mesParcela = (int) substr($parcela['vencimento'], 4, 2);
                if (isset($fluxo[$mesParcela][(int) $parcela['departamento']]['executado']) === false) {
                    $fluxo[$mesParcela][(int) $parcela['departamento']]['executado'] = 0;
                }

                $fluxo[$mesParcela][(int) $parcela['departamento']]['executado'] += (float) $parcela['executado'];
            }
        }

        $this->set('fluxo', $fluxo);
        return $fluxo;
    }

}
