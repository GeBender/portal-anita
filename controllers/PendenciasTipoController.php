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
Requirer::file('Core.Controller');

class PendenciasTipoController extends Controller
{

    public $allow = array(
            'Cobrança',
            'Crediário'
    );


    /**
     * Traz todos os tipos de pendência
     */
    public function getAll()
    {
        $pendenciasTipo = $this->newSelect(array())->listAll();
        return $pendenciasTipo->result;

    }


    /**
     * Verifica se o cliente tem a pendência 1: Parcelas vencidas
     *
     * @param array $cliente
     */
    public function checkPendencia1($cliente)
    {
        $result = array(
                'pendencia' => 'Parcelas vencidas'
        );
        $this->uses("ParcelasDoCrediario");
        $vencidos = $this->ParcelasDoCrediario->valoresVencidosDoCliente($cliente['numero_cliente']);
        if ($vencidos['valor_vencido'] !== null) {
            $result['detalhes'] = '<b>' . $vencidos['parcelas'] . '</b> parcelas totalizando <b>R$ ' . number_format($vencidos['valor_vencido'], 2, ',', '.') . '</b>';
            $result['acao'] = 'Quitar todas as parecelas vencidas.';
            $result['label'] = 'info';

            return $result;
        }

        return false;

    }


    /**
     * Verifica se o cliente tem a pendência 2: Cliente tipo D
     *
     * @param int $cli
     */
    public function checkPendencia2($cli)
    {
        $Cliente = new ClientesModel();
        if ($Cliente->getTipo($cli['tipo_cliente']) === 'D') {
            return array(
                    'pendencia' => 'Cliente tipo D',
                    'detalhes' => false,
                    'acao' => 'Resolver outras pendências para trocar o tipo no Saci',
                    'label' => 'important'
            );
        }

        return false;

    }


    /**
     * Verifica se o cliente tem a pendência 3: Consulta SPC
     *
     * @param int $cli
     */
    public function checkPendencia3($cli)
    {
        $prazo = 3;
        $uprazo = (3 * 30 * 86400);

        $spc = $this->newSelect(array(
                'clear' => true,
                'table' => 'cdl',
                'fields' => array(
                        'date',
                        'time'
                ),
                'conditions' => array(
                        'custno = ' . $cli['numero_cliente']
                ),
                'options' => array(
                        'ORDER BY' => 'date DESC, time',
                        'DIRECTION' => 'DESC'
                )
        ))->first();
        $uConsulta = mktime(null, null, null, substr($spc['date'], 4, 2), substr($spc['date'], 6, 2), substr($spc['date'], 0, 4));
        $dif = (time() - $uConsulta);

        if ($dif > $uprazo) {
            return array(
                    'pendencia' => 'Consulta SPC',
                    'detalhes' => 'Mais de ' . $prazo . ' meses sem consultar o SPC',
                    'acao' => 'No Saci, faça a consulta ao SPC',
                    'label' => 'success'
            );
        }

        return false;

    }


    /**
     * Verifica se o cliente tem a pendência 4: Cadastro incompleto
     *
     * @param int $cli
     */
    public function checkPendencia4($cli)
    {
        if ($cli['telefones'] === '0         0         0' || $cli['nome_da_mae'] === '' || $cli['rg'] === '' || $cli['endereco'] === '') {
            return array(
                    'pendencia' => 'Cadastro incompleto',
                    'detalhes' => 'Campos obrigatórios em branco.',
                    'acao' => 'Revise os seguintes campos: Nome, CPF, RG, nome da mãe, endereço, telefones e dados profissionais.',
                    'label' => 'success'
            );
        }

        return false;

    }


    /**
     * Verifica se o cliente tem a pendência 5: Dias máximo de atraso
     *
     * @param int $cli
     */
    public function checkPendencia5($cli)
    {
        $limite = 120;

        $this->uses('ParcelasDoCrediario');
        $atrasoMaximo = $this->ParcelasDoCrediario->maiorAtrasoDoCliente($cli['numero_cliente']);
        if ($atrasoMaximo > $limite) {
            return array(
                    'pendencia' => 'Dias máximo de atraso',
                    'detalhes' => 'O cliente já atrasou mais de ' . $limite . ' dias.',
                    'acao' => 'Consulte a mesa de crédito para decisão.',
                    'label' => 'important'
            );
        }

        return false;

    }


    /**
     * Verifica se o cliente tem a pendência 6: Menor de idade
     *
     * @param int $cli
     */
    public function checkPendencia6($cli)
    {
        $Cliente = new ClientesModel();
        $idade = $Cliente->getIdade($cli['data_nascimento'], date('d/m/Y'));
        if ($idade < 18 && $idade > 0) {
            return array(
                    'pendencia' => 'Menor de idade',
                    'detalhes' => '',
                    'acao' => 'Solicite que pais ou responsáveis legais façam o cadastro / compra.',
                    'label' => 'info'
            );
        }

        return false;

    }


    /**
     * Verifica se o cliente tem a pendência 7: Cheque devolvido
     *
     * @param int $cli
     */
    public function checkPendencia7($cli)
    {
        $this->uses('Clientes');
        $chequesPreDatado = $this->Clientes->getChildren('ChequesPreDatado', $cli['numero_cliente']);
        $ChequesPreDatado = new ChequesPreDatadoModel();

        $devolvidosPagos = $ChequesPreDatado->contaDevolvidosPagos($chequesPreDatado);
        $emCobranca = $ChequesPreDatado->contaEmCobranca($chequesPreDatado);

        if ($devolvidosPagos > 0 || $emCobranca > 0) {
            return array(
                    'pendencia' => 'Cheque devolvido',
                    'detalhes' => 'O cliente tem histórico de cheque devolvido.',
                    'acao' => 'Consulte a mesa de crédito para decisão.',
                    'label' => 'important'
            );
        }

        return false;

    }


    /**
     * Verifica se o cliente tem a pendência 8: Funcionário novato
     *
     * @param int $cli
     */
    public function checkPendencia8($cli)
    {
        $prazo = 3;
        $uPrazo = ($prazo * 30 * 86400);

        $func = $this->newSelect(array(
                'clear' => true,
                'table' => 'emp',
                'fields' => array(
                        'dateAdmissao'
                ),
                'conditions' => array(
                        'cpf = \'' . $cli['cpf'] . '\''
                ),
                'options' => array(
                        'ORDER BY' => 'dateAdmissao',
                        'DIRECTION' => 'DESC'
                )
        ))->first();

        if ($func !== false) {
            $uAdmissao = mktime(null, null, null, substr($func['dateAdmissao'], 4, 2), substr($func['dateAdmissao'], 6, 2), substr($func['dateAdmissao'], 0, 4));

            $dif = (time() - $uAdmissao);
            if ($dif < $uPrazo) {
                return array(
                        'pendencia' => 'Funcionário em experiência',
                        'detalhes' => 'Funcionário só pode fazer crediário após ' . $prazo . ' meses de casa.',
                        'acao' => 'Tente outra forma de pagamento ou solicite que aguarde o término da experência.',
                        'label' => 'important'
                );
            }
        }

        return false;

    }


    /**
     * Verifica se o cliente tem a pendência 9: Atualização de cadastro
     *
     * @param int $cli
     */
    public function checkPendencia9($cli)
    {
        $prazo = 3;
        $uPrazo = ($prazo * 30 * 86400);

        $uAtualizacao = mktime(null, null, null, substr($cli['data_atualizacao'], 4, 2), substr($cli['data_atualizacao'], 6, 2), substr($cli['data_atualizacao'], 0, 4));

        $dif = (time() - $uAtualizacao);
        if ($dif > $uPrazo) {
            return array(
                    'pendencia' => 'Atualização de cadastro',
                    'detalhes' => 'Cadastro do cliente sem atualização há mais de ' . $prazo . ' meses.',
                    'acao' => 'Atualize o cadastro do cliente: Endereço, telefones, etc.',
                    'label' => 'success'
            );
        }

        return false;

    }


    /**
     * Verifica se o cliente tem a pendência 10: Renegociação em aberto
     *
     * @param int $cli
     */
    public function checkPendencia10($cli)
    {
        $this->uses('Crediario');
        $novacao = $this->Crediario->newSelect(array(
                'conditions' => array(
                        'custno = ' . $cli['numero_cliente'],
                        'status = 0',
                        'Crediario.bits2 = 1'
                )
        ))->first();
        if ($novacao !== false) {
            return array(
                    'pendencia' => 'Renegociação em aberto',
                    'detalhes' => '',
                    'acao' => 'O cliente deve quitar a renegociação.',
                    'label' => 'info'
            );
        }

        return false;

    }


    public function checkPendencia14()
    {
        return true;

    }

    public function checkPendencia15()
    {
        return true;

    }

    public function checkPendencia16()
    {
        return true;

    }

    public function checkPendencia17()
    {
        return true;

    }

    public function checkPendencia18()
    {
        return true;

    }

    public function checkPendencia19()
    {
        return true;

    }

    public function checkPendencia20()
    {
        return true;

    }


    /**
     * Verifica se o cliente tem a pendência 11: Sem limite de crédito
     *
     * @param int $cli
     */
    public function checkPendencia11($cli)
    {
        $this->uses('ParcelasDoCrediario');
        $Cliente = new ClientesModel();
        $limiteUtilizado = $this->ParcelasDoCrediario->limiteUtilizadoDoCliente($cli['numero_cliente']);

        $limite = $Cliente->getLimiteDisponivel($cli["limite"], $limiteUtilizado);
        $saldo = ($limite - @str_replace(',', '.', str_replace('.', '', $_GET['valor'])));

        if ($saldo < 0) {
            return array(
                    'pendencia' => 'Sem limite de crédito',
                    'detalhes' => 'Limite aprovado: <b> R$ ' . number_format($cli["limite"], 2, ',', '.') . '</b>, utilizado: <b>' . number_format($limiteUtilizado, 2, ',', '.') . '</b>, Disponível: <b>' . number_format($limite, 2, ',', '.') . '</b>',
                    'acao' => 'Revise a renda ou envie à mesa de crédito.',
                    'label' => 'important'
            );
        }

        return false;

    }


    /**
     * Verifica se o cliente tem a pendência 12: CPF / CNPJ incorretos
     *
     * @param int $cli
     */
    public function checkPendencia12($cli)
    {
        if ($this->validaCPF($cli['cpf']) === false) {
            return array(
                    'pendencia' => 'CPF inválido',
                    'detalhes' => '',
                    'acao' => 'Solicite à mesa de crédito que corrija o CPF.',
                    'label' => 'important'
            );
        }

        return false;

    }


    /**
     * Verifica se o cliente tem a pendência 13: SPC restrição
     *
     * @param int $cli
     */
    public function checkPendencia13($cli)
    {
        $spc = $this->newSelect(array(
                'clear' => true,
                'table' => 'cdlresp',
                'fields' => array(
                        'date',
                        'time'
                ),
                'conditions' => array(
                        'auxlong1 = ' . $cli['numero_cliente']
                ),
                'options' => array(
                        'ORDER BY' => 'date DESC, time',
                        'DIRECTION' => 'DESC'
                )
        ))->first();

        $detalhes = array();
        if (isset($spc['date']) === true) {
            $ocorrencias = $this->newSelect(array(
                    'clear' => true,
                    'table' => 'cdlresp',
                    'fields' => array(
                            'texto'
                    ),
                    'conditions' => array(
                            'auxlong1 = ' . $cli['numero_cliente'],
                            'date = ' . $spc['date'],
                            'time = ' . $spc['time'],
                            'texto LIKE \'%ocorrencia%\' '
                    ),
                    'options' => array(
                            'ORDER BY' => 'seqno',
                            'DIRECTION' => 'ASC'
                    )
            ))->listAll();

            foreach ($ocorrencias->result as $ocorrencia) {
                if ($ocorrencia['texto'] !== null) {
                    $detalhes[] = ucwords(strtolower($ocorrencia['texto']));
                }
            }
        }//end if

        if (count($detalhes) > 0) {
            return array(
                    'pendencia' => 'Restrição no SPC',
                    'detalhes' => implode(', ', $detalhes),
                    'acao' => 'O cliente precisa retirar as restrições no SPC.',
                    'label' => 'important'
            );
        }

        return false;

    }


    /**
     * Verifica se o cliente tem fotos pendentes (documentos)
     *
     * @param int $cli
     */
    public function checkPendenciaFotos($cli)
    {
        $this->uses('DocumentosDoCliente');
        $docs = $this->DocumentosDoCliente->get($cli['numero_cliente']);

        $necessarios = array(
                'rg_frente' => false,
                'conprovante_residencia' => false,
                'comprovante_renda' => false
        );

        $necessariosEncontrados = array();
        foreach ($docs->result as $doc) {
            foreach ($necessarios as $k => $necessario) {
                if ($k === $doc['tipo']) {
                    $necessarios[$k] = true;
                    break;
                }
            }
        }

        if (in_array(false, $necessarios) === true) {
            $returnPend = array();
            foreach ($necessarios as $k => $necessario) {
                if ($necessario === false) {
                    $returnPend[] = $this->DocumentosDoCliente->DocumentosDoCliente->tipos[$k];
                }
            }

            return array(
                    'pendencia' => 'Documentos faltando',
                    'detalhes' => implode(', ', $returnPend),
                    'acao' => '<a href="'.Cupcake::url().'clientes/captura-documento/'.$cli['numero_cliente'].'/" class="pop-nav btn btn-small btn-success"><i class="icon icon-white icon-contacts"></i> Enviar documentos</a>',
                    'label' => 'info'
            );
        }

        return false;

    }


    /**
     * Verifica se dado CPF é válido
     *
     * @param string $cpf
     * @return boolean
     */
    public function validaCPF($cpf)
    {
        $cpf = str_replace('.', '', str_replace('-', '', $cpf));
        $cpf = str_pad($cpf, 11, '0', STR_PAD_LEFT);

        if (empty($cpf) === true) {
            return false;
        }

        if (strlen($cpf) !== 11) {
            return false;
        } else if ($cpf === '00000000000' || $cpf === '11111111111' || $cpf === '22222222222' || $cpf === '33333333333' || $cpf === '44444444444' || $cpf === '55555555555' || $cpf === '66666666666' || $cpf === '77777777777' || $cpf === '88888888888' || $cpf === '99999999999') {
            return false;
        } else {
            for ($t = 9; $t < 11; $t++) {
                for ($d = 0, $c = 0; $c < $t; $c++) {
                    $d += ($cpf{$c} * (($t + 1) - $c));
                }

                $d = (((10 * $d) % 11) % 10);
                if ($cpf{$c} !== $d . '') {
                    return false;
                }
            }

            return true;
        }//end if

    }


}
