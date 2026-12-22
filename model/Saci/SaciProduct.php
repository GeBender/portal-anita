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

Requirer::file('model.Saci.SaciStock');

class SaciProduct
{

	const PRODUCT_SITE_LIVE = '1 year';

	public $siteStock;
	public $last_change_date;
	public $colors;
	public $stores;

	/** Atributos vindos do Saci WebService **/
	public $codigo_produto;
    public $nome_produto;
    public $descricao_produto;
    public $nome_unidade;
    public $codigo_fabricante;
    public $referencia_fabricante;
    public $codigo_centro_lucro;
    public $codigo_departamento;
    public $codigo_grupo;
    public $peso_liquido;
    public $peso_bruto;
    public $aliq_ip;
    public $campo_livre1;
    public $campo_livre2;
    public $campo_livre3;
    public $campo_livre4;
    public $garantia;
    public $tipo_garantia;
    public $qtty_embalagem_fechada;
    public $estoque_minimo;
    public $codigo_ncm;
    public $estoque = [];

	public function isValid() {
		return (count($this->stock()) > 0) ? true : false;
	}

    public function setInternalCode($internalCode) {
    	$this->codigo_produto = $internalCode;
    }

    public function setLastChangeDate($date) {
    	$this->last_change_date = $date;
    }

    public function isOld() {
    	return ($this->getTimeLastChange() < $this->getTimeExpiration()) ? true : false;
    }

    public function getTimeLastChange() {
    	$lastChange = $this->getLastChangeDate();
    	$year = substr($lastChange, 0, 4);
    	$month = substr($lastChange, 4, 2);
    	$day = substr($lastChange, 6);
		
		$time = strtotime($year.'-'.$month.'-'.$day);
		return $time;
    }

    public function getName() {
    	return $this->nome_produto;
    }

    public function getLastChangeDate() {
    	return $this->last_change_date;
    }

    public function getTimeExpiration() {
        return strtotime('-' . self::PRODUCT_SITE_LIVE);
    }

    public function setReservedOrderItems(OrderItemCollection $OrderItemCollection) {
    	foreach ($OrderItemCollection->products() as $OrderItem) {
    		foreach ($this->stock() as $k => $SaciStock) {
    			
    			if ($SaciStock->getSku() === $OrderItem->getSku()) {
    				// 
    			}
    		}
    	}
    }

    public function stock() {
    	return $this->estoque;
    }

    public function createStockCollection() {
    	$this->estoque = new SaciStockCollection();
    }

    public function setStock($k, SaciStock $SaciStock) {
    	$this->estoque[$k] = $SaciStock;
    }

	public function siteStock() {
		if ($this->siteStock === null) {
			$this->defineSiteStock();
		}
		return $this->siteStock;
	}

	public function colorStock($color) {
		if ($this->siteStock === null) {
			$this->defineSiteStock();
		}
		$colorStock = [];
		foreach ($this->siteStock as $stock) {
			if ($stock->getColor() === $color) {
				if (isset($colorStock[$stock->getGrade()]) === false) {
					$colorStock[$stock->getSize()] = 0;
				}
				$colorStock[$stock->getSize()] += $stock->getQuantity();
			}
		}
		return $colorStock;
	}

	public function colors($site=false) {
		if ($this->colors === null) {
			$this->defineColors($site);
		}
		return $this->colors;
	}

	public function stores($site=false) {
		if ($this->stores === null) {
			$this->defineStores($site);
		}
		return $this->stores;
	}

	public function skuSiteStock($sku) {
		$siteStock = new SaciStock($sku);
		foreach ($this->siteStock() as $k => $SaciStock) {
			if($k == $sku) {
				$siteStock = $SaciStock;
			}
		}
		return $siteStock;
	}

	public function defineColors($site=false) {
		$this->colors = [];
		$allStock = ($site) ? $this->siteStock() : $this->stock();
		foreach ($allStock as $k => $stock) {
			$color = $stock->getColor();
			if (isset($this->colors[$color]) === false) {
				$this->colors[$color] = $stock;
			}
		}
	}

	public function getColorFromSku($sku) {
		foreach ($this->stock() as $stock) {
			if ($sku == $stock->getSku()) {
				return $stock->getColor();
			}
		}
	}

	public function defineStores($site=false) {
		$this->stores = [];
		$allStock = ($site) ? $this->siteStock() : $this->stock();
		foreach ($allStock as $k => $stock) {
			$store = $stock->getStoreCode();
			if (isset($this->stores[$store]) === false) {
				$this->stores[$store] = $stock;
			}
		}
	}

	public function getSkuFromColorAndSize($color, $size) {
		foreach ($this->stock() as $stock) {
			if ($color == $stock->getColor() and $size == $stock->getSize()) {
				return $stock->getSku();
			}
		}
	}

	public function getAvailiableStores($sku) {
		$stores = [];
		foreach ($this->stock() as $stock) {
			if ($stock->getSku() === $sku && $stock->getStock() > 0) {
				$stores[] = $stock->getStoreCode();
			}
		}
		return $stores;
	}

	public function defineSiteStock()
	{
		$this->siteStock = [];
		foreach ($this->stock() as $k => $stock) {
			$storeCode = $stock->getStoreCode();
			$codeBar = $stock->getCodeBar();

			if (in_array($storeCode, Cupcake::$conf['lojas-venda-site']) === true) {
				if (isset($this->siteStock[$codeBar]) === false) {
					$this->siteStock[$codeBar] = new SaciStock($stock->getSku());
					$this->siteStock[$codeBar]->cloneStock($stock);
				} else {
					$this->siteStock[$codeBar]->addQuantity($stock->getQuantity());
					$this->siteStock[$codeBar]->addReservedQuantity($stock->getReservedQuantity());
				}
				$this->siteStock[$codeBar]->decreaseQuantity(Cupcake::$conf['ajuste-estoque-loja'][$storeCode]);
			}
		}
		$this->applyStockSafetyMargin();
	}


	public function applyStockSafetyMargin() {
		foreach ($this->siteStock() as $k => $v) {
			$this->siteStock[$k]->decreaseQuantity(Cupcake::$conf['ajuste-estoque-site']);
		}
	}

	public function sumSiteStock() {
		$sum = 0;
		foreach ($this->siteStock() as $k => $v) {
			$sum += $this->siteStock[$k]->getStock();
		}
		return $sum;
	}

	public function getInternalCode() {
		return trim($this->codigo_produto);
	}

	public function getSkuColor($sku) {
		$stock = $this->getSkuStock($sku);
		return ($stock !== false) ? $stock->getColor() : false;
	}

	public function getSkuGrade($sku) {
		$stock = $this->getSkuStock($sku);
		return ($stock !== false) ? $stock->getGrade() : false;
	}

	public function getSkuSize($sku) {
		$stock = $this->getSkuStock($sku);
		return ($stock !== false) ? $stock->getSize() : false;
	}

	public function getSkuStock($sku) {
		foreach ($this->stock() as $stock) {
			if ($stock->getSku() === $sku) {
				return $stock;
			}
		}
		return false;
	}

	public function getPrice() {
		$biggest = $this->aStock()->getPrice();
		foreach ($this->stock() as $stock) {
			$biggest = ($stock->getPrice() > $biggest) ? $stock->getPrice() : $biggest;
		}
		return $biggest;
	}

	public function getPromotionPrice() {
		return $this->aStock()->getPromotionPrice();
	}

	public function getWholesalePrice() {
		return $this->aStock()->getWholesalePrice();
	}

	public function aStock() {
		return $this->estoque[0];
	}

	public function xmlToWsGet($internalCode) {
        $xml = utf8_decode("<dados>
            <codigo_produto>".$internalCode."</codigo_produto>
            <nome></nome>
            <referencia_fabricante></referencia_fabricante>
            </dados>");
 
        return $xml;
    }

    public function xmlToWsValidate($internalCode) {
        $xml = utf8_decode("<dados>
            <codigo_produto>".$internalCode."</codigo_produto>
            </dados>");
 
        return $xml;
    }

}
