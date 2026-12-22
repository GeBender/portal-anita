<?php
function get_string_between($string, $start, $end){
    $string = " ".$string;
    $ini = strpos($string,$start);
    if ($ini == 0) return "";
    $ini += strlen($start);
    $len = strpos($string,$end,$ini) - $ini;
    return substr($string,$ini - strlen($start),$len +strlen($start) + strlen($end));
}

$string = '<SPCA-XML xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="http://www.scpc.inf.br/spcn/spcaxml.xsd">
        <VERSAO>'.$_POST["versao"].'</VERSAO>
        <SOLICITACAO>
                <S-CODIGO>'.$_POST["codigo"].'</S-CODIGO>
                <S-SENHA>'.$_POST["senha"].'</S-SENHA>
                <S-CONSULTA>'.$_POST["consulta"].'</S-CONSULTA>
                <S-SOLICITANTE>TESTE CONSULTA XML</S-SOLICITANTE>
                <S-CPF>'.$_POST["cpf"].'</S-CPF>
                <S-CNPJ>'.$_POST["cnpj"].'</S-CNPJ>
                <S-NOME>'.$_POST["nome"].'</S-NOME>
                <S-RAZAO-SOCIAL>'.$_POST["razao"].'</S-RAZAO-SOCIAL>
                <S-DDD-1>'.$_POST["ddd1"].'</S-DDD-1>
                <S-TELEFONE-1>'.$_POST["tel1"].'</S-TELEFONE-1>
                <S-DDD-2>'.$_POST["ddd2"].'</S-DDD-2>
                <S-TELEFONE-2>'.$_POST["tel2"].'</S-TELEFONE-2>
                <S-CEP>'.$_POST["cep"].'</S-CEP>
                <S-NASCIMENTO>'.$_POST["nasc"].'</S-NASCIMENTO>
                <S-RG>'.$_POST["rg"].'</S-RG>
                <S-UFRG>'.$_POST["ufrg"].'</S-UFRG>
                <S-UF-DATA>'.$_POST["expedicao"].'</S-UF-DATA>
				<S-TIPO-CREDITO>'.$_POST['tipoCredito'].'</S-TIPO-CREDITO>
				<S-SCORE>'.$_POST['score'].'</S-SCORE>

        </SOLICITACAO>
</SPCA-XML>';

$url = $_POST["server"];

$url = parse_url($url);

if (!isset($url['port'])) {
	if ($url['scheme'] == 'http') {
		$url['port']=80;
	} elseif ($url['scheme'] == 'https') {
		$url['port']=443;
	}
}

$url['query']=isset($url['query'])?$url['query']:'';

$url['protocol']=$url['scheme'].'://';
$eol="\r\n";

$headers =  "POST ".$url['protocol'].$url['host'].$url['path']." HTTP/1.1".$eol.
            "Host: ".$url['host'].$eol.
            "Referer: ".$url['protocol'].$url['host'].$url['path'].$eol.
            "Content-Type: text/xml".$eol.
            "Content-Length: ".strlen($string).$eol.
            $eol.$string;

    if($url['port'] == 443) {
       $url['host'] = "ssl://" . $url['host'];
    }

    $fp = fsockopen($url['host'], $url['port'], $errno, $errstr, 30);
    if($fp) {
      fputs($fp, $headers);
      $result = '';

      while(!feof($fp) && connection_status() == 0) {
	$result .= fgets($fp, 128);
		if(substr_count($result, '</SPCA-XML>'))
			break;
      }
      fclose($fp);

    }
    $result = get_string_between($result, '<SPCA-XML','SPCA-XML>');
    if (strlen($result) != 0) {
    	header('Content-type: text/xml');
    	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	echo $result;
    }