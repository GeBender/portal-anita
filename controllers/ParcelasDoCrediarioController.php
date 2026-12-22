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

class ParcelasDoCrediarioController extends Controller
{

    public $allowToAll = true;

    public $defaultConf = array(
            "carenciaProtesto" => 1825,
            "lojasFechadas" => '7,20,25,30,35,40,45,50'
    );

    public $homologConf = array(
            "carenciaProtesto" => 65
    );


    /**
     * Soma o total em aberto do cliente
     *
     * @param int $codCliente
     *
     * @return int
     */
    public function limiteUtilizadoDoCliente($codCliente)
    {
        $Select = $this->newSelect();
        $Select->setField('(SUM((instamt - paidamt))/100) AS total');
        $Select->addConditions(array(
                'Clientes.no = :cod_cliente',
                'ParcelasDoCrediario.status < :status'
        ), array(
                ':cod_cliente' => $codCliente,
                ':status' => 5
        ));
        $abertos = $Select->listAll();
        return $abertos->result[0]["total"];

    }


    /**
     * Pega o maior atraso do cliente, em dias
     *
     * @param int $codCliente
     *
     * @return int
     */
    public function maiorAtrasoDoCliente($codCliente)
    {
        $Select = $this->newSelect();
        $Select->setField('max(DATEDIFF(paiddate, duedate)) AS maior_atraso');
        $Select->addCondition('Clientes.no = :cod_cliente', array(
                ':cod_cliente' => $codCliente
        ));
        $maiorAtraso = $Select->listAll();
        return $maiorAtraso->result[0]["maior_atraso"];

    }


    /**
     * Traz o que tem vencido do cliente, com juros ou nao
     *
     * @param int $codCliente
     * @param bool $comJuros
     *
     * @return array
     */
    public function valoresVencidosDoCliente($codCliente, $comJuros = true)
    {
        $hoje = date('Ymd', time());
        $mora = (Cupcake::$conf['moraDiaria']);

        if ($comJuros === true) {
            $comJuros = '+((instamt - paidamt)*(' . $mora . '/100)) * DATEDIFF(' . $hoje . ', duedate)';
        }

        $Select = $this->newSelect();
        $Select->setFields(array(
                'SUM((instamt - paidamt)' . $comJuros . ')/100 AS valor_vencido',
                'count(1) AS parcelas'
        ));
        $Select->addConditions(array(
                'Clientes.no = :cod_cliente',
                'ParcelasDoCrediario.status NOT IN(1,5)',
                'DATEDIFF(duedate, ' . $hoje . ') < 1'
        ), array(
                ':cod_cliente' => $codCliente
        ));

        $valoresVencidos = $Select->listAll();
        return $valoresVencidos->result[0];

    }


    /**
     * Traz o que tem em aberto do cliente
     *
     * @param int $codCliente
     *
     * @return array
     */
    public function valoresEmAbertoDoCliente($codCliente)
    {
        $ontem = date('Ymd', (time()));
        $Select = $this->newSelect();
        $Select->setFields(array(
                "FORMAT(SUM(instamt)/100 ,2) AS valor_em_aberto",
                'count(1) AS parcelas'
        ));
        $Select->addConditions(array(
                'Clientes.no = :cod_cliente',
                'ParcelasDoCrediario.status = 0',
                'DATEDIFF(' . $ontem . ', duedate) < 0'
        ), array(
                ':cod_cliente' => $codCliente
        ));

        $valoresEmAberto = $Select->listAll();
        return $valoresEmAberto->result[0];

    }


    /**
     * Tela: Lista de contas protestaveis. Atrasadas acima do limite
     *
     * @param bool $count > Se retorna a lista ou o apenas o total
     *
     * @return string
     */
    public function protestaveis($count = false)
    {
        $Select = $this->newSelect();

        $Select->addConditions(array(
                'ParcelasDoCrediario.status IN(0,2,4)',
                'name NOT LIKE :name',
                'ParcelasDoCrediario.remarks NOT LIKE :obs',
                'rating < 3'
        ), array(
                ':name' => '%**',
                ':obs' => 'COB.INTERNA%'
        ));
        $filtrosUsados = array();
        $filtrosUsados[] = 'Status: Em aberto, Parcial e Cobrador';
        $filtrosUsados[] = 'Nomes: sem ** ao final';
        $filtrosUsados[] = 'Tipos: diferente de D';
        $filtrosUsados[] = 'Sem cobrança interna nas observações';

        $this->uses('Lojas');
        $prazos = $this->Lojas->getListaPorPrazoDeNegativacao();
        $prazosElojasCondition = array();
        foreach ($prazos as $k => $v) {
            $vencimento = (time() - (86400 * ($k + 1)));
            $lojas = $this->Lojas->getIdsPeloPrazoDeNegativacao($k);
            $prazosElojasCondition[] = ('(duedate <= ' . date('Ymd', $vencimento) . ' AND ParcelasDoCrediario.storeno IN(' . implode(',', $lojas) . '))');
        }

        $lojasFechadas = $this->defaultConf["lojasFechadas"];
        $prazosElojasCondition[] = '(duedate <= ' . date('Ymd', (time() - (86400 * 35))) . ' AND ParcelasDoCrediario.storeno IN(' . $lojasFechadas . '))';

        $carencia = $this->getConfig("carenciaProtesto");

        $Select->addCondition("duedate > " . date("Ymd", (time() - ($carencia * 86400))));

        $Select->addCondition(implode(' OR ', $prazosElojasCondition));
        $filtrosUsados[] = 'Vencimentos anteriores ao prazo de negativação da loja';
        $this->set('labeledFilters', implode('|', $filtrosUsados));

        $Select->setOptions(array(
                'ORDER BY' => 'duedate',
                'DIRECTION' => 'DESC',
                'GROUP BY' => 'no'
        ));

        if ($count !== true) {
            $lista = $Select->paginate();
            $this->set('lista', $lista);
            $this->set('tipos', array(
                    'A',
                    'B',
                    'C',
                    'D'
            ));

            $this->render('crediario.aIncluirSPC');
        }

    }


    /**
     * Tela: Lista contas protestadas e pagas recentemente
     *
     * @param bool $count > Se retorna a lista ou o apenas o total
     *
     * @return string
     */
    public function protestadasPagas($count = false)
    {
        $Select = $this->newSelect();
        $Select->addConditions(array(
                "ParcelasDoCrediario.status = 1",
                "paiddate > :dataPag",
                "duedate < :vencimento"
        ), array(
                ":dataPag" => date("Ymd", (time() - (86400 * 5))),
                ":vencimento" => date("Ymd", (time() - ($this->ParcelasDoCrediario->diasPagamentoRecente * 86400)))
        ));
        $filtrosUsados = array();
        $filtrosUsados[] = "Status: Liquidadas";
        $filtrosUsados[] = "Pagas nos últimos 4 dias";
        $filtrosUsados[] = "Vencidas nos últimos " . $this->ParcelasDoCrediario->diasPagamentoRecente . " dias";

        $this->uses("Lojas");
        $prazos = $this->Lojas->getListaPorPrazoDeNegativacao();
        $prazosElojasCondition = array();
        foreach ($prazos as $k => $v) {
            $vencimento = (time() - (86400 * $k));
            $lojas = $this->Lojas->getIdsPeloPrazoDeNegativacao($k);
            $prazosElojasCondition[] = '(datediff(paiddate, duedate) >= ' . $k . ' AND ParcelasDoCrediario.storeno IN(' . implode(",", $lojas) . '))';
        }

        $prazosElojasCondition[] = ("(datediff(paiddate, duedate) >= 35 AND ParcelasDoCrediario.storeno IN(7,20,25,30,35,40,45,50))");
        $Select->addCondition(implode(" OR ", $prazosElojasCondition));
        $filtrosUsados[] = "Pagas após o prazo de negativação da loja";
        $this->set("labeledFilters", implode("|", $filtrosUsados));

        $Select->setOptions(array(
                "ORDER BY" => "paiddate",
                "DIRECTION" => "ASC",
                "GROUP BY" => "no"
        ));

        if ($count !== true) {
            $this->uses("Clientes");

            $lista = $Select->paginate();

            $this->set("lista", $lista);
            $this->set("tipos", array(

                    "A",
                    "B",
                    "C",
                    "D"
            ));

            $this->render("crediario.aRetirarSPC");
        }

    }


    /**
     * Filtra :)
     *
     * @return ResultSet
     */
    public function filtrar()
    {
        $Select = $this->newSelect();

        if (isset($this->request["formId"]) === false) {
            return $Select->ResultSet;
        }

        $Select->addFields(array(
                "rating AS tipo",
                "cpf_cgc AS cpf",
                "no AS cod_cliente",
                "name AS nome",
                "ParcelasDoCrediario.remarks AS obs",
                "GROUP_CONCAT(CONCAT(ParcelasDoCrediario.storeno, '.', ParcelasDoCrediario.contrno, '-', ParcelasDoCrediario.instno) ORDER BY ParcelasDoCrediario.contrno ASC, ParcelasDoCrediario.instno ASC SEPARATOR '|') AS contas"
        ));

        $Select = $this->addFiltrosBuscaRapida($Select);
        $Select->setOptions(array(

                "ORDER BY" => "ParcelasDoCrediario.contrno, ParcelasDoCrediario.instno",
                "GROUP BY" => "no"
        ));

        $lista = $Select->paginate();

        return $lista;

    }


    /**
     * Retorna a média de atrasos do cliente (em dias)
     *
     * @param int $codCliente
     */
    public function atrasoMedioDoCliente($codCliente)
    {
        $Select = $this->newSelect();
        $Select->setField('if(avg(DATEDIFF(paiddate, duedate)) < 0, ceil(avg(DATEDIFF(paiddate, duedate))), floor(avg(DATEDIFF(paiddate, duedate)))) AS atraso_medio');
        $Select->addCondition('custno = :custno', array(
                ':custno' => $codCliente
        ));

        $mediaAtraso = $Select->listAll();

        return $mediaAtraso->result[0]['atraso_medio'];

    }


    /**
     * Adiciona os filtros da busca rapida
     *
     * @param Select $Select > Objeto do Select
     *
     * @return Select
     */
    public function addFiltrosBuscaRapida($Select)
    {
        if (isset($this->request["cod_cliente"]) === true) {
            $Select->addCondition("no = :cod_cliente", array(

                    ":cod_cliente" => str_replace("_", "", $this->request["cod_cliente"])
            ));
        }

        if (isset($this->request["nome"]) === true) {
            $Select->addCondition("name LIKE :nome", array(

                    ":nome" => $this->request["nome"] . "%"
            ));
        }

        if (isset($this->request["contrato"]) === true) {
            $Select->addCondition("ParcelasDoCrediario.contrno = :contrato", array(

                    ":contrato" => str_replace("_", "", $this->request["contrato"])
            ));
        }

        if (isset($this->request["cpf"]) === true) {
            $Select->addCondition("cpf_cgc = :cpf", array(

                    ":cpf" => $this->request["cpf"]
            ));
        }

        if (isset($this->request["valor1"]) === true) {
            $Select->addCondition("instamt >= :valor1", array(

                    ":valor1" => str_replace(".", "", str_replace(",", "", $this->request["valor1"]))
            ));
        }

        if (isset($this->request["valor2"]) === true) {
            $Select->addCondition("instamt <= :valor2", array(

                    ":valor2" => str_replace(".", "", str_replace(",", "", $this->request["valor2"]))
            ));
        }

        if (isset($this->request["parcela_vencimento_1"]) === true) {
            $Select->addCondition("duedate >= :buscaVencimento1", array(

                    ":buscaVencimento1" => str_replace("-", "", $this->request["parcela_vencimento_1"])
            ));
        }

        if (isset($this->request["parcela_vencimento_2"]) === true) {
            $Select->addCondition("duedate <= :buscaVencimento2", array(

                    ":buscaVencimento2" => str_replace("-", "", $this->request["parcela_vencimento_2"])
            ));
        }

        if (isset($this->request["parcela_pagamento_1"]) === true) {
            $Select->addCondition("paiddate >= :buscaPagamento1", array(

                    ":buscaPagamento1" => str_replace("-", "", $this->request["parcela_pagamento_1"])
            ));
        }

        if (isset($this->request["parcela_pagamento_2"]) === true) {
            $Select->addCondition("paiddate <= :buscaPagamento2", array(

                    ":buscaPagamento2" => str_replace("-", "", $this->request["parcela_pagamento_2"])
            ));
        }

        if (isset($this->request["emp_ids"]) === true) {
            $Select->addCondition("ParcelasDoCrediario.storeno IN(:lojas)", array(

                    ":lojas" => implode(",", $this->request["emp_ids"])
            ));
        }

        if (isset($this->request["tipo"][0]) === true) {
            $Select->addCondition("rating = :filtroTipo", array(

                    ":filtroTipo" => $this->request["tipo"][0]
            ));
        }

        $Select = $this->addFiltrosPorTipoDeBusca($Select);
        $Select = $this->addFiltrosPorPrazo($Select);
        return $Select;

    }


    /**
     * Adiciona os filtros por tipo de busca
     *
     * @param Select $Select > Objeto do Select
     *
     * @return Select
     */
    public function addFiltrosPorTipoDeBusca($Select)
    {
        if (isset($this->request["tipoBusca"][0]) === true) {
            if ($this->request["tipoBusca"][0] === "aCadastrarSCPC") {
                $parcelaVencimento2 = (time() - (86400 * $this->request["prazo_negativacao"][0]));

                $Select->addConditions(array(
                        "ParcelasDoCrediario.status = :status",
                        "name NOT LIKE :name",
                        "ParcelasDoCrediario.remarks NOT LIKE :obs",
                        "rating < :tipo",
                        "duedate <= :vencimento"
                ), array(
                        ":status" => "0",
                        ":name" => "%**",
                        ":tipo" => "3",
                        ":obs" => "COB.INTERNA%",
                        ":vencimento" => date("Ymd", $parcelaVencimento2)
                ));
                $this->request["parcela_status"] = "Em aberto";
                $this->request["sem_restricao_interna"] = true;
                $this->request["tipo"][0] = "0";
                $this->request["tipo"][1] = "1";
                $this->request["tipo"][2] = "2";
                $this->request["sem_cobranca_interna"] = true;
                $this->request["parcela_vencimento_2"] = date("Y-m-d", $parcelaVencimento2);
            } else if ($this->request["tipoBusca"][0] === "aRetirarSCPC") {
                $Select->addConditions(array(
                        "ParcelasDoCrediario.status = :status",
                        "name LIKE :name",
                        "rating = :tipo"
                ), array(
                        ":status" => "1",
                        ":name" => "%**",
                        ":tipo" => "3"
                ));
                $this->request["parcela_status"] = "Liquidadas";
                $this->request["com_restricao_interna"] = true;
                $this->request["tipo"][0] = 3;
            } else if ($this->request["tipoBusca"][0] === "comRestricao") {
                $Select->addConditions(array(
                        "ParcelasDoCrediario.status = :status",
                        "name LIKE :name",
                        "rating = :tipo"
                ), array(
                        ":status" => "0",
                        ":name" => "%**",
                        ":tipo" => "3"
                ));
                $this->request["parcela_status"] = "Em aberto";
                $this->request["com_restricao_interna"] = true;
                $this->request["tipo"][0] = 3;
            } else if ($this->request["tipoBusca"][0] === "pagas") {
                $Select->addConditions(array(
                        "ParcelasDoCrediario.status = :status"
                ), array(
                        ":status" => "1"
                ));
                $this->request["parcela_status"] = "Liquidadas";
            } else if ($this->request["tipoBusca"][0] === "vencidas") {
                $Select->addConditions(array(
                        "ParcelasDoCrediario.status <> :status",
                        "duedate < :vencimento"
                ), array(
                        ":status" => "1",
                        ":vencimento" => date("Ymd")
                ));
                $this->request["parcela_status"] = "Vencidas";
                $this->request["parcela_vencimento_2"] = date("Y-m-d");
            } else if ($this->request["tipoBusca"][0] === "emDia") {
                $Select->addConditions(array(
                        "ParcelasDoCrediario.status <> :status",
                        "duedate >= :vencimento"
                ), array(
                        ":status" => "0",
                        ":vencimento" => date("Ymd")
                ));
                $this->request["parcela_status"] = "Em dia";
                $this->request["parcela_vencimento_1"] = date("Y-m-d");
            }//end if
        }//end if

        return $Select;

    }


    /**
     * Adiciona os filtros por prazo
     *
     * @param Select $Select
     *
     * @return Select
     */
    public function addFiltrosPorPrazo($Select)
    {
        if (isset($this->request["prazo_negativacao"][0]) === true && $this->request["tipoBusca"][0] !== "aRetirarSCPC") {
            $this->uses("Lojas");
            $lojas = $this->Lojas->getIdsPeloPrazoDeNegativacao($this->request["prazo_negativacao"][0]);
            $Select->addCondition("ParcelasDoCrediario.storeno IN(:lojas)", array(

                    ":lojas" => implode(",", $lojas)
            ));

            $this->request["emp_ids"] = $lojas;
        }

        return $Select;

    }


    /**
     * Busca as parcelas
     *
     * @param string $numeroContrato
     * @param string $numeroLoja
     *
     * @return multitype:
     */
    public function getParcelas($numeroContrato, $numeroLoja)
    {
        $Select = $this->newSelect();
        $Select->addFields(array(
                "ParcelasDoCrediario.storeno AS numero_loja",
                "ParcelasDoCrediario.contrno AS numero_contrato",
                "instno AS numero_parcela",
                "cobno AS numero_cobrador",
                "date_format(duedate,'%d/%m/%Y') AS data_vencimento",
                "duedate AS data_vencimento_work",
                "date_format(paiddate,'%d/%m/%Y') AS data_pagamento",
                "paiddate AS data_pagamento_work",
                "FORMAT((instamt/100), 2) AS valor",
                "instamt AS valor_work",
                "paidamt AS amortizado_work",
                "increase_amt AS juros_work",
                "ParcelasDoCrediario.status AS situacao",
                "ParcelasDoCrediario.remarks AS obeservacoes"
        ));
        $Select->addConditions(array(
                "ParcelasDoCrediario.contrno = :numeroContrato",
                "ParcelasDoCrediario.storeno = :numeroLoja"
        ), array(
                ":numeroContrato" => $numeroContrato,
                ":numeroLoja" => $numeroLoja
        ));

        $parcelas = $Select->listAll();
        return $parcelas->getResult();

    }


    /**
     * Pega os dias em atraso
     *
     * @param int $parcela
     *
     * @return number
     */
    public function getDiasEmAtraso($parcela)
    {
        if ($parcela["data_pagamento_work"] < 1) {
            $vencimento = $this->udata($parcela["data_vencimento"]);
            $dif = floor((time() - $vencimento) / 86400);

            return $dif;
        } else {
            return 0;
        }

    }


    /**
     * Pega os dias do pagamento
     *
     * @param int $parcela
     *
     * @return number
     */
    public function getDiasDoPagamento($parcela)
    {
        if ($parcela["data_pagamento_work"] > 0) {
            $pagamento = $this->udata($parcela["data_pagamento"]);
            $dif = floor((time() - $pagamento) / 86400);

            return $dif;
        } else {
            return 0;
        }

    }


    /**
     * Verifica se a conta foi paga recentemente
     *
     * @param int $parcela
     * @param int $diasPagamentoRecente
     *
     * @return boolean
     */
    public function foiPagoRecente($parcela, $diasPagamentoRecente)
    {
        if ($parcela["situacao"] === 1) {
            $pagamento = $this->udata($parcela["data_pagamento"]);
            $dif = floor((time() - $pagamento) / 86400);

            if ($dif <= $diasPagamentoRecente) {
                return true;
            }
        }

        return false;

    }


    /**
     * Converte em unixtime
     *
     * @param string $data
     *
     * @return number
     */
    public function udata($data)
    {
        if (isset($data) === true) {
            $data = explode("/", $data);
            return mktime(null, null, null, $data[1], $data[0], $data[2]);
        }

    }


    public function smsInadimplentes()
    {
        $dataIni = str_replace('-', '', $_POST['dataIni']);
        $dataFim = str_replace('-', '', $_POST['dataFim']);

        $valorIni = (float) str_replace(',', '.', str_replace('.', '', @$_POST['valorIni']));
        $valorFim = (float) str_replace(',', '.', str_replace('.', '', @$_POST['valorFim']));

        $lista = $this->newSelect(array(
                'cache' => true,
                'debug' => true,
                'fields' => array(
                        'Clientes.no',
                        'Clientes.s1 ddd',
                        'Clientes.celular',
                        'Clientes.name nome',
                        'round((sum(instamt)/100), 2) as total'
                ),
                'conditions' => array(
                        'duedate BETWEEN ' . $dataIni . ' AND ' . $dataFim,
                        'ParcelasDoCrediario.status IN (0,2,3,4)',
                        '(ifnull(Funcionarios.status,0) <> 1)',
                        'bitComunicados IN (1,3)',
                ),
                'joins' => array(
                        'Funcionarios' => array(
                                'T' => 'emp',
                                'PK' => 'cpf',
                                'FK' => 'Clientes.cpf_cgc',
                                'type' => 'LEFT'
                        ),
                        'ctmore2' => array(
                                'T' => 'ctmore2',
                                'PK' => 'custno',
                                'FK' => 'Clientes.no'
                        ),
                ),
                'options' => array(
                        'GROUP BY' => 'Clientes.no'
                )
        ))->listAll();

        if (count($lista->result) > 0) {
            header('Content-disposition: attachment; filename=lista_inadimplencia_' . date('Y-m-d') . '.txt');
            header('Content-type: text/plain');

            echo '1' . date('Ymd') . "_Anita                   1.1\r\n";
            echo '2 Crediário ANITA: Olá, $PRINOME$, ' . @$_POST['msg'] . "\r\n";

            $i = 0;
            foreach ($lista->result as $cliente) {
                if ((float) $cliente['total'] >= $valorIni && ((float) $cliente['total'] <= $valorFim || $valorFim === (float) 0)) {
                    $i++;
                    $nomes = explode(' ', $cliente['nome']);
                    $linha = '3 ' . str_pad($cliente['ddd'], 2, '0', STR_PAD_LEFT) . str_pad($cliente['celular'], 8, '0', STR_PAD_LEFT) . $nomes[0] . ' ' . $nomes[1];
                    $codigo = str_pad($cliente['no'], 10, '0', STR_PAD_LEFT);
                    $tamCodigo = strlen($codigo);
                    $tamLinha = strlen($linha);
                    while (($tamLinha + $tamCodigo) < 71) {
                        $linha .= ' ';
                        $tamLinha = strlen($linha);
                    }

                    $linha .= $codigo . "\r\n";
                    echo $linha;
                }
            }

            echo '3 ' . $i;
        } else {
            $this->set('alert', 'Nenhum nome com envios pendentes.');
            return $this->render('sms/index');
        }//end if

    }


    public function registraSmsInadimplentes()
    {
        $filename = $_FILES['retorno']['tmp_name'];
        $handle = fopen($filename, "r");

        $conteudo = fread($handle, filesize($filename));
        $linhas = explode("\n", $conteudo);
        $data = array_shift($linhas);

        $statusTipos = array(
                0 => 'Nao enviado',
                1 => 'Envio concluido com sucesso',
                2 => 'Erro interno',
                3 => 'Telefone invalido',
                5 => 'Conteudo bloqueado',
                6 => 'Telefone na Blacklist',
                9 => 'Mensagem enviada, alterando status final',
                10 => 'Telefone repetido'
        );

        $this->uses('Clientes');
        $retorno = array();
        foreach ($linhas as $linha) {
            $statusRetorno = substr($linha, (strlen($linha) - 1));
            $linha = trim(substr($linha, 0, (strlen($linha) - 1)));
            (substr($linha, 0, 1) === '2') ? $statusLinha = substr($linha, 1, 1) : $statusLinha = substr($linha, 0, 1);
            $ddd = substr($linha, 1, 2);
            $partes = explode(' ', $linha);
            $telefone = substr($partes[0], 3);
            $custno = array_pop($partes);

            if ($statusLinha === '3' && count($partes) > 1) {
                $sql1 = 'SELECT max(rmkno) AS max
                           FROM ctrmk
                          WHERE custno = ' . $custno;
                $max = DB::restore($sql1, array(), 2);

                $sql2 = 'SELECT count(*) AS logHoje
                           FROM ctrmk
                          WHERE custno = ' . $custno . ' AND ctrmktno = 39 AND date = ' . substr($data, 1, 4) . substr($data, 5, 2) . substr($data, 7, 2);
                $hoje = DB::restore($sql2, array(), 2);

                if ((int) $hoje[0]['logHoje'] === 0) {
                    $sql3 = 'INSERT INTO sqldados.ctrmk (custno,
                                               date,
                                               rmkno,
                                               userno,
                                               rmk,
                                               ctrmktno)
                                       VALUES (' . $custno . ',
                                               ' . substr($data, 1, 4) . substr($data, 5, 2) . substr($data, 7, 2) . ',
                                               ' . ((int) $max[0]['max'] + 1) . ',
                                               7,
                                               \'' . $statusRetorno . ' - ENVIO SMS: ' . strtoupper($statusTipos[$statusRetorno]) . '\',
                                               39)';
                    DB::run($sql3, array(), 2);
                }

                $cliente = $this->Clientes->newSelect(array(
                        'conditions' => array(
                                'Clientes.no = ' . $custno
                        ),
                        'fields' => array(
                                'Clientes.s1 ddd',
                                'Clientes.celular'
                        )
                ))->first();
                $cliente['retorno'] = $statusRetorno;
                $cliente['retornoMsg'] = $statusTipos[$statusRetorno];
                $retorno[$custno] = $cliente;
            }//end if
        }//end foreach

        $this->set('retorno', $retorno);
        fclose($handle);

        return $this->render('sms/index');

    }


}
