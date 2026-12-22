<?php
Requirer::file('Core.Helper');

class AllinHelper extends Helper
{
		public function getClientJson($lista, $nome, $email, $sexo, $dataCadastro, $dataAtualizacao) {
			$return = [
				'dados_email' => [
					"nm_lista" => $lista,
					"campos" => "nome;nm_email;sexo;dt_nascimento;idade;Numero_calcados;Endereco;Numero;Bairro;cep;cidade;estado;telefone;dt_atualizacao;dt_cadastro;Qntd_Compra;Dt_Primeira_Compra;Dt_Ultima_Compra",
					"valor" => "{$nome};{$email};{$sexo};dt_nascimento;idade;Numero_calcados;Endereco;Numero;Bairro;cep;cidade;estado;telefone;{$dataAtualizacao};{$dataCadastro};Qntd_Compra;Dt_Primeira_Compra;Dt_Ultima_Compra"
				]
			];
			
			return $return;
		}

}
