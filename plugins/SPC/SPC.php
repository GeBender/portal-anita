<?php
Requirer::file("plugins.SPC.ResultSPC");

class SPC
{

    public $mock = false;

    public $server = "https://www.scpc.inf.br/cgi-bin/spcaxml";

    public $url;

    public $headers;

    public $string;

    public $version = 20131120;

    public $codigo = 844;

    public $senha = 78946;

    public $consulta;

    public $solicitante;

    public $cpf;

    public $cnpj;

    public $nome;

    public $razaoSocial;

    public $ddd1;

    public $telefone1;

    public $ddd2;

    public $telefone2;

    public $cep;

    public $nascimento;

    public $rg;

    public $ufRg;

    public $ufData;

    public $tipoCredito = "XX";

    public $score = "S";


    public function get_string_between($string, $start, $end)
    {
        $string = " " . $string;
        $ini = strpos($string, $start);
        if ($ini == 0) {
            return "";
        }
        $ini += strlen($start);
        $len = (strpos($string, $end, $ini) - $ini);

        return substr($string, ($ini - strlen($start)), ($len + strlen($start) + strlen($end)));

    }


    public function mock()
    {
        $this->mock = true;

    }


    public function consultaCPF($consulta, $cpf)
    {
        $this->clean();
        $this->cpf = $cpf;

        $result = $this->consulta($consulta);
        return $result;

    }


    public function defineString()
    {
        $this->string = '<SPCA-XML xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="http://www.scpc.inf.br/spcn/spcaxml.xsd">
	        <VERSAO>' . $this->version . '</VERSAO>
	        <SOLICITACAO>
	                <S-CODIGO>' . $this->codigo . '</S-CODIGO>
	                <S-SENHA>' . $this->senha . '</S-SENHA>
	                <S-CONSULTA>' . $this->consulta . '</S-CONSULTA>
	                <S-SOLICITANTE>' . $this->solicitante . '</S-SOLICITANTE>
	                <S-CPF>' . $this->cpf . '</S-CPF>
	                <S-CNPJ>' . $this->cnpj . '</S-CNPJ>
	                <S-NOME>' . $this->nome . '</S-NOME>
	                <S-RAZAO-SOCIAL>' . $this->razaoSocial . '</S-RAZAO-SOCIAL>
	                <S-DDD-1>' . $this->ddd1 . '</S-DDD-1>
	                <S-TELEFONE-1>' . $this->telefone1 . '</S-TELEFONE-1>
	                <S-DDD-2>' . $this->ddd2 . '</S-DDD-2>
	                <S-TELEFONE-2>' . $this->telefone2 . '</S-TELEFONE-2>
	                <S-CEP>' . $this->cep . '</S-CEP>
	                <S-NASCIMENTO>' . $this->nascimento . '</S-NASCIMENTO>
	                <S-RG>' . $this->rg . '</S-RG>
	                <S-UFRG>' . $this->ufRg . '</S-UFRG>
	                <S-UF-DATA>' . $this->ufData . '</S-UF-DATA>
	                <S-TIPO-CREDITO>' . $this->tipoCredito . '</S-TIPO-CREDITO>
					<S-EFX-PRODUTO>
						<S-EFX04-CONSULTEPF>
							<S-EFX04-SCORE>' . $this->score . '</S-EFX04-SCORE>
						</S-EFX04-CONSULTEPF>
					</S-EFX-PRODUTO>
	        </SOLICITACAO>
		</SPCA-XML>';
        // dbg($this->string, true);
    }


    public function defineUrl()
    {
        $url = parse_url($this->server);

        if (!isset($url['port'])) {
            if ($url['scheme'] == 'http') {
                $url['port'] = 80;
            } elseif ($url['scheme'] == 'https') {
                $url['port'] = 443;
            }
        }

        $url['query'] = isset($url['query']) ? $url['query'] : '';
        $url['protocol'] = $url['scheme'] . '://';

        $this->url = $url;

    }


    public function defineHeaders()
    {
        $eol = "\r\n";

        $this->headers = "POST " . $this->url['protocol'] . $this->url['host'] . $this->url['path'] . " HTTP/1.1" . $eol . "Host: " . $this->url['host'] . $eol . "Referer: " . $this->url['protocol'] . $this->url['host'] . $this->url['path'] . $eol . "Content-Type: text/xml" . $eol . "Content-Length: " . strlen($this->string) . $eol . $eol . $this->string;

    }


    public function consulta($consulta)
    {
        $this->consulta = $consulta;

        $this->defineString();
        $this->defineUrl();
        $this->defineHeaders();

        if ($this->url['port'] == 443) {
            $this->url['host'] = "ssl://" . $this->url['host'];
        }

        if ($this->mock) {
            return simplexml_load_string($this->getMockResult($consulta), "ResultSPC");
        }

        $fp = fsockopen($this->url['host'], $this->url['port'], $errno, $errstr, 30);
        if ($fp) {
            fputs($fp, $this->headers);
            $result = '';

            while (!feof($fp) && connection_status() == 0) {
                $result .= fgets($fp, 128);
                if (substr_count($result, '</SPCA-XML>')) {
                    break;
                }
            }
            fclose($fp);
        }

        $result = $this->get_string_between($result, '<SPCA-XML', 'SPCA-XML>');

        if (strlen($result) != 0) {
            $result = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $result;
            @$resultSPC = simplexml_load_string($this->fixXML($result), "ResultSPC");
            return $resultSPC;
        }

        return false;

    }


    public function clean()
    {
        $this->consulta = '';
        $this->solicitante = '';
        $this->cpf = '';
        $this->cnpj = '';
        $this->nome = '';
        $this->razaoSocial = '';
        $this->ddd1 = '';
        $this->telefone1 = '';
        $this->ddd2 = '';
        $this->telefone2 = '';
        $this->cep = '';
        $this->nascimento = '';
        $this->rg = '';
        $this->ufRg = '';
        $this->ufData = '';
        $this->tipoCredito = "XX";
        $this->score = "S";

    }


    public function fixXML($xml)
    {
        $termo = "SPC-125-CONSULENTE";
        $termoTag = "<" . $termo . ">N</";
        $lenTermo = strlen($termoTag);
        if (strchr($xml, $termo)) {
            $pos = strpos($xml, $termoTag);
            $restante = substr($xml, $pos + $lenTermo);
            $restante = explode(">", $restante);
            $novoTermo = $restante[0];

            $xml = str_replace($novoTermo, $termo, $xml);
        }

        return $xml;

    }


    function XML2Array(SimpleXMLElement $parent)
    {
        $array = array();

        foreach ($parent as $name => $element) {
            ($node = & $array[$name]) && (1 === count($node) ? $node = array(
                    $node
            ) : 1) && $node = & $node[];
            $node = $element->count() ? $this->XML2Array($element) : trim($element);
        }

        return $array;

    }


    function getMockResult($consulta)
    {
        if ($consulta == 757) {
            return '<?xml version="1.0" encoding="UTF-8"?>
				<SPCA-XML xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="https://www.scpc.inf.br/spcn/spcaxml.xsd">
				<VERSAO>20131120</VERSAO>
				<SOLICITACAO>
				<S-CODIGO>555</S-CODIGO>
				<S-SENHA>74152</S-SENHA>
				<S-CONSULTA>757</S-CONSULTA>
				<S-SOLICITANTE>TESTE CONSULTA</S-SOLICITANTE>
				<S-CPF>00000000000</S-CPF>
				<S-CHEQUE-ORIGEM>D</S-CHEQUE-ORIGEM>
				<S-TIPO-CREDITO>XX</S-TIPO-CREDITO>
				<S-EFX-PRODUTO>
				<S-EFX04-CONSULTEPF>
				<S-EFX04-SCORE>S</S-EFX04-SCORE>
				</S-EFX04-CONSULTEPF>
				</S-EFX-PRODUTO>
				<S-TPUF/>
				</SOLICITACAO>
				<RESPOSTA>
				<RESPOSTA-RETORNO>
				<STATUS-RESPOSTA>0</STATUS-RESPOSTA>
				<MENSAGEM-RESPOSTA>CONSULTA CONCLUIDA</MENSAGEM-RESPOSTA>
				</RESPOSTA-RETORNO>
				<NUMERO-RESPOSTA>000000000-0</NUMERO-RESPOSTA>
				<ASSOCIADO-SOLICITANTE>ANITA CALCADOS - LOJA 12</ASSOCIADO-SOLICITANTE>
				<NOME-CONSULTA>SCPC INTEGRADO</NOME-CONSULTA>
				<IP-SOLICITANTE>000.000.000.000</IP-SOLICITANTE>
				<REGISTRO-ACSP-SPC>
				<SPC-122-DADOS>
				<SPC-122-CPF>00000000000</SPC-122-CPF>
				</SPC-122-DADOS>
				<SPC-126-CONSULTA>
				</SPC-126-CONSULTA>
				</REGISTRO-ACSP-SPC>
				<REGISTRO-ACSP-CHQ>
				<CHQ-250-SINTESE-PF>
				<CHQ-250-DADOS>
				<CHQ-250-NOME>FULANO DA SILVA SAURO</CHQ-250-NOME>
				<CHQ-250-CPF>00000000000</CHQ-250-CPF>
				<CHQ-250-NASCIMENTO>1011969</CHQ-250-NASCIMENTO>
				<CHQ-251-MAE>MAE DO FULANO DA SILVA SAURO</CHQ-251-MAE>
				<CHQ-251-TITULO>00000000000</CHQ-251-TITULO>
				</CHQ-250-DADOS>
				</CHQ-250-SINTESE-PF>
				<CHQ-240-MENSAGEM>
				<CHQ-240-TEXTO>NADA CONSTA PARA OS DOCUMENTOS SOLICITADOS</CHQ-240-TEXTO>
				</CHQ-240-MENSAGEM>
				</REGISTRO-ACSP-CHQ>
				</RESPOSTA>
				</SPCA-XML>';

        }

    }


}
