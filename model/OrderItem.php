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

class OrderItemModel extends Model
{
  public $db = "4";
  public $table = "anitaonline.site_item_compra";
  public $PK = array(
          'itc_id'
  );
  public $order = "itc_id";
  public $direction = "DESC";
  public $pageSize = 100;

  public $itc_id;
	public $com_id;
	public $pro_id;
	public $itc_valor;
	public $itc_desconto;
	public $itc_nome;
	public $itc_tamanho;
	public $itc_qtde;
	public $itc_disponivel;
	public $itc_cor_saci;
	public $itc_cor_site;
	public $itc_codigo_interno;
	public $itc_codigo_barras;
	public $itc_obs;
	public $itc_status;
	public $itc_pendencia_lojas;
	public $itc_qtde_encontrado = 0;
	public $itc_qtde_recebido = 0;
	public $itc_reservado = 0;
	public $itc_data;
	public $itc_presente = false;
	public $itc_loja;
	public $itc_data_edicao;
	public $itc_usr_edicao = 0;
	public $itc_trocado = 0;
	public $itc_ref_fabricante;
	public $itc_foto;

	public function getInternalCode() {
		return $this->itc_codigo_interno;
	}

	public function getCodeBar() {
		return (string) $this->itc_codigo_barras;
	}

	public function getSku() {
		return $this->getCodeBar();
	}

	public function getBrokenStores() {
		return explode(',', $this->itc_pendencia_lojas);
		foreach ($broken as $k => $v) {
			$broken[$k] = (int) $v;
		}

		return $broken;
	}

	public function getAvailiableStores() {
		$stores = Cupcake::$conf['lojas-separacao'];
		$broken = $this->getBrokenStores();
		return array_diff($stores, $broken);
	}

	public function defineStore($availiableStock) {
		$availiableStores = $this->getAvailiableStores();
		$stores = array_intersect($availiableStores, $availiableStock);

		$this->itc_loja = (int) array_shift($stores);
	}

	public function route() {
		return $this->itc_loja;
	}

	public function hydrateFromFbits(FbitsOrder $FbitsOrder, FbitsProduct $FbitsProduct, array $photos) {
		$dateTime = new DateTime(date('Y-m-d H:i:s')); 
		$date = $dateTime->format('U'); 

		$this->com_id = $FbitsOrder->getId();
		$this->itc_valor = $FbitsProduct->getPriceTo();
		$this->itc_desconto = $FbitsProduct->getProportionalDiscount();
		$this->itc_nome = $FbitsProduct->getName();
		$this->itc_tamanho = $FbitsProduct->getSize();
		$this->itc_qtde = '1';
		$this->itc_disponivel = ($this->route()) ? 'Sim' : utf8_decode('Não');
		$this->itc_cor_saci = $FbitsProduct->getColorCode();
		$this->itc_cor_site = $FbitsProduct->getColorName();
		$this->itc_codigo_interno = $FbitsProduct->getInternalCode();
		$this->itc_codigo_barras = $FbitsProduct->getSku();
		$this->itc_status = ($this->route()) ? utf8_decode('Aguardando separação') : utf8_decode('Produto indisponível');
		$this->itc_data = $FbitsOrder->getDateTime();
		$this->itc_data_edicao = $date;
		$this->itc_foto = (count($photos)) ? $photos[0]->getUrl() : false;
	}
}
