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

class FbitsProductImage
{
    /** Atributos vindos da API Fbits **/
    public $idImagem;
    public $nomeArquivo;
    public $url;
    public $ordem;
    public $estampa = true;
    public $exibirMiniatura = true;

    public $formato = 'jpg';
    public $base64;

    public function setOrder($order) {
        $this->ordem = $order;
    }

    public function setBase64($base64) {
        $this->base64 = $base64;
    }

    public function getUrl() {
        return substr($this->url, 0, strpos($this->url, '?'));
    }

    public function toArray() {
        return [
            'base64' => $this->base64,
            'formato' => 'jpg',
            'exibirMiniatura' => $this->exibirMiniatura,
            'estampa' => $this->estampa,
            'ordem' => $this->ordem
        ];
    }

    public function toJson() {
        return json_encode($this->toArray());
    }
}