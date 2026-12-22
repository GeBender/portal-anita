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

class RetPgtoCEF extends Model
{

    public $header = array();

    public $pagamentos = array();

    public $footer = array();


    public function __construct($data)
    {
        $this->header[] = array_shift($data);
        $this->header[] = array_shift($data);

        array_pop($data);
        $this->footer[] = array_pop($data);
        $this->footer[] = array_pop($data);
        array_reverse($this->footer);

        $this->pagamentos = $data;

    }


    public function linha($data, $linha)
    {
        if ($data === 'header') {
            return $this->header[$linha];
        } else if ($data === 'footer') {
            return $this->footer[$linha];
        }

        return $this->data[$linha];

    }


    public function part($data, $linha, $ini, $fim=false)
    {
        return trim(substr($this->linha($data, ($linha - 1)), ($ini - 1), $fim));

    }


    public function partHeader($linha, $ini, $fim=false)
    {
        return trim(substr($this->linha('header', ($linha - 1)), ($ini - 1), $fim));

    }


    public function partPagamento($linha, $ini, $fim=false)
    {
        return trim(substr($linha, ($ini - 1), $fim));

    }


    public function dateFormat($data)
    {
        return substr($data, 0, 2) . '/' . substr($data, 2, 2) . '/' . substr($data, 4);

    }


    public function nextPay()
    {
        $next = each($this->pagamentos);
        each($this->pagamentos);

        return $next;

    }


    public function getNomeDaEmpresa()
    {
        return $this->partHeader(1, 73, 30);

    }


    public function  getDataGeracaoArquivo()
    {
        $data = $this->partHeader(1, 144, 8);
        return $this->dateFormat($data);

    }


    public function  getFavorecido($pagamento)
    {
        return $this->partPagamento($pagamento, 44, 30);

    }


    public function  getTitulo($pagamento)
    {
        return $this->partPagamento($pagamento, 74, 19);

    }


    public function  getValor($pagamento)
    {
        return (float) ($this->partPagamento($pagamento, 105, 30) / 100);

    }


    public function getDataPagamento($pagamento)
    {
        return $this->dateFormat($this->partPagamento($pagamento, 94, 8));

    }


}
