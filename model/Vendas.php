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

class VendasModel extends Model
{

    public $db = "2";

    public $table = "xalog2";

    public $PK = 'xano';

    public $order = "date";

    public $fields = array(
            'ROUND(SUM(Vendas.qtty/1000), 0) AS itens',
            '((SUM(ABS(Vendas.qtty/1000) * Vendas.price - Vendas.discount)) / 100) AS valor',
            'date_format(Vendas.date, \'%m/%Y\') AS mes'
    );

    public $direction = "ASC";

    public $pageSize = 100;

    public $semestres = array();

    public $vendasSemestrais = array();

    public $margemCompra = array(
            100000 => 44,
            60000 => 44,
            20000 => 45,
            40000 => 48,
            70000 => 45,
            10000 => 45,
            110000 => 44,
            120000 => 44,
            30000 => 45,
            0 => 45
    );

    public $metaDeVendasPorMes = array(
            '01' => 13,
            '02' => 12,
            '03' => 14,
            '04' => 17,
            '05' => 25,
            '06' => 19,
            '07' => 16,
            '08' => 13,
            '09' => 14,
            '10' => 16,
            '11' => 16,
            '12' => 25
    );

    public $remuneracoes = array(
            'venda' => 10,
            'produtividade' => 5,
            'margem' => 5,
            '180_dias' => 5,
            'ativacao' => 15,
            'crediario' => 5,
            'fixas' => 15,
    );


    /**
     * Define os semestres que terao os dados utilizados no plano de vendas
     *
     * @param array $request
     */
    public function defineSemestres($request)
    {
        $this->defineSemestreBase($request);
        for ($i = 5; $i >= 0; $i--) {
            $this->semestres[$i] = $this->getSemestreAnterior($this->semestres[($i + 1)]);
        }

        $this->semestres = array_values($this->semestres);

    }


    /**
     * Verifica se tem 5 anteriores anteriores
     *
     * @param string $atual
     * @return bool
     */
    public function temCincoSemestresAntes($atual)
    {
        $semestreAtual = explode('/', $atual);
        if ($semestreAtual[0] === '1') {
            $cincoAntes = '2/' . ($semestreAtual[1] - 3);
        } else {
            $cincoAntes = '1/' . ($semestreAtual[1] - 2);
        }

        foreach ($this->semestres as $semestre) {
            if ($semestre === $cincoAntes) {
                return true;
            }
        }

        return false;

    }


    /**
     * Retorna o semestre
     * @param unknown $time
     * @return string
     */
    public function getSemestre($time)
    {
        $semestre = $this->getSemestrePeloMes(date('m', $time));
        return $semestre . '/' . date('Y', $time);

    }


    /**
     * Define o ùltimo semestre, que serù gerada as previsùes
     *
     * @param array $request
     */
    public function defineSemestreBase($request)
    {
        if (isset($request['semestre']) === true && isset($request['ano']) === true) {
            $this->semestres[6] = $request['semestre'] . '/' . $request['ano'];
        } else {
            $this->semestres[6] = $this->getProximoSemestre(date('m'), date('Y'));
        }

    }


    /**
     * Retorna o semestre a que pertence o mùs
     *
     * @param int $mes
     * @return int
     */
    public function getSemestrePeloMes($mes)
    {
        if ($mes < 7) {
            return 1;
        } else {
            return 2;
        }

    }


    /**
     * Inverte o semestre enviado
     *
     * @param int $semestre
     * @return int
     */
    public function inverteSemestre($semestre)
    {
        if ($semestre === 1) {
            return 2;
        } else {
            return 1;
        }

    }


    /**
     * Define o ano de acordo com o semestre
     *
     * @param int $semestre
     * @param int $ano
     *
     * @return int
     */
    public function getAnoPeloSemestre($semestre, $ano)
    {
        if ($semestre === 1) {
            return ($ano + 1);
        } else {
            return $ano;
        }

    }


    /**
     * Define o prùximo semestre
     *
     * @param string $mes
     * @param string $ano
     *
     * @return string
     */
    public function getProximoSemestre($mes, $ano)
    {
        $semestre = $this->inverteSemestre($this->getSemestrePeloMes($mes));
        $ano = $this->getAnoPeloSemestre($semestre, $ano);

        return $semestre . '/' . $ano;

    }


    /**
     * Define o semestre anterior baseado no atual
     * @param string $semestreAno
     */
    public function getSemestreAnterior($semestreAno)
    {
        $semestreAno = explode('/', $semestreAno);

        if ($semestreAno[0] === '2') {
            return '1/' . $semestreAno[1];
        } else {
            return '2/' . ($semestreAno[1] - 1);
        }

    }


    /**
     * Retorna a primeira data
     */
    public function getPrimeiraData()
    {
        $index = (count($this->semestres) - 1);
        return $this->getPrimeiraDataSemestre($this->semestres[$index]);

    }


    /**
     * Retorna a primeira data de um semestre
     *
     * @param string $semestre
     *
     * @return string
     */
    public function getPrimeiraDataSemestre($semestre)
    {
        $data = explode('/', $semestre);
        if ($data[0] === '1') {
            $mesDia = '0101';
        } else {
            $mesDia = '0701';
        }

        return $data[1] . $mesDia;

    }


    /**
     * Retorna a ultima data
     */
    public function getUltimaData()
    {
        return $this->getultimaDataSemestre($this->semestres[0]);

    }


    /**
     * Retorna a ùltima data de um semestre
     *
     * @param string $semestre
     * @return string
     */
    public function getUltimaDataSemestre($semestre)
    {
        $data = explode('/', $semestre);
        if ($data[0] === '1') {
            $mesDia = '0630';
        } else {
            $mesDia = '1231';
        }

        return $data[1] . $mesDia;

    }


    /**
     * Soma o semestre a partir dos mensais
     *
     * @param array $vendas
     */
    public function setVendasSemestrais($vendas)
    {
        foreach ($vendas as $venda) {
            $semestre = $this->getSemestrePeloMes(substr($venda['mes'], 0, 2)) . '/' . substr($venda['mes'], 3);
            if (isset($vendasSemestrais[$semestre]) === false) {
                $vendasSemestrais[$semestre] = array(
                        'semestre' => $semestre,
                        'itens' => 0,
                        'valor' => 0
                );
            }

            $vendasSemestrais[$semestre]['itens'] += $venda['itens'];
            $vendasSemestrais[$semestre]['valor'] += $venda['valor'];
        }

        $this->vendasSemestrais = $vendasSemestrais;

    }


    /**
     * Calculo simples de porcentagem, regra de 3
     *
     * @param float $anterior
     * @param float $posterior
     *
     * @return float
     */
    public function getEvolucao($anterior, $posterior)
    {
        return round(((($posterior - $anterior) * 100) / $anterior), 2);

    }


    /**
     * Calculo da evolucao futura
     *
     * @param float $evolucao1
     * @param float $evolucao2
     * @param float $evolucao3
     * @param float $cenario
     *
     * @return float
     */
    public function getEvolucaoFutura($evolucao1, $evolucao2, $evolucao3, $cenario)
    {
        return round(((($evolucao3 / $evolucao1) * $evolucao2) + $cenario), 2);

    }


    /**
     * Regra de 3 simples
     *
     * @param float $vendas
     * @param float $crescimento
     *
     * @return float
     */
    public function getVendasFuturas($vendas, $crescimento)
    {
        $valor = round(((($vendas['valor'] * $crescimento) / 100) + $vendas['valor']), 2);
        $itens = round(((($vendas['itens'] * $crescimento) / 100) + $vendas['itens']), 2);

        return array(
                'valor' => $valor,
                'itens' => $itens
        );

    }


    /**
     * Seta as evolucoes no parametro $vendasSemestrais
     * @param ProjecoesDeCrescimentoController $ProjecoesDeCrescimento
     */
    public function setEvolucoesSemestrais($ProjecoesDeCrescimento)
    {
        $semestres = array_reverse($this->semestres);
        $projecoes = array();
        foreach ($semestres as $k => $v) {
            $mesmoSemestreAnoAnterior = $this->getMesmoSemestreAnoAnterior($v);

            // Quando nùo tem dados para comparaùùo da evoluùùo, semestres mais antigos.
            if (isset($this->vendasSemestrais[$mesmoSemestreAnoAnterior]) === false) {
                $this->vendasSemestrais[$v]['evolucao'] = false;

                // Quando tem dados para comparaùùo e sùo semestres fechados, anteriores ao atual.
            } else if ($this->ehSemestreAnterior($v, time()) === true && isset($this->vendasSemestrais[$v]) === true) {
                $this->vendasSemestrais[$v]['evolucao'] = $this->getEvolucao($this->vendasSemestrais[$mesmoSemestreAnoAnterior]['valor'], $this->vendasSemestrais[$v]['valor']);

                // Semestres em aberto, atual ou fututos.
            } else {
                $projecao = $ProjecoesDeCrescimento->getProjecaoDoSemestre($v);
                $projecoes[$v] = $projecao;
                $evolucao = $this->getEvolucaoFutura($this->vendasSemestrais[$semestres[($k - 3)]]['evolucao'], $this->vendasSemestrais[$semestres[($k - 2)]]['evolucao'], $this->vendasSemestrais[$semestres[($k - 1)]]['evolucao'], $projecao);
                // Semestre atual.
                if (isset($this->vendasSemestrais[$v]) === true) {
                    $vendasFuturas = $this->getVendasFuturas($this->vendasSemestrais[$semestres[($k - 2)]], $evolucao);

                    $this->vendasSemestrais[$v]['itens'] = $vendasFuturas['itens'];
                    $this->vendasSemestrais[$v]['valor'] = $vendasFuturas['valor'];
                    $this->vendasSemestrais[$v]['evolucao'] = $evolucao;
                    $this->vendasSemestrais[$v]['projecao'] = $projecao;

                    // Semestres futuros.
                } else {
                    $vendasFuturas = $this->getVendasFuturas($this->vendasSemestrais[$this->semestres[($k - 2)]], $evolucao);

                    $this->vendasSemestrais[$v] = array(
                            'semestre' => $v,
                            'itens' => $vendasFuturas['itens'],
                            'valor' => $vendasFuturas['valor'],
                            'evolucao' => $evolucao,
                            'projecao' => $projecao
                    );
                }//end if
            }//end if
        }//end foreach

        Cupcake::set('projecoes', $projecoes);

    }


    /**
     * Retorna o mesmo semestre do ano anterior
     *
     * @param string $semestre
     * @return string
     */
    public function getMesmoSemestreAnoAnterior($semestre)
    {
        $semestre = explode('/', $semestre);
        return $semestre[0] . '/' . ($semestre[1] - 1);

    }


    /**
     * Verifica se o semestre informado ù
     *
     * @param string $semestre
     * @param int $time
     */
    public function ehSemestreAnterior($semestre, $time)
    {
        $semestre = explode('/', $semestre);
        $timeSemestre = mktime(null, null, null, ($semestre[0] === '1') ? 6 : 12, ($semestre[0] === '1') ? 30 : 31, $semestre[1]);
        if ($timeSemestre <= $time) {
            return true;
        }

    }


    /**
     * retorna o primeiro mes do semestre informado
     *
     * @param int $semestre
     * @return number
     */
    public function getMesPeloSemestre($semestre)
    {
        if ($semestre === 1) {
            return 1;
        } else {
            return 7;
        }

    }


    /**
     * Registra as contas de compra semestrais
     *
     * @param array $request
     */
    public function setCotasDeCompraSemestrais($request)
    {
        $margem = $this->getMargemCentroDeLucro($request);
        foreach ($this->vendasSemestrais as $k => $vendasSemestrais) {
            $this->vendasSemestrais[$k]['cotaCompra'] = round((($this->vendasSemestrais[$k]['valor'] * $margem) / 100), 2);
        }

    }


    /**
     * Retorna a margem de um centro de lucro
     *
     * @param array $request
     * @return number
     */
    public function getMargemCentroDeLucro($request)
    {
        if (isset($request['centroLucro']) === true && isset($this->margemCompra[$request['centroLucro']]) === true) {
            return $this->margemCompra[$request['centroLucro']];
        } else {
            return $this->margemCompra[0];
        }

    }


    /**
     * Retorna os meses base de um semestre
     *
     * @param int $semestre
     * @return array
     */
    public function getMesesBase($semestre)
    {
        if ($semestre === '1') {
            return array(
                    '01',
                    '02',
                    '03',
                    '04',
                    '05',
                    '06'
            );
        } else {
            return array(
                    '07',
                    '08',
                    '09',
                    '10',
                    '11',
                    '12'
            );
        }

    }


    /**
     * Retorna os meses do ano
     *
     * @return array
     */
    public function getMeses()
    {
        return array(
                '01' => 'Janeiro',
                '02' => 'Fevereiro',
                '03' => 'MarÁo',
                '04' => 'Abril',
                '05' => 'Maio',
                '06' => 'Junho',
                '07' => 'Julho',
                '08' => 'Agosto',
                '09' => 'Setembro',
                '10' => 'Outubro',
                '11' => 'Novembro',
                '12' => 'Dezembro'
        );

    }

}
