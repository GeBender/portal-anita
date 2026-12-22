<html>
<head>
<meta http-equiv="expires" content="0">
<meta http-equiv="cache-control" content="no-cache, must-revalidate">
<meta http-equiv="pragma" content="no-cache">
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<title>Consulta XML - Sophus Tecnologia</title>
<style type="text/css">
* {
	margin:0;
	padding:0;
	text-decoration:none;
	list-style:none;
	}
	
body , #tabela_visualizacao {
}

.rolagem {
	width:100%;
	height:100%;
	overflow:auto;
	position:absolute;
	top:0;
	left:0;
	}

#rolagem {
	width:100%;
	height:100%;
	overflow:auto;
	position:absolute;
	top:0;
	left:0;
	}

.titulo_form , h1 , h2 {
	font:bold 14px Verdana, Arial, Helvetica, sans-serif;
	color:#005500;
	padding:2px 0;
	margin:15px 0 8px;
	text-align:center;
	}
	
h1 {
	background-color:#ECF4CC;
	}
	
h2 {
	border:none;
	}
	
.coluna_esq {
	text-align:right;
	}
	
.coluna_esq {
	text-align:left;
	}
	
td {
	height:22px;
	}
	
.texto_form , .texto_form_centro , .texto_form_esquerda , p {
	font:normal 11px Verdana, Arial, Helvetica, sans-serif;
	color:#005500;
	margin:1px;
	}
	
.texto_form {
	text-align:right;
	}
	
.texto_form_centro {
	text-align:center;
	}
	
.texto_form_esquerda {
	text-align:left;
	}
	
.texto_form_info , .texto_form_info_centro , .texto_form_info_direita {
	font:bold 11px Verdana, Arial, Helvetica, sans-serif;
	color:#005500;
	margin:1px;
	}
	
.texto_form_info {
	text-align:left;
	}	
	
.texto_form_info_centro {
	text-align:center;
	}
	
.texto_form_info_direita {
	text-align:right;
	}
		
.texto_form_destaque {
	font:normal 11px Verdana, Arial, Helvetica, sans-serif;
	color:#CC0000;
	margin:1px;
	}
	
.texto_form_info_destaque {
	font:bold 11px Verdana, Arial, Helvetica, sans-serif;
	color:#CC0000;
	margin:1px;
	}
	
.texto_form_info_destaque {
	font:bold 11px Verdana, Arial, Helvetica, sans-serif;
	color:#CC0000;
	margin:1px;
	}	

.campo_form , .campo_form_num , .campo_form_minuscula {
	font:normal 11px Verdana, Arial, Helvetica, sans-serif;
	color:#005500;
	border:1px solid #CCC;
	padding:1px;
	margin:1px;
	vertical-align:middle;
	}
	
.campo_form {
	text-transform:uppercase;
	text-align:left;
	}
	
.campo_form_num {
	text-transform:uppercase;
	text-align:right;
	}
	
.campo_form_minuscula {
	text-transform:none;
	text-align:left;	
	}

.campo_form_info {
	font:bold 11px Verdana, Arial, Helvetica, sans-serif;
	color:#005500;
	border:0;
	padding:1px;
	margin:1px;
	vertical-align:middle;
	}
		
.botao_form01 , .botao_form02 {
	margin:15px 5px 10px;
	padding:1px;
	color:#FFF;
	font:bold 10px Verdana, Arial, Helvetica, sans-serif;
	border:1px solid #CCC;
	text-align:center;
	}
		
.botao_form01 {background-color:#006600;}
.botao_form02 {background-color:#027D05;}

</style>
</head>
<body oncontextmenu="return false" ondragstart="return false" class="rolagem">
<h1>Consulta XML - Sophus Tecnologia</h1>
<form name="form1" method="post" action="consulta.php" target="_self">
<table width="100%" border="0" cellspacing="0" cellpadding="0">
  <tr>
    <td align="right" class="texto_form">Servidor:</td>
    <td colspan="3"><input class="campo_form_minuscula" name="server" id="server" type="text" size="50" value="https://www.scpc.inf.br/cgi-bin/spcaxml"></td>
  </tr>
  <tr>
    <td align="right" class="texto_form">Versão:</td>
    <td colspan="3"><input class="campo_form" name="versao" id="versao" type="text" size="8" maxlength="8" value="20131120"></td>
  </tr>
  <tr>
    <td align="right" class="texto_form">Código:</td>
    <td colspan="3"><input class="campo_form_num" name="codigo" id="codigo" type="text" size="8" maxlength="8" value="844"></td>
    </tr>
  <tr>
    <td align="right" class="texto_form">Senha:</td>
    <td colspan="3"><input class="campo_form" name="senha" id="senha" type="text" size="8" maxlength="8"value=""></td>
    </tr>
  <tr>
    <td align="right" class="texto_form">Consulta:</td>
    <td colspan="3">
       <input class="campo_form_num" name="consulta" id="consulta" type="text" size="8" maxlength="3"value="433">
    </td>
  </tr>
  <tr>
    <td align="right" class="texto_form">Cpf:</td>
    <td colspan="3">
       <input class="campo_form_num" name="cpf" id="cpf" type="text" size="14" maxlength="14"value="">
    </td>
</tr>
<tr>
    <td align="right" class="texto_form">Cnpj:</td>
    <td colspan="3">
       <input class="campo_form_num" name="cnpj" id="cnpj" type="text" size="14" maxlength="14"value="">
    </td>
  </tr>
  <tr>
    <td align="right" class="texto_form">Tipo de crédito:</td>
    <td colspan="3">
       <input class="campo_form" name="tipoCredito" id="tipoCredito" value="CD" type="text" size="14" maxlength="14"value="">
    </td>
  </tr>
  <tr>
    <td align="right" class="texto_form">Score:</td>
    <td colspan="3">
       <input class="campo_form" name="score" id="score" value="06" type="text" size="14" maxlength="14">
    </td>
  </tr>
<!--  <tr>
    <td align="right" class="texto_form">Nome:</td>
    <td>
       <input class="campo_form" name="nome" id="nome" type="text" size="50" maxlength="50"value="">
    </td>
    <td align="right" class="texto_form">Raz&atilde;o Social:</td>
    <td>
       <input class="campo_form" name="razao" id="razao" type="text" size="50" maxlength="50"value="">
    </td>
  </tr>
  <tr>
    <td align="right" class="texto_form">DDD 1:</td>
    <td>
       <input class="campo_form_num" name="ddd1" id="ddd1" type="text" size="3" maxlength="3"value="">
    </td>
    <td align="right" class="texto_form">telefone 1:</td>
    <td>
       <input class="campo_form_num" name="tel1" id="tel1" type="text" size="8" maxlength="8"value="">
    </td>
  </tr>
  <tr>
    <td align="right" class="texto_form">DDD 2:</td>
    <td>
       <input class="campo_form_num" name="ddd2" id="ddd2" type="text" size="3" maxlength="3"value="">
    </td>
    <td align="right" class="texto_form">telefone 2:</td>
    <td>
       <input class="campo_form_num" name="tel2" id="tel2" type="text" size="8" maxlength="8"value="">
    </td>
  </tr>
  <tr>
    <td align="right" class="texto_form">Cep:</td>
    <td colspan="3">
       <input class="campo_form_num" name="cep" id="cep" type="text" size="8" maxlength="8"value="">
    </td>
  </tr>
  <tr>
    <td align="right" class="texto_form">Nascimento:</td>
    <td>
       <input class="campo_form_num" name="nasc" id="nasc" type="text" size="8" maxlength="8"value="">
    </td>
    <td align="right" class="texto_form">Data Expedição:</td>
    <td>
       <input class="campo_form_num" name="expedicao" id="expedicao" type="text" size="8" maxlength="8"value="">
    </td>
  </tr>
  <tr>
    <td align="right" class="texto_form">Rg:</td>
    <td>
       <input class="campo_form_num" name="rg" id="rg" type="text" size="11" maxlength="11"value="">
    </td>
    <td align="right" class="texto_form">Uf:</td>
    <td>
        <select class="campo_form" name="ufrg" id="ufrg" size="1">
          <option value=""><i></i></option>
          <option value="AC"><i>AC</i></option>
          <option value="AL"><i>AL</i></option>
          <option value="AM"><i>AM</i></option>
          <option value="AP"><i>AP</i></option>
          <option value="BA"><i>BA</i></option>
          <option value="CE"><i>CE</i></option>
          <option value="DF"><i>DF</i></option>
          <option value="ES"><i>ES</i></option>
          <option value="GO"><i>GO</i></option>
          <option value="MA"><i>MA</i></option>
          <option value="MG"><i>MG</i></option>
          <option value="MS"><i>MS</i></option>
          <option value="MT"><i>MT</i></option>
          <option value="PA"><i>PA</i></option>
          <option value="PB"><i>PB</i></option>
          <option value="PE"><i>PE</i></option>
          <option value="PI"><i>PI</i></option>
          <option value="PR"><i>PR</i></option>
          <option value="RJ"><i>RJ</i></option>
          <option value="RN"><i>RN</i></option>
          <option value="RO"><i>RO</i></option>
          <option value="RR"><i>RR</i></option>
          <option value="RS"><i>RS</i></option>
          <option value="SC"><i>SC</i></option>
          <option value="SE"><i>SE</i></option>
          <option value="SP"><i>SP</i></option>
          <option value="TO"><i>TO</i></option>
        </select>
    </td>
  </tr> -->
  <tr><td colspan="4">&nbsp;</td></tr>
  <tr>
    <td align="center" colspan="4">
      <input name="Consultar" id="Consultar" type="submit" class="botao_form01" value="Consultar">
      <input name="limpar" id="limpar" type="reset" class="botao_form02" value="Limpar">
      </td>
  </tr>
  <tr>
    <td colspan="4"></td>
  </tr>
  <tr><td colspan="4">
        <iframe src="" width="100%" height="300" id="IFrameName" frameborder="0" scrolling="yes" name="IFrameName" application="xml"></iframe>
  </td></tr>
</table>
</form>
</body>
</html>
