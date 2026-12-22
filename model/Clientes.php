<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework.
 *
 * PHP version 5.4.12
 *
 * @category  Model
 * @package   ClientApp
 * @author    Ge Bender <gesianbender@gmail.com>
 * @copyright 2014 - Cupcake Project
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 * @version   GIT: <git_id>
 * @link      http://cupcakephp.com.br
 */
Requirer::file('Core.Model');

class ClientesModel extends Model
{

    public $db = "2";

    public $table = "custp";

    public $PK = 'no';

    public $order = "no";

    public $direction = "ASC";

    public $pageSize = 100;

    public $estadoCivilM = array(
            "Solteiro",
            "Casado",
            "Divorciado",
            "Viúvo",
            "Outros"
    );

    public $estadoCivilF = array(
            "Solteira",
            "Casada",
            "Divorciada",
            "Viúva",
            "Outros"
    );

    public $sexo = array(
            -1 => 'Não informado',
            0 => "Feminino",
            1 => "Masculino"
    );

    public $tipo = array(
            "A",
            "B",
            "C",
            "D"
    );

    public $fields = array(
            "Clientes.no AS numero_cliente",
            "Clientes.rating AS tipo_cliente",
            "Clientes.name AS nome",
            "Clientes.cpf_cgc AS cpf",
            "Clientes.remarks AS observacoes"
    );

    public $hasOne = array(
            'ClienteOutrasInfos' => array(
                    'T' => 'ctmore',
                    'PK' => 'custno',
                    'type' => 'LEFT',
                    'FK' => 'Clientes.no',
                    'fields' => array(
                            'tempoResidencia AS tempo_residencia'
                    )
            ),
            'ClienteOutrasInfos2' => array(
                    'T' => 'ctmore2',
                    'PK' => 'custno',
                    'type' => 'LEFT',
                    'FK' => 'Clientes.no',
                    'fields' => array(
                            'universityOk AS universitario',
                            'universityType AS universidade_tipo',
                            'universityName AS universidade',
                            'courseName AS curso',
                            'enddate AS termino',
                            'FORMAT(mensalidade/100, 2) AS mensalidade'
                    )
            ),
            'ClienteRenda' => array(
                    'T' => 'ctrenda',
                    'PK' => 'custno',
                    'FK' => 'Clientes.no',
                    'type' => 'LEFT',
                    'fields' => array(
                            'fontePagadora AS fonte_pagadora',
                            '(declarada/100) AS declarada',
                            '(comprovada/100) AS comprovada',
                            'DATE_FORMAT(ClienteRenda.date, \'%d/%m/%Y\') AS data_renda',
                    ),
                    'conditions' => ' AND ClienteRenda.auxShort1 = 0'
            )
    );

    public $hasMany = array(
            'ClienteReferencias' => array(
                    'T' => 'ctind',
                    'PK' => 'Clientes.no',
                    'FK' => 'custno'
            ),
            'ClienteConjuge' => array(
                    'T' => 'ctspo',
                    'PK' => 'Clientes.no',
                    'FK' => 'ClienteConjuge.custno'
            ),
            'ClienteObservacoes' => array(
                    'T' => 'ctrmkt',
                    'FK' => 'custno'
            ),
            'ChequesAvista' => array(
                    'T' => 'cpav',
                    'FK' => 'custno'
            ),
            'ChequesPreDatado' => array(
                    'T' => 'cpdue',
                    'FK' => 'custno'
            )
    );

    public $recursivityDown = 2;


    /**
     * Calcula e devolve a idade
     *
     * @param array $dados
     * @param string $dataComp
     *
     * @return number
     */
    public function getIdade($dados, $dataComp)
    {
        if ($dados === null) {
            return 0;
        }

        $dataNasc = explode("/", $dados);
        $dataComp = explode("/", $dataComp);

        $idade = ($dataComp[2] - $dataNasc[2]);

        if ($dataComp[1] <= $dataNasc[1] && $dataComp[0] < $dataNasc[0]) {
            $idade--;
        }

        return $idade;

    }


    /**
     * Calcula o limite disponivel
     *
     * @param float $limite
     * @param float $utilizado
     *
     * @return float
     */
    public function getLimiteDisponivel($limite, $utilizado)
    {
        return ($limite - $utilizado);

    }


    /**
     * Retorna telefone de acordo com a posicao
     *
     * @param string $telefones
     * @param string $posicao
     *
     * @return string
     */
    public function getTelefone($telefones, $posicao)
    {
        $telefones = explode(" ", $telefones);
        $index = ($posicao - 1);

        return $telefones[$index];

    }


    /**
     * Retorna telefone de acordo com a posicao
     *
     * @param string $ddds
     * @param string $posicao
     *
     * @return string
     */
    public function getDDD($ddds, $posicao)
    {
        $ddds = explode(" ", $ddds);
        $index = ($posicao - 1);

        return $ddds[$index];

    }


    /**
     * Formata alguns dados brutos do banco
     *
     * @param array $dados
     *
     * @return array
     */
    public function trataDados($dados)
    {
        $dados["estado_civil"] = $this->getEstadoCivil($dados["sexo"], $dados["estado_civil"]);
        $dados["sexo"] = $this->getSexo($dados["sexo"]);
        $dados["tipo_cliente"] = $this->getTipo($dados["tipo_cliente"]);

        $dados = $this->divideRg($dados);
        $dados = $this->divideNaturalidade($dados);
        $dados = $this->divideCep($dados);

        return $dados;

    }


    /**
     * Divide as duas partes do CEP
     *
     * @param array $dados
     *
     * @return array
     */
    public function divideCep($dados)
    {
        if (strchr($dados["cep"], "-") !== false) {
            $cep = explode("-", $dados["cep"]);
            $dados["cep_pt1"] = $cep[0];
            $dados["cep_pt2"] = $cep[1];
        } else {
            $dados["cep_pt1"] = substr($dados["cep"], 0, 5);
            $dados["cep_pt2"] = substr($dados["cep"], 5);
        }

        return $dados;

    }


    /**
     * Retorna as opções de sexo (gênero)
     *
     * @param int $sexo
     * @param string $estadoCivil
     *
     * @return string
     */
    public function getEstadoCivil($sexo, $estadoCivil)
    {
        ($sexo === 1) ? $estadoCivil = $this->estadoCivilM[$estadoCivil] : $estadoCivil = $this->estadoCivilF[$estadoCivil];
        return $estadoCivil;

    }


    /**
     * Retorna o sexo pelo id
     *
     * @param int $sexo
     *
     * @return string
     */
    public function getSexo($sexo)
    {
        return $this->sexo[$sexo];

    }


    /**
     * Retorna o tipo pelo id
     *
     * @param int $tipo
     * @return string
     */
    public function getTipo($tipo)
    {
        return $this->tipo[$tipo];

    }


    /**
     * Divide o RG em número e orgão expedidor
     *
     * @param string $dados
     * @return array
     */
    public function divideRg($dados)
    {
        $rg = explode(" ", $dados["rg"]);
        $rg = $this->limpaVazios($rg);

        $dados["rg"] = array_shift($rg);
        $dados["rg_orgao"] = array_shift($rg);
        $dados["rg_uf"] = array_shift($rg);

        return $dados;

    }


    /**
     * Divide a cidade do estado na naturalidade
     *
     * @param array $dados
     *
     * @return array
     */
    public function divideNaturalidade($dados)
    {
        $naturalidade = explode(" ", $dados["naturalidade"]);
        $naturalidade = $this->limpaVazios($naturalidade);

        $dados["naturalidade_uf"] = array_pop($naturalidade);
        if (strlen($dados["naturalidade_uf"]) !== 2) {
            $naturalidade[] = $dados["naturalidade_uf"];
            $dados["naturalidade_uf"] = false;
        }

        $dados["naturalidade"] = implode(" ", $naturalidade);

        return $dados;

    }


    /**
     * Retira linhas vazias do array
     *
     * @param unknown $array
     *
     * @return array
     */
    public function limpaVazios($array)
    {
        foreach ($array as $k => $v) {
            if ($v === false || $v === '') {
                unset($array[$k]);
            }
        }

        return $array;

    }


}
