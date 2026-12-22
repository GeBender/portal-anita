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
Requirer::file('model.Ranking');

class RankingDetalhado extends Ranking
{

  public $lojaId;
  public $metaId;
  public $meta;
  public $vendedores;
  public $dados = [];
  public $dadosCompara = [];
  public $fatorMultiplicador = false;
  public $ajusteProjecao = false;

  public function __construct($metaId, $lojaId, $dia, $mes, $ano)
  {
    parent::__construct($dia, $mes, $ano);

    $this->setMetaId($metaId);
    $this->setLojaId($lojaId);
  }

  public function setMetaId($metaId)
  {
    $this->metaId = $metaId;
  }

  public function getMetaId()
  {
    return $this->metaId;
  }

  public function getMeta()
  {
    return $this->meta;
  }

  public function getVendedores()
  {
    return $this->vendedores;
  }

  public function setAjusteProjecao($v)
  {
    $this->ajusteProjecao = $v;
  }

  public function getAjusteProjecao()
  {
    return $this->ajusteProjecao;
  }

  public function setLojaId($lojaId)
  {
    $this->lojaId = $lojaId;
  }

  public function getLojaId()
  {
    return str_pad($this->lojaId, 2, '0', STR_PAD_LEFT);
  }

  public function setMeta($meta)
  {
    $this->meta = $meta;
  }

  public function setVendedores($vendedores)
  {
    $this->vendedores = $vendedores;
  }

  public function setDados($dados)
  {
    $this->dados = $dados;
  }

  public function setDadosCompara($dados)
  {
    $this->dadosCompara = $dados;
  }

  public function getDadosTotais($tipo, $campo)
  {
    $total = 0;
    foreach ($this->$tipo as $v) {
      $total += $v[$campo];
    }

    return $total;
  }

  public function getTotal($campo = 'valor')
  {
    return $this->getDadosTotais('dados', $campo);
  }

  public function getTotalPorVendedor($campo = 'valor')
  {
    return ($this->getTotal($campo) / $this->getVendedores());
  }

  public function getTotalCompara($campo = 'valor')
  {
    return $this->getDadosTotais('dadosCompara', $campo);
  }

  public function getTotalComparaPorVendedor($campo = 'valor')
  {
    return ($this->getDadosTotais('dadosCompara', $campo) / $this->getVendedores());
  }

  public function viewAlcanceDaProjecao()
  {
    return number_format($this->getAlcanceDaProjecao(), 1, ',', '.') . '%';
  }

  public function getAlcanceDaProjecao()
  {
    $meta = $this->getProjecao();
    $valor = $this->getTotal('valor');

    return $this->getAlcance($meta, $valor);
  }

  public function getAlcance($meta, $valor)
  {
    return ($meta > 0) ? (($valor * 100) / $meta) : 0;
  }

  public function getFatorMultiplicador()
  {
    if ($this->fatorMultiplicador === false) {
      $this->defineFatorMultiplicador();
    }
    return $this->fatorMultiplicador;
  }

  public function defineFatorMultiplicador()
  {
    if ((int) $this->getMeta() == 0) {
      return 0;
    }
    $crescimento = ($this->getMeta() - $this->getTotalCompara('valor'));
    $fatorMultiplicador = ($this->getTotalCompara('valor') > 0) ? (($crescimento * 100) / $this->getTotalCompara('valor')) : 0;

    $fatorMultiplicador = ($fatorMultiplicador == -100) ? 0 : $fatorMultiplicador;
    $this->setFatorMultiplicador($fatorMultiplicador);
  }

  public function setFatorMultiplicador($fatorMultiplicador)
  {
    $this->fatorMultiplicador = $fatorMultiplicador;
  }

  public function getMetaPorVendedor()
  {
    return ($this->getMeta() / $this->vendedores);
  }

  public function getMetaDoDia()
  {
    $compara = $this->getTotalDiaCompara('valor');
    $crescimento =  (($compara * $this->getFatorMultiplicador()) / 100);
    return $compara + $crescimento;
  }

  public function setInfo($meta, $vendedores, $dados, $dadosCompara)
  {
    $this->setMeta($meta);
    $this->setVendedores($vendedores);
    $this->setDados($dados);
    $this->setDadosCompara($dadosCompara);
  }

  public function setInfoMes($meta, $vendedores, $dadosDAO, $comparaDAO = false)
  {
    $comparaDAO = ($comparaDAO === false) ? $dadosDAO : $comparaDAO;
    $vendasMes = $dadosDAO->getDetalhado($this->getDataInicial('Ymd'), $this->getDataFinal('Ymd'), $this->getLojaId());

    $vendasMesCompara = $comparaDAO->getDetalhado($this->getDataComparaInicial('Ymd', false), $this->getDataComparaFinal('Ymd', false), $this->getLojaId());
    $this->setInfo($meta, $vendedores, $vendasMes, $vendasMesCompara);
  }

  public function setInfoAcumulado($meta, $vendedores, $dadosDAO, $comparaDAO = false)
  {
    $comparaDAO = ($comparaDAO === false) ? $dadosDAO : $comparaDAO;
    $vendasMes = $dadosDAO->getDetalhado($this->getDataInicial('Ymd'), $this->getDataDia('Ymd'), $this->getLojaId());
    $vendasMesCompara = $comparaDAO->getDetalhado($this->getDataComparaInicial('Ymd'), $this->getDataDiaCompara('Ymd'), $this->getLojaId());
    $diasNoMes = $this->getDiasDoMes();

    $meta = (($meta / $diasNoMes) * $this->getDia());
    $this->setInfo($meta, $vendedores, $vendasMes, $vendasMesCompara);
  }

  public function setInfoDia($meta, $vendedores, $dadosDAO, $comparaDAO = false)
  {
    $comparaDAO = ($comparaDAO === false) ? $dadosDAO : $comparaDAO;
    $vendasMes = $dadosDAO->getDetalhado($this->getDataDia('Ymd'), $this->getDataDia('Ymd'), $this->getLojaId());
    $vendasMesCompara = $comparaDAO->getDetalhado($this->getDataDiaCompara('Ymd'), $this->getDataDiaCompara('Ymd'), $this->getLojaId());

    $diasNoMes = $this->getDiasDoMes();
    $meta = ($meta / $diasNoMes);

    $this->setInfo($meta, $vendedores, $vendasMes, $vendasMesCompara);
  }

  public function viewCurrency($currency)
  {
    return number_format($currency, 2, ',', '.');
  }

  public function viewMeta()
  {
    return $this->viewCurrency($this->meta);
  }

  public function viewMetaPorVendedor()
  {
    return $this->viewCurrency($this->getMetaPorVendedor());
  }

  public function viewValor()
  {
    return number_format($this->valor, 2, ',', '.');
  }

  public function viewFatorMultiplicador()
  {
    $fatorMultiplicador = $this->getFatorMultiplicador();
    $fatorMultiplicador = ($fatorMultiplicador != 0 && (int) $fatorMultiplicador != 100) ? number_format($fatorMultiplicador, 1, ',', '') : $fatorMultiplicador;

    return strstr((string) $fatorMultiplicador, ',0') ? str_replace(',0', '', $fatorMultiplicador) : $fatorMultiplicador;
  }

  public function viewAlcanceDaProjecaoDoVendedor($codVendedor)
  {
    return number_format($this->getAlcanceDaProjecaoDoVendedor($codVendedor), 1, ',', '.') . '%';
  }

  public function getAlcanceDaProjecaoDoVendedor($codVendedor)
  {
    $meta = $this->getProjecaoPorVendedor();
    $valor = $this->getValorDoVendedor('valor', $codVendedor);
    return $this->getAlcance($meta, $valor);
  }

  public function getAlcanceDaMetaDoVendedor($codVendedor, $meta)
  {
    $valor = $this->getValorDoVendedor('valor', $codVendedor);
    return $this->getAlcance($meta, $valor);
  }

  public function viewAlcance($valor)
  {
    $meta = $this->getMeta();
    return number_format($this->getAlcance($meta, $valor), 1, ',', '.') . '%';
  }

  public function viewAlcanceCompara($valor)
  {
    $alcanceCompara = $this->getAlcanceCompara($valor);
    if ((int) round($alcanceCompara, 0) === -100) {
      $alcanceCompara = 0.00;
    }

    return number_format($alcanceCompara, 1, ',', '.') . '%';
  }

  public function getAlcanceCompara($valor)
  {
    $meta = ($this->getTotal('valor') - $valor);
    return ($meta == -100) ? 0 : $this->getAlcance($valor, $meta);
  }

  public function viewTendenciaDaMetaDoVendedor($codVendedor, $meta)
  {
    return number_format($this->getTendenciaDaMetaDoVendedor($codVendedor, $meta), 2, ',', '.');
  }

  public function getTendenciaDaMetaDoVendedor($codVendedor, $meta)
  {
    $alcance = $this->getAlcanceDaProjecaoDoVendedor($codVendedor, $meta);

    return $this->getTendencia($alcance, $meta);
  }

  public function getTendencia($alcance, $meta)
  {
    $diferencaDoAlcance = ($alcance - 100);
    $diferencaDaTendencia = (($diferencaDoAlcance * $meta) / 100);
    $tendencia = $diferencaDaTendencia + $meta;

    return $tendencia;
  }

  public function getTendenciaDaMeta($meta)
  {
    $alcance = $this->getAlcanceDaProjecao();
    // $meta = $this->getMeta();

    return $this->getTendencia($alcance, $meta);
  }

  public function viewTendenciaDaMeta($meta)
  {
    return number_format($this->getTendenciaDaMeta($meta), 2, ',', '.');
  }

  public function getValorDoVendedor($campo, $codVendedor)
  {
    foreach ($this->dados as $v) {
      if ($v['cod_vendedor'] == $codVendedor) {
        return $v[$campo];
      }
    }
  }

  public function defineProjecao($valor)
  {
    $diferenca = (($valor * $this->getFatorMultiplicador()) / 100);
    $projecao = ($diferenca + $valor);
    if ($this->ajusteProjecao !== false) {
      $projecao = ($projecao * ($this->ajusteProjecao / 100));
    }

    return $projecao;
  }

  public function getProjecao()
  {
    $valor = ($this->getMeta() == 0) ? 0 : $this->getTotalCompara('valor');
    if ($valor == 0) {
      $unixDate = $this->getUnixDate($this->getDia(), $this->getMes(), $this->getAno());

      return $this->meta * $this->vendedores;
      // $valor = $this->getComparaSimples() * $this->vendedores;
    }

    return ($this->getMeta() > 0) ? $this->defineProjecao($valor) : 0;
  }

  public function getProjecaoPorVendedor()
  {
    $valor = $this->getTotalComparaPorVendedor('valor');
    if ($valor == 0) {
      return $this->meta / $this->vendedores;
      $valor = $this->getComparaSimples();
    }
    return $this->defineProjecao($valor);
  }

  public function getComparaSimples()
  {
    $unixDate = $this->getUnixDate($this->getDia(), $this->getMes(), $this->getAno());
    $diasNoMes = date('t', $unixDate);
    $diaDoMes = date('d', $unixDate);
    $mediaPorDia = ($this->meta / $diasNoMes);

    $comparaSimples = ($mediaPorDia * $diaDoMes);
    return $comparaSimples;
  }
}
