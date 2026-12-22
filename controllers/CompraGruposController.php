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

class CompraGruposController extends Controller
{

    public $allowToAll = true;


    /**
     * Inicia deixando a classe restrita
     */
    public function __construct()
    {
        parent::__construct();
        $this->restrito();

    }


    /**
     * (non-PHPdoc)
     * @see Controller::index()
     */
    public function index()
    {
        return Cupcake::render('compras.compraGrupos');

    }


    /**
     * Prepara e renderiza tela principal de listagens de compras
     */
    public function listar()
    {
        $tipo = Cupcake::$params[0];
        $this->set('tipo', $tipo);

        $this->uses('Compras');
        $this->set('ComprasController', $this->Compras);

        $id = Cupcake::$params[1];
        $this->set('id', Cupcake::$params[1]);

        $this->request = array_merge($this->request, unserialize(Criptonita::decode($_GET['navData'])));
        $Select = $this->preparaBusca();

        $fornecedores = $this->uses('Fornecedores')->getListaSimplesSaci();
        $this->set('fornecedores', $fornecedores);

        $lojas = $this->uses('Lojas')->getListaSimples();
        $this->set('lojas', $lojas);

        $departamentos = $this->uses('CentrosDeLucro')->getListaSimplesDepartamentos();
        $this->set('departamentos', $departamentos);

        $compradores = $this->uses('Compradores')->getListaSimples();
        $this->set('compradores', $compradores);

        $this->set('status', $this->uses('Parametros')->getOptions(138, "ped_status"));

        $this->set('migalhaTipo', array(
                'fornecedores' => 'Fornecedor',
                'lojas' => 'Loja',
                'departamentos' => 'Departamento',
                'compradores' => 'Comprador'
        ));
        $this->set('icones', array(
                'fornecedores' => 'briefcase',
                'lojas' => 'home',
                'departamentos' => 'tags',
                'compradores' => 'user'
        ));

        if ($tipo === 'fornecedores') {
            $Select->addCondition('Compras.marca_id = :marca_id', array(
                    ':marca_id' => $id
            ));
            $this->set('label', $fornecedores[$id]);
        } else if ($tipo === 'lojas') {
            $Select->addCondition('Lojas.emp_id = :emp_id', array(
                    ':emp_id' => $id
            ));
            $this->set('label', $lojas[$id]);
        } else if ($tipo === 'departamentos') {
            $Select->addCondition('CONCAT(SUBSTRING(grupo_descricao, 1, 3), \'00\') = :codigo_departamento', array(
                    ':codigo_departamento' => $id
            ));
            $this->set('label', ucwords(strtolower($departamentos[$id])));
        } else if ($tipo === 'compradores') {
            $Select->addCondition('Compras.usr_id = :usr_id', array(
                    ':usr_id' => $id
            ));
            $this->set('label', $compradores[$id]);
        }//end if

        $this->uses("Lojas");
        $lojas = $this->Lojas->getSiglasPorCidade();
        Cupcake::set("lojasPorCidade", $lojas->getResult());

        $lista = $this->buscar($Select);

        $fotos = [];
        foreach($lista->result as $produto) {
            $sql = "SELECT url
                      FROM files
                     WHERE param_id = 1488
                       AND per_id = 143
                       AND parent_id = {$produto['grupo_id']}";
            $files = DB::restore($sql, []);
            $fotos[$produto['grupo_id']] =  (count($files)) ? $files[0]["url"] : false;
        }

        Cupcake::set("lista", $lista);
        Cupcake::set("fotos", $fotos);

        (isset($this->request["print"]) === true) ? $layout = "compras.listaCompraGruposPrint" : $layout = "compras.listarCompraGrupos";

        return $this->render($layout);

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
     * Monta os padroes da busca para varios metodos
     *
     * @return Select
     */
    public function preparaBusca()
    {
        $Select = $this->newSelect(array(
                'cache' => true,
                // 'debug' => true
        ));
        $Select->addFields(array(
                'Compras.ped_id',
                'ped_talao',
                'ped_data_entrega',
                'ped_status',
                'ped_etiqueta',
                'ped_desconto_nf',
                'ped_desconto_boleto',
                'ped_desconto_adicional',
                'Compras.usr_id',
                'marca_id',
                "CompraGrupos.grupo_id",
                'ped_marca_etiqueta',
                'GROUP_CONCAT(DISTINCT(Compras.ped_id) SEPARATOR \',\') AS ped_ids',
                "GROUP_CONCAT(DISTINCT(from_unixtime(ped_data_entrega, '%d/%m/%y')) SEPARATOR ',') AS ped_data_entregas",
                "GROUP_CONCAT(DISTINCT(from_unixtime(ped_data_compra, '%d/%m/%y')) SEPARATOR ',') AS ped_data_compras",
                "GROUP_CONCAT(DISTINCT(ped_pagamento) SEPARATOR ',') AS ped_pagamentos",
                "GROUP_CONCAT(DISTINCT(Compras.usr_id) SEPARATOR ',') AS usr_ids",
                "GROUP_CONCAT(DISTINCT(ped_talao) SEPARATOR ',') AS ped_taloes",
                'group_concat(DISTINCT Compras.ped_id SEPARATOR \'|\') AS compras',
                'group_concat(DISTINCT emp_sigla SEPARATOR \'|\') AS lojas',
                'SUM(item_qtd) AS total_itens',
                'SUM((item_qtd*grupo_valor)) AS total',
                "grupo_referencia",
                "grupo_cor",
                "grupo_valor",
                "grupo_valor_venda",
                "NULL AS url",
                "SUM(item_qtd) AS qtd_total",
                "GROUP_CONCAT(DISTINCT(grupo_descricao) SEPARATOR  ',') AS grupo_ids",
                "GROUP_CONCAT(DISTINCT(grupo_cor) SEPARATOR ',') AS grupo_cores",
                "GROUP_CONCAT(DISTINCT(grupo_modelo) SEPARATOR ',') AS grupo_modelos",
                "GROUP_CONCAT(DISTINCT(GrupoEmpresas.emp_id) SEPARATOR ',') AS emp_ids"
        ));

        $Select->addJoins(array(
                "Compras" => array(
                        "T" => "compra_pedidos",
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
                // "Files" => array(
                //         "T" => "files",
                //         "PK" => "parent_id",
                //         "FK" => "CompraGrupos.grupo_id",
                //         "conditions" => "AND param_id = 1488 AND per_id = 143",
                //         "type" => "LEFT"
                // ),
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
                    AND CompraGrupos.grupo_descricao " . $Select->Helper->options($this->request["grupo_ids"]);
        }

        if (isset($this->request["ped_status"][0]) === true) {
            $Select->addCondition("Compras.ped_status " . $Select->Helper->options($this->request["ped_status"]));
        }

        $Select->addOptions(array(
                "GROUP BY" => "grupo_referencia, grupo_valor, grupo_valor_venda, grupo_descricao"
        ));

        return $Select;

    }


    /**
     * @param Select $Sql
     */
    public function buscaPorLoja($Sql)
    {
        $Sql->addFields(array(
                "GrupoEmpresas.emp_id",
                "marca_id"
        ));
        $Sql->addOptions(array(
                "GROUP BY" => "GrupoEmpresas.emp_id",
                "ORDER BY" => "GrupoEmpresas.emp_id",
                "DIRECTION" => "ASC"
        ));

        $lista = $this->buscaGruposDaLoja($Sql);
        return $lista;

    }


    /**
     *Busca por grupo
     *
     * @param Select $Sql
     * @return Select
     */
    public function buscaPorGrupo($Sql)
    {
        $Sql->setCountField("DISTINCT(Compras.ped_id)");

        $Sql->addFields(array(
                "CompraGrupos.grupo_descricao",
                "marca_id"
        ));
        $Sql->addOptions(array(
                "GROUP BY" => "CompraGrupos.grupo_descricao",
                "ORDER BY" => "CompraGrupos.grupo_modelo",
                "DIRECTION" => "ASC"
        ));

        $lista = $this->buscaGruposDoGrupo($Sql);

        return $lista;

    }


    /**
     * @param Select $Sql
     */
    public function buscaPorFornecedor($Sql)
    {
        $Sql->addFields(array(
                "marca_id",
                "ped_marca_etiqueta"
        ));
        $Sql->addOptions(array(
                "GROUP BY" => "Compras.marca_id",
                "ORDER BY" => "Compras.marca_id",
                "DIRECTION" => "ASC"
        ));

        $lista = $this->buscaGruposDasCompras($Sql, "CompraGrupos.ped_id", "ped_ids");

        return $lista;

    }


    /**
     * Busca grupos da loja
     *
     * @param Select $Sql
     *
     * @return Select
     */
    public function buscaGruposDaLoja($Sql)
    {
        $lista = $Sql->paginate();

        foreach ($lista->result as $k => $v) {
            $Sql = $this->prepareGrupos($v);
            $Sql->joins["GrupoEmpresas"]["conditions"] = "AND GrupoEmpresas.emp_id = " . $v['emp_id'];
            $lista->result[$k]["CompraGrupos"] = $Sql->listAll();
        }

        return $lista;

    }


    /**
     * Busca grupos do grupo
     *
     * @param Select $Sql
     * @return Select
     */
    public function buscaGruposDoGrupo($Sql)
    {
        $Sql->addFields(array(
                "GROUP_CONCAT(DISTINCT(CompraGrupos.grupo_descricao) SEPARATOR ',') AS grupo_ids",
                "grupo_descricao AS grupo_id"
        ));
        $lista = $Sql->paginate();
        foreach ($lista->result as $k => $v) {
            $Sql = $this->prepareGrupos($v);
            $Sql->addCondition("grupo_descricao = :filtroDescricao", array(
                    ":filtroDescricao" => $v["grupo_descricao"]
            ));
            $lista->result[$k]["CompraGrupos"] = $Sql->listAll();
        }

        return $lista;

    }


    /**
     * Busca grupos das compdas
     *
     * @param Select $Sql
     * @return Select
     */
    public function buscaGruposDasCompras($Sql)
    {
        $lista = $Sql->paginate();
        foreach ($lista->result as $k => $v) {
            $Sql = $this->prepareGrupos($v);
            $lista->result[$k]["CompraGrupos"] = $Sql->listAll();
        }

        return $lista;

    }


    /**
     * Prepara Grupos
     *
     * @param array $v
     *
     * @return Select
     */
    public function prepareGrupos($v)
    {
        $Sql = new Select($this->CompraGrupos);
        $Sql->addFields(array(
                "grupo_referencia",
                "grupo_descricao",
                "grupo_cor",
                "grupo_valor",
                "grupo_valor_venda",
                "url",
                "SUM(item_qtd) AS qtd_total",
                "GROUP_CONCAT(DISTINCT(grupo_descricao) SEPARATOR  ',') AS grupo_ids",
                "GROUP_CONCAT(DISTINCT(grupo_cor) SEPARATOR ',') AS grupo_cores",
                "GROUP_CONCAT(DISTINCT(grupo_modelo) SEPARATOR ',') AS grupo_modelos",
                "GROUP_CONCAT(DISTINCT(emp_id) SEPARATOR ',') AS emp_ids"
        ));

        if ($v["ped_ids"] !== false) {
            $Sql->addCondition("CompraGrupos.ped_id" . $Sql->Helper->options(explode(",", $v["ped_ids"])));
        }

        if (isset($this->request["grupo_ids"]) === true) {
            $Sql->addCondition("CompraGrupos.grupo_descricao" . $Sql->Helper->options($this->request["grupo_ids"]));
        }

        $Sql->addJoins(array(
                "Files" => array(
                        "T" => "files",
                        "PK" => "parent_id",
                        "FK" => "CompraGrupos.grupo_id",
                        "conditions" => "AND param_id = 1488 AND per_id = 143",
                        "type" => "LEFT"
                ),
                "GrupoEmpresas" => array(
                        "T" => "compra_grupo_empresas",
                        "PK" => "grupo_id"
                ),
                "GrupoItens" => array(
                        "T" => "compra_grupo_itens",
                        "PK" => "grupo_id"
                )
        ));

        if (isset($this->request["emp_ids"]) === true) {
            $Sql->joins["GrupoEmpresas"]["conditions"] = "AND GrupoEmpresas.emp_id " . $Sql->Helper->options($this->request["emp_ids"]);
        }

        $Sql->addOptions(array(
                "GROUP BY" => "grupo_referencia, grupo_valor, grupo_valor_venda, grupo_descricao",
                "ORDER BY" => "CompraGrupos.grupo_id"
        ));

        return $Sql;

    }


    public function getFotosPelaReferenciaSaci($ref, $marca)
    {
        $refParts = explode(' ', $ref);
        $ref1 = substr($refParts[0], 3);
        $ref2 = $refParts[0];
        $ref3 = substr($ref, 3);

        $parado = $this->newSelect(array(
                'clear' => true,
                'cache' => true,
                'table' => 'compra_pedido_grupos',
                'fields' => array(
                        'url',
                        'name'
                ),
                'joins' => array(
                        'Arquivos' => array(
                                'T' => 'files',
                                'PK' => 'parent_id',
                                'FK' => 'grupo_id AND param_id = 1488 AND per_id = 143',
                                'type' => 'LEFT'
                        ),
                        'Pedidos' => array(
                                'T' => 'compra_pedidos',
                                'PK' => 'ped_id',
                                'FK' => 'compra_pedido_grupos.ped_id'
                        )
                ),
                'conditions' => array(
                        'grupo_referencia = \'' . $ref . '\' OR grupo_referencia = \'' . $ref1 . '\' OR grupo_referencia = \'' . $ref2 . '\' OR grupo_referencia = \'' . $ref3 . '\'',
                        'url IS NOT NULL',
                        'marca_id = ' . $marca
                ),
                'options' => array(
                        'GROUP BY' => 'url',
                        'ORDER BY' => 'parent_id',
                        'DIRECTION' => 'ASC',
                        'LIMIT' => 1
                )
        ))->listAll();

        if (isset($parado->result[0]['url']) === true) {
            return $parado->result[0];
        } else {
            return array(
                    'url' => 'http://localhost/intranet/assets/images/noPicture.png',
                    'name' => false
            );
        }

    }


    public function getParesPorCategoriaNoSemestre($loja, $semestre, $ano, $cl=false)
    {
        ($cl !== false) ? $clFiltro = ' LIKE \'' . substr($cl, 0, (strlen($cl) - 3)) . '%\' ' : ' IS NOT NULL';
        $pares = $this->newSelect(array(
                'cache' => true,
                'fields' => array(
                        'grupo_valor_venda AS preco',
                        'grupo_valor AS custo',
                        'SUM(item_qtd) AS qtd'

                ),
                'conditions' => array(
                        'Compras.ped_data_entrega BETWEEN ' . mktime(null, null, null, ($semestre === '1') ? 01 : 07, 1, $ano) . ' AND ' . mktime(null, null, null, ($semestre === '1') ? 06 : 12, ($semestre === '1') ? 30 : 31, $ano),
                        'GrupoEmpresas.emp_id = ' . $loja,
                        'grupo_descricao ' . $clFiltro,
                        'ped_status IN(\'Pedido feito\', \'Cadastrado no Saci\')'
                ),
                'joins' => array(
                        "Compras" => array(
                                "T" => "compra_pedidos",
                                "PK" => "ped_id"
                        ),
                        "GrupoEmpresas" => array(
                                "T" => "compra_grupo_empresas",
                                "PK" => "grupo_id",
                                "FK" => "CompraGrupos.grupo_id"
                        ),
                        "GradesDeCompra" => array(
                                'type' => 'LEFT',
                                "T" => "compra_grades",
                                "PK" => "grade_id",
                                "FK" => "CompraGrupos.grade_id"
                        ),
                        'GrupoItens' => array(
                                'T' => 'compra_grupo_itens',
                                'PK' => 'grupo_id',
                                'FK' => 'CompraGrupos.grupo_id',
                                'conditions' => 'AND item_qtd > 0'
                        )
                ),
                'options' => array(
                        'GROUP BY' => 'CompraGrupos.grupo_id'
                )
        ))->listAll();

        return $pares->result;

    }


    public function movimentacaoPedido()
    {
        $this->hideElements();
        return Cupcake::render('compras.movimentacaoPedido');

    }


    public function getFotoItem() {
        $sql = "SELECT url
                  FROM files
                 WHERE param_id = 1488
                   AND per_id = 143
                   AND parent_id = {$this->request['params'][0]}";
        $files = DB::restore($sql, []);

        return count($files) ? $files[0]["url"] : false;
    }
    //         "T" => "files",
                //         "PK" => "parent_id",
                //         "FK" => "CompraGrupos.grupo_id",
                //         "conditions" => "AND param_id = 1488 AND per_id = 143",
}
