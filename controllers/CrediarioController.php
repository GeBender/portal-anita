<?php

/**
 * CupcakePHP : Rapid and Tast Development Framework.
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

use Mpdf\Mpdf;

Requirer::file('Core.Controller');

class CrediarioController extends Controller
{
    public $allow = ["Cobrança", "Crediário", "Mesa de crédito", 'stiloacard', 'boleto', 'pix'];

    public function __construct()
    {
        Auth::allowAllPermissions(["Crediário", "Mesa de crédito"]);
        $controller = Cupcake::defineController();
        $action = Cupcake::defineAction($controller);
        // var_dump($controller);

        // var_dump($action);

        // die("..."); 
        if (Cupcake::$action === 'boleto' || Cupcake::$action === 'pix' || Cupcake::$action === 'stiloacard' || Cupcake::$action === 'consultarCliente' || Cupcake::$action === 'consultarFatura' || Cupcake::$action === 'aumentarLimite' || Cupcake::$action === 'baixarFatura') {
            $this->allowToAll = true;
        }

        parent::__construct();
        // $this->restrito();        
    }

    /**
     * Tela: Painel do crediario
     *
     * @see Controller::index()
     *
     * @return string
     */
    public function index()
    {
        $this->uses("AutorizacoesDeCredito");
        $contaNaMesa = $this->AutorizacoesDeCredito->pendentes(true);
        $this->set("contaNaMesa", $contaNaMesa);

        $this->uses("ParcelasDoCrediario");
        $contaProtestaveis = $this->ParcelasDoCrediario->protestaveis(true);
        $this->set("contaProtestaveis", $contaProtestaveis);

        $contaProtestaveisPagas = $this->ParcelasDoCrediario->protestadasPagas(true);
        $this->set("contaProtestaveisPagas", $contaProtestaveisPagas);

        $lista = $this->ParcelasDoCrediario->filtrar();
        $this->set("lista", $lista);

        $this->set("tipos", array(
            "A",
            "B",
            "C",
            "D"
        ));

        $this->set("labeledFilters", $this->getFiltrosUsados());
        $this->render('crediario.index');
    }


    /**
     * Tela: Resuno do cliente
     *
     * @return string
     */
    public function cliente()
    {
        $codCliente = $this->identificaParametro("codCliente", 1);
        $this->hideElements();
        $this->set("dias", $this->Crediario->diasPagamentoRecente);

        $this->uses("Clientes");
        $cliente = $this->Clientes->getCliente($codCliente);
        $cliente["protestavel"] = false;

        $this->uses("Lojas");
        $prazosNegativacao = $this->Lojas->getLojasEPrazosDeNegativacao();

        $this->uses("ParcelasDoCrediario");
        $cliente["crediarios"] = $this->porStatus($codCliente);

        $this->usesPlugin("SPC");
        $cliente["SPC"] = $this->SPC->consultaCPF(757, $cliente["doc_principal"]);
        if ($cliente["SPC"] !== false) {
            $cliente["meusRegistrosSPC"] = $cliente["SPC"]->getRegistrosDoSolicitante();
        }

        $cliente = $this->preparaCrediarios($cliente, $prazosNegativacao);

        $this->set("cliente", $cliente);

        $this->uses("DocumentosDoCliente");
        $docs = $this->DocumentosDoCliente->get($codCliente);
        $this->set("docs", $docs->result);
        $this->set("tipoDocs", $this->DocumentosDoCliente->getTipos());

        $this->render('crediario.cliente');
    }


    /**
     * mocka a consulta ao SPC para anular dependencia
     */
    public function mock()
    {
        $this->set("mock", true);
        $this->SPC->mock();
    }


    /**
     * Prepara dados de crediario antes de serem renderizados
     *
     * @param array $cliente
     * @param array $prazosNegativacao
     *
     * @return array
     */
    public function preparaCrediarios($cliente, $prazosNegativacao)
    {
        foreach ($cliente["crediarios"] as $k => $crediariosPorStatus) {
            foreach ($crediariosPorStatus as $j => $crediario) {
                $cliente["crediarios"][$k][$j]["parcelas"] = $this->ParcelasDoCrediario->getParcelas($crediario["numero_contrato"], $crediario["numero_loja"]);
                $cliente["crediarios"][$k][$j]["totalProtestavel"] = 0;
                $cliente["crediarios"][$k][$j]["totalProtestavelPago"] = 0;
                $cliente["crediarios"][$k][$j]["desatualizadoNoSPC"] = false;
                $cliente["crediarios"][$k][$j]["protestavel"] = false;
                $cliente["crediarios"][$k][$j]["SPC"] = $cliente["SPC"]->getRegistrosDoContrato($crediario["numero_loja"], $crediario["numero_contrato"]);

                foreach ($cliente["crediarios"][$k][$j]["parcelas"] as $y => $parcela) {
                    if (isset($prazosNegativacao[$parcela["numero_loja"]]) === true) {
                        $prazoNegativacao = $prazosNegativacao[$parcela["numero_loja"]];
                    } else {
                        $prazoNegativacao = $prazosNegativacao[10];
                    }

                    $cliente["crediarios"][$k][$j]["parcelas"][$y]["prazo_negativacao"] = $prazoNegativacao;

                    $diasEmAtraso = $this->ParcelasDoCrediario->getDiasEmAtraso($parcela);
                    $cliente["crediarios"][$k][$j]["parcelas"][$y]["dias_em_atraso"] = $diasEmAtraso;
                    if ($diasEmAtraso >= $prazoNegativacao) {
                        $cliente["protestavel"] = true;
                        $cliente["crediarios"][$k][$j]["protestavel"] = true;
                        $cliente["crediarios"][$k][$j]["parecelasProtestaveis"][] = $parcela["numero_parcela"];
                        $cliente["crediarios"][$k][$j]["ultimoVencimento"] = $parcela["data_vencimento"];
                        $cliente["crediarios"][$k][$j]["totalProtestavel"] += $parcela["valor_work"];
                    }

                    if ($this->ParcelasDoCrediario->getDiasDoPagamento($parcela) <= 5 && $parcela["situacao"] === '1') {
                        $cliente["crediarios"][$k][$j]["pagoRecente"] = true;
                        $cliente["crediarios"][$k][$j]["parecelasPagasRecente"][] = $parcela["numero_parcela"];
                    } //end if
                } //end foreach

                if (isset($cliente["crediarios"][$k][$j]["SPC"]) === true) {
                    if ($this->comparaValoresCrediarioSPC($cliente["crediarios"][$k][$j]["totalProtestavel"], $cliente["crediarios"][$k][$j]["SPC"]->getValor()) === false || $cliente["crediarios"][$k][$j]["ultimoVencimento"] !== $cliente["crediarios"][$k][$j]["SPC"]->getDataOcorrencia("d/m/Y")) {
                        $cliente["crediarios"][$k][$j]["desatualizadoNoSPC"] = true;
                    }
                }
            } //end foreach
        } //end foreach

        return $cliente;
    }


    /**
     * Compara os valores dos crediarios
     *
     * @param string $valorCrediario
     * @param string $valorSPC
     *
     * @return boolean
     */
    public function comparaValoresCrediarioSPC($valorCrediario, $valorSPC)
    {
        if ($valorCrediario === str_replace(".", "", str_replace(",", "", $valorSPC))) {
            return true;
        }

        return false;
    }


    /**
     * Retorna os filtros usados
     *
     * @return string
     */
    public function getFiltrosUsados()
    {
        $View = Cupcake::usesHelper("View");

        $filtrosUsados = array();
        if (isset($this->request["emp_ids"]) === true || isset($this->ParcelasDoCrediario->request["emp_ids"]) === true) {
            if (isset($this->request["emp_ids"]) === true) {
                $var = $this->request["emp_ids"];
            } else {
                $var = $this->ParcelasDoCrediario->request["emp_ids"];
            }

            $filtrosUsados[] = "Loja(s): L" . implode(", L", $var);
        }

        if (isset($this->request["cod_cliente"]) === true) {
            $filtrosUsados[] = "Cliente nº: " . $this->request["cod_cliente"];
        }

        if (isset($this->request["nome"]) === true) {
            $filtrosUsados[] = "Nome: " . $this->request["nome"];
        }

        if (isset($this->request["contrato"]) === true) {
            $filtrosUsados[] = "Contrato nº: " . $this->request["contrato"];
        }

        if (isset($this->request["valor1"]) === true) {
            $filtrosUsados[] = "A partir de: R$ " . $this->request["valor1"];
        }

        if (isset($this->request["valor2"]) === true) {
            $filtrosUsados[] = "Até: R$ " . $this->request["valor2"];
        }

        if (isset($this->request["cpf"]) === true) {
            $filtrosUsados[] = "CPF: " . $this->request["cpf"];
        }

        if (isset($this->request["tipo"]) === true || isset($this->ParcelasDoCrediario->request["tipo"]) === true) {
            if (isset($this->request["tipo"]) === true) {
                $var = $this->request["tipo"];
            } else {
                $var = $this->ParcelasDoCrediario->request["tipo"];
            }

            foreach ($var as $k => $v) {
                $var[$k] = Cupcake::$vars["tipos"][$v];
            }

            $filtrosUsados[] = "Tipo(s): " . implode(",", $var);
        }

        if (isset($this->request["parcela_vencimento_1"]) === true) {
            $filtrosUsados[] = "Vencimento a partir de: " . $View->dateToData($this->request["parcela_vencimento_1"], "d/m/Y");
        }

        if (isset($this->request["parcela_vencimento_2"]) === true || isset($this->ParcelasDoCrediario->request["parcela_vencimento_2"]) === true) {
            if (isset($this->request["parcela_vencimento_2"]) === true) {
                $var = $this->request["parcela_vencimento_2"];
            } else {
                $var = $this->ParcelasDoCrediario->request["parcela_vencimento_2"];
            }

            $filtrosUsados[] = "Vencimentos até: " . $View->dateToData($var, "d/m/Y");
        }

        if (isset($this->request["parcela_pagamento_1"]) === true) {
            $filtrosUsados[] = "Pagamentos a partir de: " . $View->dateToData($this->request["parcela_pagamento_1"], "d/m/Y");
        }

        if (isset($this->request["parcela_pagamento_2"]) === true) {
            $filtrosUsados[] = "Pagamentos até: " . $View->dateToData($this->request["parcela_pagamento_2"], "d/m/Y");
        }

        if (isset($this->ParcelasDoCrediario->request["parcela_status"]) === true) {
            $filtrosUsados[] = "Parcelas: " . $this->ParcelasDoCrediario->request["parcela_status"];
        }

        if (isset($this->ParcelasDoCrediario->request["sem_cobranca_interna"]) === true) {
            $filtrosUsados[] = "Parcelas SEM cobrança interna";
        }

        if (isset($this->ParcelasDoCrediario->request["com_restricao_interna"]) === true) {
            $filtrosUsados[] = "Clientes COM restrição interna (**)";
        }

        if (isset($this->ParcelasDoCrediario->request["sem_restricao_interna"]) === true) {
            $filtrosUsados[] = "Clientes SEM restrição interna (**)";
        }

        if (isset($this->ParcelasDoCrediario->request["pago_depois_do_prazo"]) === true) {
            $filtrosUsados[] = 'Pagas após ' . $this->ParcelasDoCrediario->request["pago_depois_do_prazo"] . ' dias do vencimento';
        }

        return implode("|", $filtrosUsados);
    }


    /**
     * Lista filtrando agrupado por status
     *
     * @param int $codCliente
     * @return array
     */
    public function porStatus($codCliente)
    {
        $contratos = $this->doCliente($codCliente);
        $contratosPorStatus = array(
            array(),
            array(),
            array()
        );
        foreach ($contratos as $k => $v) {
            $contratosPorStatus[$v["situacao"]][$v["numero_contrato"]] = $v;
        }

        return $contratosPorStatus;
    }


    /**
     * Seleciona contratos do cliente
     *
     * @param unknown $codCliente
     *
     * @return array
     */
    public function doCliente($codCliente)
    {
        $Select = $this->newSelect();
        $Select->addCondition("custno = :codCliente", array(
            ":codCliente" => $codCliente
        ));
        $crediarios = $Select->listAll();

        return $crediarios->result;
    }


    /**
     * Soma o total em aberto do cliente
     *
     * @param int $codCliente
     * @param int $status
     *
     * @return float
     */
    public function maiorContratoDoCliente($codCliente, $status = false)
    {
        $Select = $this->newSelect();
        $Select->setField('FORMAT(max((cashamt/ 100)), 2) AS maior_contrato');
        $Select->addCondition('custno = :cod_cliente', array(
            ':cod_cliente' => $codCliente
        ));

        if ($status !== false) {
            $Select->addCondition('Crediario.status = :status', array(
                ':status' => $status
            ));
        }

        $abertos = $Select->listAll();
        return $abertos->result[0]["maior_contrato"];
    }


    /**
     * total de contratos
     *
     * @param int $codCliente
     * @param int $status
     *
     * @return int
     */
    public function totalContratosDoCliente($codCliente, $status = false)
    {
        $Select = $this->newSelect();
        $Select->setField('COUNT(CONCAT(Crediario.storeno, Crediario.contrno)) AS total_contratos');
        $Select->addCondition('custno = :cod_cliente', array(
            ':cod_cliente' => $codCliente
        ));

        if ($status !== false) {
            $Select->addCondition('Crediario.status = :status', array(
                ':status' => $status
            ));
        } else {
            $Select->addCondition('Crediario.status <> :status', array(
                ':status' => 2
            ));
        }

        $abertos = $Select->listAll();
        return $abertos->result[0]["total_contratos"];
    }


    public function consultarCartao()
    {
        if (isset($this->request['cpf']) === true) {
            $cpf = $this->request['cpf'];
            if (!is_string($cpf) || !preg_match('/^[0-9.\-\s]+$/', $cpf)) {
                $this->set('erroConsulta', 'Informe um CPF com 11 digitos.');
            } else {
                $this->set('cpf', $cpf);
                $cpfNumerico = preg_replace('/\D/', '', $cpf);
                if (strlen($cpfNumerico) !== 11) {
                    $this->set('erroConsulta', 'Informe um CPF com 11 digitos.');
                } else {
                    try {
                        $ErCardAPI = Cupcake::usesPlugin('ErCardAPI');
                        $cliente = $ErCardAPI->consultaClienteCompletoCpf($cpfNumerico);
                        if ($cliente !== false) {
                            $this->set('cliente', $cliente);
                        } elseif ($ErCardAPI->strMensagem !== null) {
                            $this->set('erroConsulta', 'Nao foi possivel consultar a ErCard. Tente novamente.');
                        } else {
                            $this->set('naoEncontrado', true);
                        }
                    } catch (\GuzzleHttp\Exception\TransferException $e) {
                        error_log('Falha de comunicacao com a ErCard: ' . get_class($e));
                        $this->set('erroConsulta', 'Nao foi possivel consultar a ErCard. Tente novamente.');
                    }
                }
            }
        }

        return $this->render('crediario.consultarCartao');
    }


    /**
     * Renderiza tela com o form para a busca de um cliente
     * e se postado um CPF retorna com as pendÃ¯Â¿Â½ncias do cliente, se houver
     */
    public function consultarCliente()
    {
        Auth::allowAllPermissions(["Crediário", "Mesa de crédito"]);
        if (isset($this->request['cpf']) === true) {
            $this->uses('Clientes');
            $cliente = $this->Clientes->getCliente($this->request['cpf'], 'cpf_cgc');

            if ($cliente !== false) {
                $this->uses('PendenciasTipo');
                $pendenciasTipo = $this->PendenciasTipo->getAll();

                $pendencias = array();
                foreach ($pendenciasTipo as $k => $pendenciaTipo) {
                    $functionName = 'checkPendencia' . $pendenciaTipo['pendno'];
                    $pendencia = $this->PendenciasTipo->$functionName($cliente);
                    if (is_array($pendencia)) {
                        $pendencias[] = $pendencia;
                    }
                }

                $pendencia = $this->PendenciasTipo->checkPendenciaFotos($cliente);
                if ($pendencia !== false) {
                    $pendencias[] = $pendencia;
                }

                $this->set('cliente', $cliente);
                $this->set('pendencias', $pendencias);

                $this->uses("DocumentosDoCliente");
                $docs = $this->DocumentosDoCliente->get($cliente['numero_cliente']);

                $foto = null;
                foreach ($docs->result as $doc) {
                    if ($doc['tipo'] === 'foto') {
                        $foto = $doc['imagem'];
                        break;
                    }
                }

                $this->set('foto', $foto);
                $this->set("docs", $docs->result);
                $this->set("tipoDocs", $this->DocumentosDoCliente->getTipos());

                $this->set(
                    'sexo',
                    [
                        -1 => 'Não informado',
                        0 => "Feminino",
                        1 => "Masculino"
                    ]
                );

                return $this->render('crediario.clienteCrediario');
            } else {
                $this->set('naoEncontrado', true);
            } //end if

            $this->set('cpf', $this->request['cpf']);
        } //end if

        return $this->render('crediario.consultarCliente');
    }

    public function stiloacard()
    {
        $this->allowToAll = true;
        Cupcake::$layout = "stiloacard";
        return $this->render('crediario.stiloacard.index');
    }

    public function boleto()
    {
        $this->allowToAll = true;
        Cupcake::$layout = "stiloacard";

        $cpf = (isset($_POST["cpf"])) ? $_POST["cpf"] : $_GET["cpf"];
        $clean_cpf = str_replace('-', '', str_replace('.', '', $cpf));
        // dbg($clean_cpf, true);
        $CardAPI = Cupcake::usesPlugin('CardAPI');
        $cliente = $CardAPI->consultaClienteCompletoCpf($clean_cpf);
        // dbg($cliente);
        // $baseClient = $CardAPI->consultaClienteCpf($clean_cpf);
        // var_dump($baseClient);
        // die('!!!');

        if ($cliente) {
            $card = $CardAPI->consultaClienteId($cliente->idConta);
            // dbg($card);
            $this->set('card', $card);

            $fatura = $CardAPI->consultarBoleto($cliente->idConta, $cliente->faturaFechada->id);
            // dbg($fatura);
            $pagamentoParcial = ((float) $cliente->faturaFechada->somaPagamentos > 0 && (float) $cliente->faturaFechada->somaPagamentos < (float) $cliente->faturaFechada->valorTotal) ? true : false;
            $quitada = ((float) $cliente->faturaFechada->somaPagamentos >= (float) $cliente->faturaFechada->valorTotal) ? true : false;

            $vencimento = $cliente->faturaFechada->dataVencimento;
            $dataLimite = strtotime($vencimento . ' + 18 days');
            $pertoDoVencimento = ($dataLimite < time()) ? true : false;

            $this->set('pagamentoParcial', $pagamentoParcial);
            $this->set('quitada', $quitada);
            $this->set('pertoDoVencimento', $pertoDoVencimento);
            $this->set('cliente', $cliente);
            $this->set('fatura', $fatura);
            return $this->render('crediario.stiloacard.boleto');
        } else {
            return $this->render('crediario.stiloacard.retorno');
        }
    }

    public function pix()
    {
        $this->allowToAll = true;
        Cupcake::$layout = "stiloacard";

        $cpf = (isset($_POST["cpf"])) ? $_POST["cpf"] : $_GET["cpf"];
        $clean_cpf = str_replace('-', '', str_replace('.', '', $cpf));
        
        $ErCardAPI = Cupcake::usesPlugin('ErCardAPI');
        $cliente = $ErCardAPI->consultaClienteCompletoCpf($clean_cpf);
        
        // dbg('<pre>' . htmlspecialchars(json_encode($cliente, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8') . '</pre>');
        if ($cliente) {
            $fatura = $ErCardAPI->consultarFatura($cliente->strProduto, $cliente->lngCartao, $cliente->objUltimaFatura->lngFatura, abs($cliente->objUltimaFatura->dblSaldoDevedor));

            $vencimento = $cliente->objUltimaFatura->datDataVencimento;
            $dataLimite = strtotime($vencimento . ' + 18 days');
            $pertoDoVencimento = ($dataLimite < time()) ? true : false;

            $this->set('pertoDoVencimento', $pertoDoVencimento);
            $this->set('cliente', $cliente);
            $this->set('fatura', $fatura);
            $this->set('strMensagem', $ErCardAPI->strMensagem);
            return $this->render('crediario.stiloacard.pix');
        } else {
            $this->set('strMensagem', $ErCardAPI->strMensagem);
            return $this->render('crediario.stiloacard.retorno');
        }
    }

    // public function aumentarLimite() {
    //     Auth::allowAllPermissions(["Crediário", "Mesa de crédito"]);
    //     if (isset($this->request['cpf']) === true) {
    //         $API = Cupcake::usesPlugin('FiabiliteAPI');
    //         $client = $API->consultaClienteCpf(str_replace('-', '', str_replace('.', '', $this->request['cpf'])));
    //         // var_dump($client); //die('!!!');
    //         $id = $client->id_conta;
    //         // var_dump('id: ', $id);
    //         if($id) {
    //             $limite = $API->alteraLimite($id);
    //         }
    //         // var_dump($limite);
    //         $this->set('nome', ($client) ? $client->nome : "");
    //         $this->set('cartao', ($client) ? $client->numero_cartao : "");

    //         $this->set('resultado', ($limite) ? $limite->resultado : "Cliente não encontrado");
    //         $this->set('mensagem', ($limite) ? $limite->mensagem : "Confira o CPF ou tente outro cliente");
    //         $this->set('regra', ($limite) ? $limite->regraNaoAplicada : "Este CPF não consta na base de dados");

    //         $this->set('percentual', ($limite->percentualAumento) ? $limite->percentualAumento : false);
    //         $this->set('novo', ($limite->novoLimite) ? $limite->novoLimite : false);
    //     } 
    //     return $this->render('crediario.aumentarLimite');
    // }

    public function baixarFatura()
    {
        $CardAPI = Cupcake::usesPlugin('CardAPI');
        $pdf = $CardAPI->faturaPDF(Cupcake::$params[0]);

        header("Content-type:application/pdf");
        header("Content-Disposition:attachment;filename=" . Cupcake::$params[0] . ".pdf");

        echo $pdf;
        die;
    }

    public function consultarFatura()
    {
        Auth::allowAllPermissions(["Crediário", "Mesa de crédito"]);
        if (isset($this->request['cpf']) === true) {
            $CardAPI = Cupcake::usesPlugin('CardAPI');
            $client = $CardAPI->consultaClienteCpf(str_replace('-', '', str_replace('.', '', $this->request['cpf'])));
            if ($client) {
                $card = $CardAPI->consultaClienteId($client->idCliente);
                $this->set('card', $card);

                $this->set('cardNumber', $card->cartao);

                $truncado = substr($card->cartao, 0, 4) . '.XXXX.XXXX.' . substr($card->cartao, 12);
                $this->set('truncado', $truncado);

                $vencimento = explode('-', $card->faturaFechada->dataVencimento);
                $vencimento = $vencimento[2] . '/' . $vencimento[1] . '/' . $vencimento[0];

                $vencimento2 = explode('-', $card->faturaFutura->dataVencimento);
                $vencimento2 = $vencimento2[2] . '/' . $vencimento2[1] . '/' . $vencimento2[0];

                $this->set('vencimento', $vencimento);
                $this->set('fatura', number_format($card->faturaFechada->valorTotal, 2, ',', '.'));
                $this->set('faturaId', $card->faturaFechada->id);
                $this->set('minimo', number_format($card->faturaFechada->valorPagamentoMinimo, 2, ',', '.'));
                $this->set('limite', number_format($card->extratoClienteResponse->limite, 2, ',', '.'));
                $this->set('limiteExtraTotal', number_format($card->extratoClienteResponse->limiteExtraTotal, 2, ',', '.'));
                $this->set('devedorTotal', number_format($card->extratoClienteResponse->devedorTotal, 2, ',', '.'));
                $this->set('limiteDisponivel', ($card->extratoClienteResponse->limiteExtraTotal - $card->extratoClienteResponse->devedorTotal));
                $this->set('fatura2', number_format($card->faturaFutura->valorTotal, 2, ',', '.'));
                $this->set('pagamentos', number_format($card->faturaFechada->somaPagamentos, 2, ',', '.'));
                $this->set('vencimento2', $vencimento2);
                $this->set('disponivel', number_format($card->extratoClienteResponse->saldoDisponivel, 2, ',', '.'));
            }

            if (isset($this->request['pdf']) && $client) {
                Cupcake::$layout = "pdf";
                $content = $this->render('crediario.clienteFaturaPDF', true);

                ini_set('display_errors', false);
                ini_set('error_logging', false);
                error_reporting(0);
                ini_set("pcre.backtrack_limit", "10000000");

                $mpdf = new Mpdf(['format' => [80, 169]]);
                $mpdf->useSubstitutions = false;
                $mpdf->simpleTables = true;
                $mpdf->WriteHTML($content);
                $filename = 'faturaCartao.pdf';
                $mpdf->Output($filename, 'I');

                //die;
                //echo $content;
                //$mpdf = new Mpdf('', 'A4', 9, 'Calibri', 5, 5, 6, 6, 9, 9, 'P');
                //var_dump($mpdf);
                //var_dump('$mpdf');

                //$mpdf->useSubstitutions=false;
                //$mpdf->simpleTables = true;
                //$mpdf->WriteHTML($content);

                //$filename = 'faturaCartao.pdf';
                //$mpdf->Output($filename, 'I');

                exit;
            } else {
                // $this->debugPrint();
                return $this->render('crediario.clienteFatura');
            }
        } else {
            return $this->render('crediario.consultarFatura');
        }
    }
}
