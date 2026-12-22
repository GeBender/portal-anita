<?php

class RegrasDeFreteController extends Controller
{

    public $allowToAll = true;
    const TODOS = "todos os serviços";

    public $regras;


    public function getRegras()
    {
        $Select = $this->newSelect();
        $Select->addOptions(array("ORDER BY" => "prioridade", "DIRECTOON" => "ASC"));
        $lista = $Select->listAll();

        return $lista;

    }


    public function defineRegras($cep=false)
    {
        if ((bool) $this->regras === false) {
            $Select = $this->newSelect();
            $Select->addCondition("status IS NOT NULL");
            $Select->addOptions(array("ORDER BY" => "prioridade", "DIRECTION" => "ASC"));

            if ((bool) $cep === true) {
                $Select->addConditions(array(
                        ":faixa_ini BETWEEN faixa_ini AND faixa_fim",
                        ":faixa_fim BETWEEN :faixa_ini AND :faixa_fim"),
                        array(
                        ":faixa_ini" => $cep,
                        ":faixa_fim" => $cep));
            }

            $lista = $Select->listAll();
            $this->regras = $lista->result;
        }

    }


    public function aplicarValor($cep, $servico, $valor)
    {
        $this->defineRegras();
        foreach ($this->regras as $regra) {
            if ($regra["tipo"] === "valor" && $cep >= $regra["faixa_ini"] && $cep <= $regra["faixa_fim"] && ($regra["servico"] === $servico || $regra["servico"] === "todos os servicos")) {
                $valor = $this->aplica($regra, $valor);
                return $valor;
            }
        }

        return $valor;

    }


    public function aplicarPrazo($cep, $servico, $valor)
    {
        $this->defineRegras();
        foreach ($this->regras as $regra) {
            if ($regra["tipo"] === "prazo" && $cep >= $regra["faixa_ini"] && $cep <= $regra["faixa_fim"] && ($regra["servico"] === $servico || $regra["servico"] === "todos os serviços")) {
                $valor = $this->aplica($regra, $valor);
                return $valor;
            }
        }

        return $valor;

    }


    public function aplica($regra, $valor)
    {
        if ($regra["regra"] === "Fixar") {
            return $regra["valor"];
        } else if ($regra["unidade"] === "%") {
            return $this->aplicaPorcentagem($regra, $valor);
        }

        return $this->aplicaDiferenca($regra, $valor, $regra["valor"]);

    }


    public function aplicaPorcentagem($regra, $valor)
    {
        $diferenca = round((($regra["valor"] * $valor) / 100), 2);
        return $this->aplicaDiferenca($regra, $valor, $diferenca);

    }


    public function aplicaDiferenca($regra, $valor, $diferenca)
    {
        if ($regra["regra"] === "Aumentar") {
            return ($valor + $diferenca);
        } else if ($regra["regra"] === "Diminuir") {
            return ($valor - $diferenca);
        }

    }


    public function getRegrasAplicadas($cep, $servico)
    {
        $regras = $this->defineRegras($cep);
        $regrasAplicadas = array();
        foreach ($this->regras as $regra) {
            if ($regra["servico"] === $servico || $regra["servico"] === self::TODOS) {
                $regrasAplicadas[] = $regra;
            }
        }

        return $regrasAplicadas;

    }


}
