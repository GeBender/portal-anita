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

Requirer::file('Core.FbitsAPI');
Requirer::file('Core.AllinAPI');
Requirer::file('Core.Controller');
Requirer::file('DAO.SettingsDAO');
Requirer::file('model.Fbits.FbitsUserUpdater');
Requirer::file('helpers.AllinHelper');

class ClientesController extends Controller
{

    public $allowToAll = true;


    /**
     * Torna o controller restrito
     */
/*    public function __construct()
    {
        parent::__construct();
        $this->restrito();

    }
*/
    public function syncNewsletterClients() {
        $AllinAPI = new AllinAPI();
        $token = $AllinAPI->getToken();

        $this->uses('Settings');
        $settings = new SettingsDAO();
        $lastSync = $settings->get('last_newsletter_sync');

        $FbitsAPI = new FbitsAPI();
        $page = 1;
        $newNews = [0 => true];
        $toInsert = [];

        $AllinHelper = new AllinHelper();
        while (count($newNews) > 0) {
            $newNews = $FbitsAPI->getUsuariosNewsletter($page, $lastSync);
            foreach ($newNews as $new) {
                $json = $AllinHelper->getClientJson($new->nome, $new->email, $new->sexo, $new->dataCadastro, $new->dataAtualizacao);
            }
            
            $toInsert = array_merge($toInsert, $newNews);
            $page++;
        }
        // var_dump($toInsert);

        // Loop nos clientes
            // Completa dados (dados de compra, ticket, etc)
        //

        // Envia para AllIn
        // Atualiza settting de last sync
        var_dump($lastSync);

        // * * *  Todo: Cron  * * * \\
    }

    public function exportNewsletter() {
        set_time_limit(0);
        Cupcake::$layout = 'blank';
        header("Pragma: public");
        header("Expires: 0");
        header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
        header("Cache-Control: public");
        header("Content-Description: File Transfer");
        
        header('Content-type: application/octet-stream');

        $nome_arquivo = "all-newsletter-clients-".date('Y-m-d_H-i').".csv";
        header('Content-Disposition: attachment; filename="'.$nome_arquivo.'"; Content-Transfer-Encoding: binary');

        try {
            $echoAndFlush = true;
            $Updater = new FbitsUserUpdater($echoAndFlush);
            $Updater->log('newsletter');

            $users = 1;
            $i = (isset($_GET['page']) === true) ? $_GET['page'] : 1;
            while($users > 0) {
                $FbitsAPI = new FbitsApi();
                $fbitsUsers = $Updater->listFbitsUsuariosNewsletter($i, $FbitsAPI);

                $users = count($fbitsUsers);
                if ($users === 0) {
                    break;
                }
                
                foreach ($fbitsUsers as $user) {
                    $Updater->echoAndFlush(strtolower($user->email).';'.$user->nome.';'.$user->sexo.';'.substr($user->dataCadastro,0,10).';'.substr($user->dataAtualizacao,0,10));
                }
                $i++;
            }
        } catch (Exception $e) {
            $Updater->echoAndFlush($e->getMessage());
        }
        die();
    }

    /**
     * Busca um cliente
     *
     * @param int $cod
     * @param string $chave
     *
     * @return array
     */
    public function getCliente($cod, $chave='no')
    {
        $Select = $this->newSelect();
        $Select->addFields(array(
                "Clientes.add1 AS endereco",
                "Clientes.nei1 AS bairro",
                "Clientes.City1 AS cidade",
                "Clientes.state1 AS estado",
                "Clientes.rating AS tipo",
                "Clientes.cpf_cgc AS doc_principal",
                "Clientes.email",
                "Clientes.sex AS sexo",
                "Clientes.homepage AS site",
                "(Clientes.crlimit/100) AS limite",
                "date_format(Clientes.dtcrlimit,'%d/%m/%Y') AS data_limite",
                "date_format(Clientes.sincedt,'%d/%m/%Y') AS data_cliente",
                'Clientes.tel AS telefones',
                'Clientes.ddd AS ddds',
                "Clientes.tel_remarks AS tel_obs",
                'Clientes.celular',
                "Clientes.addComplemento AS complemento_endereco",
                "MID(Clientes.zip,1,8) AS cep",
                "date_format(Clientes.birthday,'%d/%m/%Y') AS data_nascimento",
                "Clientes.id_sname AS rg",
                "Clientes.brthplace_insc AS naturalidade",
                "Clientes.citzen_junta AS nacionalidade",
                "Clientes.mother_contact AS nome_da_mae",
                "Clientes.father AS nome_do_pai",
                "Clientes.spouseno AS codigo_conjuge",
                "Clientes.mar_status AS estado_civil",
                'Clientes.owner AS casa_propria',
                'Clientes.rent/100 AS valor_aluguel',
                'Clientes.employer_part2 AS empresa',
                'DATE_FORMAT(Clientes.admiss_chp11dt, \'%d/%m/%Y\') AS data_admissao',
                'Clientes.pos_part3 AS cargo',
                'Clientes.ddd4 AS ddd_prof',
                'Clientes.tel4 AS telefone_prof',
                'Clientes.lastchangedt AS data_atualizacao'
        ));

        $Select->addCondition('Clientes.'.$chave.' = :chave', array(
                ":chave" => $cod
        ));
        $cliente = $Select->run();

        (isset($cliente->result[0]) === true) ? $clientResult = $cliente->result[0] : $clientResult = false;
        return $clientResult;

    }


    /**
     * Traz todos os dados do cliente com autorizações pendentes
     * para análise na mesa de crédito.
     */
    public function mesa()
    {
        $codCliente = $this->identificaParametro("codCliente", 1);
        $cliente = $this->getCliente($codCliente);
        $this->set("cliente", $cliente);

        $referencias = $this->getChildren('ClienteReferencias', $cliente['numero_cliente']);
        $this->set('referencias', $referencias);

        $chequesAvista = $this->getChildren('ChequesAvista', $cliente['numero_cliente']);
        $this->set('chequesAvista', $chequesAvista);

        $chequesPreDatado = $this->getChildren('ChequesPreDatado', $cliente['numero_cliente']);
        $this->set('chequesPreDatado', $chequesPreDatado);

        $observacoes = $this->getChildren('ClienteObservacoes', $cliente['numero_cliente']);
        $this->set('observacoes', $observacoes);

        $conjuge = $this->getRendaConjuge($cliente['numero_cliente'], $cliente['codigo_conjuge']);
        $this->set('conjuge', $conjuge);

        $this->uses("AutorizacoesDeCredito");
        $pendencias = $this->AutorizacoesDeCredito->doCliente();
        $this->set("pendencias", $pendencias);

        $SPC = Cupcake::usesPlugin('SPC');
        $spcCliente = $SPC->consultaCPF(757, $cliente["cpf"])->getRegistros();
        $this->set('spc', $spcCliente);

        $this->uses("ParcelasDoCrediario");
        $this->set("limiteUtilizado", $this->ParcelasDoCrediario->limiteUtilizadoDoCliente($codCliente));
        $this->set("atrasoMedio", $this->ParcelasDoCrediario->atrasoMedioDoCliente($codCliente));
        $this->set("maiorAtraso", $this->ParcelasDoCrediario->maiorAtrasoDoCliente($codCliente));
        $this->set("valoresVencidos", $this->ParcelasDoCrediario->valoresVencidosDoCliente($codCliente));
        $this->set("valoresEmAberto", $this->ParcelasDoCrediario->valoresEmAbertoDoCliente($codCliente));

        $this->uses('Crediario');
        $this->set("maiorContrato", $this->Crediario->maiorContratoDoCliente($codCliente));
        $this->set("maiorContratoLiquidado", $this->Crediario->maiorContratoDoCliente($codCliente, 1));
        $this->set("totalContratos", $this->Crediario->totalContratosDoCliente($codCliente));
        $this->set("totalContratosEmAberto", $this->Crediario->totalContratosDoCliente($codCliente, 0));

        $this->render("clientes.mesa");

    }


    /**
     * Pega a renda do conjuge, seja na tabela de cliente ou na tabela de conjuges
     *
     * @param int $codCliente
     * @param int $codConjuge
     *
     * @return array
     */
    public function getRendaConjuge($codCliente, $codConjuge)
    {
        $conjuge = false;
        if ($codConjuge > 0) {
            $conjuge = $this->getCliente($codConjuge);
        } else {
            $conjuge = $this->getChildren('ClienteConjuge', $codCliente);
            if (count($conjuge) > 0) {
                $conjuge = $conjuge[0];
            }
        }

        return $conjuge;

    }


    /**
     * (non-PHPdoc)
     * @see Controller::index()
     */
    public function index()
    {
        $this->uses("Crediario");
        $Select = $this->buscaRapida();
        if (($Select instanceof Select) === true) {
            $lista = $Select->paginate();
            $this->set("lista", $lista);
        }

        $this->render("clientes.index");

    }


    /**
     * Executa o que precisa para o include da busca rápida
     *
     * @deprecated
     */
    /**
     * Monta select da busca rápida
     *
     * @return Select
     */
    public function buscaRapida()
    {
        if (isset($this->request["formId"]) === true) {
            $Select = $this->newSelect();
            $this->set("tipos", array(
                    "A",
                    "B",
                    "C",
                    "D"
            ));
            $filtrosUsados = array();

            $Select->addJoins(array(
                    "Crediario" => array(
                            "T" => "inst",
                            "type" => "LEFT",
                            "PK" => "custno",
                            "FK" => "Clientes.no"
                    )
            ));
            $Select->addOptions(array(
                    "GROUP BY" => "Clientes.no"
            ));

            if (isset($this->request["numeroCliente"]) === true) {
                $numeroCliente = str_replace("_", "", $this->request["numeroCliente"]);
                $filtrosUsados[] = "Cliente n° " . $numeroCliente;
                $Select->addCondition("no = :no", array(
                        ":no" => $numeroCliente
                ));
            }

            if (isset($this->request["cpf"]) === true) {
                $filtrosUsados[] = "CPF: " . $this->request["cpf"];
                $Select->addCondition("Clientes.cpf_cgc = :cpf", array(
                        ":cpf" => $this->request["cpf"]
                ));
            }

            if (isset($this->request["numeroLoja"]) === true && isset($this->request["numeroContrato"]) === true) {
                $numeroContrato = str_replace("_", "", $this->request["numeroContrato"]);

                $filtrosUsados[] = "Contrato n° " . $this->request["numeroLoja"][0] . "-" . $numeroContrato;
                $Select->addConditions(array(
                        "contrno = :contrno",
                        "Crediarios.storeno = :storeno"
                ), array(
                        ":storeno" => $this->request["numeroLoja"][0],
                        ":contrno" => $numeroContrato
                ));
            }

            $this->set("labeledFilters", implode("|", $filtrosUsados));
            return $Select;
        }//end if

    }


    public function capturaDocumento()
    {
        $this->hideElements();

        $codCliente = $this->identificaParametro("codCliente", 1);
        $cliente = $this->getCliente($codCliente);
        $this->set("cliente", $cliente);

        $this->uses("DocumentosDoCliente");
        $docs = $this->DocumentosDoCliente->get($codCliente);
        $this->set("docs", $docs->result);
        $this->set("tipoDocs", $this->DocumentosDoCliente->getTipos());

        $this->render("clientes.capturaDocumento");

    }
    
    public function importaAcoesPrisma()
    {
    	$fileDir = '/mnt/PrismaRetorno/';
    	$data = (isset($_GET['data'])) ? $_GET['data'] : date('Ymd');
    	$filename = $fileDir . 'Acoes'.$data.'.csv';
    	
    	if (file_exists($filename) === true) {
    		$handle = fopen($filename, 'r');
    		$conteudo = fread($handle, filesize($filename));
    		$conteudo = explode("\n", $conteudo);
    		
    		$acoes = [];
    		foreach ($conteudo as $linha) {
    			$acoes[] = [
    				'custno' => (int) substr($linha, 0, 10),
    				'date' => explode('/', substr($linha, 10, 10)),
    				'time' => explode(':', substr($linha, 20, 8)),
//     				substr($linha, 28, 3),
//     				substr($linha, 31, 15),
//     				substr($linha, 46, 3),
    				'rmk' => str_split(utf8_encode(str_replace('\n', '', str_replace('\r', '', trim(addslashes(substr($linha, 49)))))), 60),
    			];
    		}

    		foreach ($acoes as $acao) {
    			if ((bool) $acao['custno'] === true) {
    				foreach ($acao['rmk'] as $rmk) {
		    			$sql1 = 'SELECT max(rmkno) AS max
		                           FROM ctrmk
		                          WHERE custno = ' . $acao['custno'];
		    			$max = DB::restore($sql1, array(), 2);
		    			
		    			$sql = 'INSERT INTO sqldados.ctrmk (custno, 
		    									   date, 
		    									   time, 
		    									   rmkno, 
		    									   userno, 
		    									   ctrmktno,
		    									   rmk)
		    							   VALUES ('.$acao['custno'].', 
		    									   '.$acao['date'][2].$acao['date'][1].$acao['date'][0].', 
		    									   '.(($acao['time'][0]*60*60)+($acao['time'][1]*60)+$acao['time'][2]).', 
		    									   '.((int) $max[0]['max'] + 1).', 
		    									   1, 
		    									   11,
		    									   "'.$rmk.'");';
		    			DB::run($sql, array(), 2);
		    			echo $sql . '<br>
		    					';
		    			flush();
    				}
    			}
    		}

    		echo '<b>FIM</b>';
    	} else {
    		die('nao tem arquivo para hoje');
    	}
    }

}
