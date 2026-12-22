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

Requirer::file('model.Fbits.FbitsUpdater');
Requirer::file('model.Fbits.FbitsStock');
Requirer::file('model.Fbits.FbitsPrice');
Requirer::file('model.Fbits.FbitsProductCollection');
Requirer::file('model.Saci.SaciProductCollection');

class FbitsStockUpdater extends FbitsUpdater
{
	public $saciProductCollection;
	public $prices = [];
	public $stock = [];

	public $logPage = 0;
	public $logStatus = [];
	public $logRemoved = 0;
	public $logInvalidSaci = 0;
	
	public $logProductStock = [];
	public $logSkuStock = [];
	public $logPrice = [];
		
    public $logStart;
	public $lastLog;
	public $debug = false;

	public function __construct($echoAndFlush=true) {
		parent::__construct($echoAndFlush);

		$this->resetSaciProductCollection();
		$this->setupLogParams();
	}

	public function debug() {
		$this->debug = true;
	}

	public function isDebugging() {
		return $this->debug;
	}

	public function saciProductCollection() {
		return $this->saciProductCollection;
	}

	public function stock() {
		return $this->stock;
	}

	public function prices() {
		return $this->prices;
	}

	public function resetSaciProductCollection() {
		$this->saciProductCollection = new SaciProductCollection();;
	}

	public function setupLogParams() {
		$this->logPage = (isset($_GET['logPage'])) ? $_GET['logPage'] : 0;
		$this->logRemoved = (isset($_GET['logRemoved'])) ? $_GET['logRemoved'] : 0;
		$this->logInvalidSaci = (isset($_GET['logInvalidSaci'])) ? $_GET['logInvalidSaci'] : 0;

		$this->inflateLogStatus(@$_GET['logActive'], @$_GET['logInactive']);
		$this->inflateLogProductStock(@$_GET['logProductStockUpdated'], @$_GET['logProductStockRight']);
		$this->inflateLogSkuStock(@$_GET['logSkuStockUpdated'], @$_GET['logSkuStockRight']);
		$this->inflateLogPrice(@$_GET['logPriceDown'], @$_GET['logPriceUp'], @$_GET['logPriceRight']);

		$date = new DateTime();
		$this->logStart = (isset($_GET['logStart'])) ? $date->setTimestamp($_GET['logStart']) : new DateTime();
	}
    
	public function listFbitsProducts($i, FbitsAPI $FbitsAPI) {
		$this->resetSaciProductCollection();
		$this->echoIfDebug('Solicitada página : '.$i.' para Fbits<br/>');
        $list = $FbitsAPI->getProducts($i);
		$this->logPage();
		$this->echoAndFlush('<ul><li><h2>Listando SKUs na Fstore: Página '.$this->getLogPage().' com '.count($list->products()).' itens</h2></li></ul>');
        $this->echoIfDebug('Pgina : '.$i.' entregue pela Fbits<br/>');

		return $list;
	}

    public function echoOngoingLite() {
        $this->echoAndFlush('<ul><ul><li><h3 style="margin-top:-17px;">Andamento: 
                    Ativos: <span style="color:blue">'.$this->getLogActive().'</span> |
                    Inválidos Saci: <span style="color:red">'.$this->getLogInvalidSaci().'</span>
                    Produtos com estoque atualizado: <span style="color:red">'.$this->getLogProductStockUpdated().'</span> |
                    SKUs com estoque atualizado: <span style="color:red">'.$this->getLogSkuStockUpdated().'</span> |
                    Tempo de execução: <span style="color:green">'.$this->getLogTime().'</span> |
                    Em : <span style="color:green">'.date('d-m-Y - H:i:s').'</span>
                </h3></li></ul></ul>');
    }

	public function echoOngoing() {
		$this->echoAndFlush('<ul><ul><li><h3 style="margin-top:-17px;">Andamento: 
					Ativos: <span style="color:blue">'.$this->getLogActive().'</span> |
					Inativos: <span style="color:gray">'.$this->getLogInactive().'</span> |
					Removidos: <span style="color:red">'.$this->getLogRemoved().'</span> |
					Inválidos Saci: <span style="color:red">'.$this->getLogInvalidSaci().'</span></h3></li>
				<li><h3 style="margin-top:-17px;">
					Produtos com estoque atualizado: <span style="color:red">'.$this->getLogProductStockUpdated().'</span> |
					SKUs com estoque atualizado: <span style="color:red">'.$this->getLogSkuStockUpdated().'</span> |
					Baixa de preços: <span style="color:blue">'.$this->getLogPriceDown().'</span> |
					Alta de preços: <span style="color:orange">'.$this->getLogPriceUp().'</span></h3></li>
				<li><h3 style="margin-top:-17px;">
					Produtos com estoque correto: <span style="color:black">'.$this->getLogProductStockRight().'</span> |
					SKUs com estoque correto: <span style="color:blue">'.$this->getLogSkuStockRight().'</span> |
					Preços corretos: <span style="color:black">'.$this->getLogPriceRight().'</span></h3></li>
                <li><h3 style="margin-top:-17px;">Tempo de execução: <span style="color:green">'.$this->getLogTime().'</span> | 
                    Em : <span style="color:green">'.date('d-m-Y - H:i:s').'</span> | 
                    Total Memory: <span style="color:red">'.round((memory_get_usage()/1048576),2).'M </span> |
                    Script Memory: <span style="color:red">'.round((memory_get_peak_usage()/1048576),2).'M </span> | 
                    Updater Size: <span style="color:red">'.round((strlen(serialize($this)) /1e+6),2).'M</span> | 
                    Memory Limit: <span style="color:red">'.ini_get('memory_limit').'</span>
				</h3></li></ul></ul>');
        // var_dump($this);
	}

	public function getLogTime() {
		$now = new DateTime();
		$interval = date_diff($this->getLogStart(), $now);
		return $interval->format('%h:%i:%s');
	}

	public function getSaciProduct($internalCode, SqldadosPrdDAO $SqldadosPrdDAO, SaciWS $SaciWS) {
        $SaciProduct = $this->saciProductCollection()->get($internalCode);
        if ($SaciProduct === false) {
            $this->echoIfDebug('Solicitado produto : '.$internalCode.' para o Saci<br/>');
			$SaciProduct = $SaciWS->getProduct($internalCode, $SqldadosPrdDAO);
            $this->echoIfDebug('Produto : '.$internalCode.' entregue pelo Saci<br/>');
			if($SaciProduct !== false) {
				$this->saciProductCollection()->add($SaciProduct);
			}
		}
        
        return $this->saciProductCollection()->get($internalCode);
	}

	public function addSaciProduct(SaciProduct $SaciProduct) {
		$this->saciProductCollection->add($SaciProduct);
	}

	public function addStockFromSaci($sku, SaciStock $SaciStock) {
		$this->stock[$sku] = new FbitsStock($SaciStock->getQuantity(), $SaciStock->getReservedQuantity(), $SaciStock->getArea());
	}

	public function addPrice($sku, $priceFrom, $priceTo) {
		$this->prices[] = new FbitsPrice($sku, $priceFrom, $priceTo);
	}

	public function getQuantity() {
		return count($this->stock);
	}

    public function triggerStockAt($trigger = false, $FbitsAPI) {
    	if (count($this->stock()) > 0 && (count($this->stock()) === $trigger || $trigger === false)) {
            $this->echoIfDebug('Enviando lote de estoque para Fbits');
            $json = $this->getStockToUpdate();
            // var_dump($json);
            $updatedStock = $FbitsAPI->putStock($json); // Aqui, atualiza estoque de 50 SKUs

			$this->echoAndFlush('<ul><ul><li><h3>' . count($this->stock()) . ' SKUs enviados para atualização de ESTOQUE na Fbits:</h3>');
			$this->echoConsolidatedStock();
            
            $this->echoAndFlush('</li></ul></ul>');
            $this->resetStock();
            $this->echoIfDebug('Lote de estoque enviado para Fbits');
            return $updatedStock;
        }
        return false;
    }

    public function triggerPriceAt($trigger = false, $FbitsAPI) {
    	if (count($this->prices()) > 0 && (count($this->prices()) === $trigger || $trigger === false)) {
            $this->echoIfDebug('Enviando lote de preços para Fbits');
            $json = $this->getPricesToUpdate();
            $updatedPrices = $FbitsAPI->putPrices($json); // Aqui, atualiza preço de 50 SKUs

			$this->echoAndFlush('<ul><li><h3>' . count($this->prices()) . ' SKUs enviados para atualização de PREÇO na Fbits:</h3>');
			$this->echoPrices();
            
            $this->echoAndFlush('</li></ul>');
            $this->resetPrices();
            $this->echoIfDebug('Lote de preços para Fbits');
            return $updatedPrices;
        }
        return false;
    }

    public function getStockToUpdate() {
        $collection = [];
        foreach ($this->stock as $sku => $stock) {
        	$collection[] = $stock->getArrayToUpdate($sku);
        }
        
        return json_encode($collection);
    }

    public function getPricesToUpdate() {
        $collection = [];
        foreach ($this->prices() as $internalCode => $price) {
	        $collection[] = $price->getArrayToUpdate();
        }

        return json_encode($collection);
    }

    public function echoPrices() {
    	$consolidated = [];
    	$this->echoAndFlush('<h4 style="margin-top:-17px;">');
    	foreach ($this->prices() as $price) {
    		if (isset($consolidated[$price->getInternalcode()]) === false) {
    			$consolidated[$price->getInternalcode()] = true;
        		$this->echoAndFlush(' | ' . $price->getInternalcode() . ': <span style="color:'.$price->getColor().'">R$ '.$price->getTo() . '</span>');
        	}
        }
        $this->echoAndFlush('</h4>');
    }

    public function echoConsolidatedStock() {
    	$consolidated = [];
    	$this->echoAndFlush('<h4 style="margin-top:-17px;">');
    	foreach ($this->stock() as $sku => $stock) {
			if (isset($consolidated[$sku]) === false) {
				$consolidated[$sku] = true;
        		$this->echoAndFlush($sku . ': ' . $stock->all() . ' | ');
        	}
        }
        $this->echoAndFlush('</h4>');
    }

    public function getStockQuantityColor($quantity) {
    	if ($quantity === 0) {
    		return 'red';
    	} else if($quantity === 1) {
    		return 'orange';
    	}
    	return 'blue';
    }

    public function resetStock() {
    	$this->stock = [];
    }

    public function resetPrices() {
    	$this->prices = [];
    }

    public function isZombie(FbitsProduct $FbitsProduct, SaciProduct $SaciProduct) {
    	$sku = $FbitsProduct->getSku();
    	return ($SaciProduct->skuSiteStock($sku)->getQuantity() === 0 && $FbitsProduct->isOld() === true && $SaciProduct->isOld() === true);
    }

    public function killProduct($internalCode, SqldadosPrdDAO $SqldadosPrdDAO, FbitsProduct $FbitsProduct, FbitsAPI $FbitsAPI) {
    	$this->echoIfDebug('Inativando produto '.$internalCode.' via SQL no Saci<br/>');
        $SqldadosPrdDAO->inactiveSite($internalCode);
        $this->echoIfDebug('Produto '.$internalCode.' inativado via SQL no Saci<br/>');

        $this->echoIfDebug('Inativando produto '.$internalCode.' na Fbits<br/>');
        $FbitsProduct->removeSiteVisibility();
        $result = $FbitsAPI->updateProduct($FbitsProduct);
        $this->echoIfDebug('Produto '.$internalCode.' inativado na Fbits<br/>');
        
        $this->logRemoved();
    }

	public function logInvalidSaci() {
		$this->echoIfDebug('Invalid saci<br/>');
    	$this->logInvalidSaci++;
    }

	public function getLogInvalidSaci() {
    	return $this->logInvalidSaci;
    }

    public function logRemoved() {
    	$this->echoIfDebug('Removed<br/>');
    	$this->logRemoved++;
    }

    public function getLogRemoved() {
    	return $this->logRemoved;
    }

    public function getLogStatus() {
    	return $this->logStatus;
    }
	
    public function getLogProducts() {
    	return count($this->logStatus);
    }

	public function logActive($internalCode) {
		$this->echoIfDebug('Active: '.$internalCode.'<br/>');
    	$this->logStatus[$internalCode] = true;
    }

    public function getLogActive() {
    	$active = 0;
    	foreach ($this->getLogStatus() as $i) {
    		if ($i === true) {
    			$active++;
    		}
    	}
    	return $active;
    }

	public function logInactive($internalCode) {
		$this->echoIfDebug('Inactive: '.$internalCode.'<br/>');
    	$this->logStatus[$internalCode] = false;
    }

    public function getLogInactive() {
    	$inactive = 0;
    	foreach ($this->getLogStatus() as $i) {
    		if ($i === false) {
    			$inactive++;
    		}
    	}
    	return $inactive;
    }

    public function getLogStock() {
    	return count($this->logProductStock);
    }

    public function getLogProductStock() {
    	return $this->logProductStock;
    }

  	public function logProductStockUpdated($internalCode) {
  		$this->echoIfDebug('Product stock updated: '.$internalCode.'<br/>');
    	$this->logProductStock[$internalCode] = false;
    }

    public function getLogProductStockUpdated() {
    	$updated = 0;
    	foreach ($this->getLogProductStock() as $i) {
    		if ($i === false) {
    			$updated++;
    		}
    	}
    	return $updated;
    }

    public function getLogSkuStock() {
    	return $this->logSkuStock;
    }

	public function logSkuStockUpdated($sku) {
		$this->echoIfDebug('SKU stock updated'.'<br/>');
    	$this->logSkuStock[$sku] = false;
    }
	
    public function getLogSkuStockUpdated() {
    	$updated = 0;
    	foreach ($this->getLogSkuStock() as $i) {
    		if ($i === false) {
    			$updated++;
    		}
    	}
    	return $updated;
    }

    public function logProductStockRight($internalCode) {
    	$this->echoIfDebug('Product stock right: '.$internalCode.'<br/>');
    	if (isset($this->logProductStock[$internalCode]) === false) {
            $this->logProductStock[$internalCode] = true;
        }
    }

    public function getLogProductStockRight() {
    	$right = 0;
    	foreach ($this->getLogProductStock() as $i) {
    		if ($i === true) {
    			$right++;
    		}
    	}
    	return $right;
    }

	public function logSkuStockRight($sku) {
		$this->echoIfDebug('SKU stock right'.'<br/>');
    	if (isset($this->logSkuStock[$sku]) === false) {
            $this->logSkuStock[$sku] = true;
        }
    }

    public function getLogSkuStockRight() {
    	$right = 0;
    	foreach ($this->getLogSkuStock() as $i) {
    		if ($i === true) {
    			$right++;
    		}
    	}
    	return $right;
    }

    public function getLogPrice() {
    	return $this->logPrice;
    }

 	public function logPriceDown($internalCode) {
 		$this->echoIfDebug('Price down: '.$internalCode.'<br/>');
    	$this->logPrice[$internalCode] = -1;
    }

    public function getLogPriceDown() {
    	$down = 0;
    	foreach ($this->getLogPrice() as $i) {
    		if ($i === -1) {
    			$down++;
    		}
    	}
    	return $down;
    }

 	public function logPriceUp($internalCode) {
 		$this->echoIfDebug('Price up: '.$internalCode.'<br/>');
    	$this->logPrice[$internalCode] = 1;
    }

    public function getLogPriceUp() {
    	$down = 0;
    	foreach ($this->getLogPrice() as $i) {
    		if ($i === 1) {
    			$down++;
    		}
    	}
    	return $down;
    }

    public function logPriceRight($internalCode) {
    	$this->echoIfDebug('Price right: '.$internalCode.'<br/>');
    	if (isset($this->logPrice[$internalCode]) === false) {
            $this->logPrice[$internalCode] = 0;
        }
    }

    public function getLogPriceRight() {
    	$right = 0;
    	foreach ($this->getLogPrice() as $i) {
    		if ($i === 0) {
    			$right++;
    		}
    	}
    	return $right;
    }

	public function setLogStart($time) {
    	return $this->logStart = $time;
    }

    public function getLogStart() {
    	return $this->logStart;
    }

    public function getTimeLogStart() {
    	return date_timestamp_get($this->logStart);
    }

    public function logPage() {
    	$this->logPage++;
    }

    public function getLogPage() {
    	return $this->logPage;
    }

    public function echoIfDebug($message) {
    	if ($this->isDebugging()) {
    		echo $message;
            flush();
    	}
    }

    public function inflateLogStatus($active = 0, $inactive = 0) {
    	for ($i=0; $i < $active; $i++) { 
    		$this->logStatus[] = true;
    	}
    	for ($i=0; $i < $inactive; $i++) { 
    		$this->logStatus[] = false;
    	}
    }

    public function inflateLogProductStock($updated = 0, $right = 0) {
    	for ($i=0; $i < $updated; $i++) { 
    		$this->logProductStock[] = false;
    	}
    	for ($i=0; $i < $right; $i++) { 
    		$this->logProductStock[] = true;
    	}
    }

    public function inflateLogSkuStock($updated = 0, $right = 0) {
    	for ($i=0; $i < $updated; $i++) { 
    		$this->logSkuStock[] = false;
    	}
    	for ($i=0; $i < $right; $i++) { 
    		$this->logSkuStock[] = true;
    	}
    }

    public function inflateLogPrice($down = 0, $up = 0, $right = 0) {
    	for ($i=0; $i < $down; $i++) { 
    		$this->logPrice[] = -1;
    	}
    	for ($i=0; $i < $up; $i++) { 
    		$this->logPrice[] = 1;
    	}
    	for ($i=0; $i < $right; $i++) { 
    		$this->logPrice[] = 0;
    	}
    }

    public function getLogsToParams() {
    	$params = 'logPage='.$this->getLogPage();
    	$params .= '&logActive='.$this->getLogActive();
		$params .= '&logInactive='.$this->getLogInactive();
    	$params .= '&logRemoved='.$this->getLogRemoved();
    	$params .= '&logInvalidSaci='.$this->getLogInvalidSaci();
		
		$params .= '&logProductStockUpdated='.$this->getLogProductStockUpdated();
		$params .= '&logSkuStockUpdated='.$this->getLogSkuStockUpdated();
		$params .= '&logPriceDown='.$this->getLogPriceDown();
		$params .= '&logPriceUp='.$this->getLogPriceUp();

		$params .= '&logProductStockRight='.$this->getLogProductStockRight();
		$params .= '&logSkuStockRight='.$this->getLogSkuStockRight();
		$params .= '&logPriceRight='.$this->getLogPriceRight();
		
		$params .= '&logStart='.$this->getTimeLogStart();

		return $params;
    }

    public function updatePrice($sku, $fbitsFrom, $fbitsTo, $saci) {
        $internalCode = substr($sku, 0,6);
        if ($saci < $fbitsTo) { // Baixa preço
            $this->addPrice($sku, $fbitsFrom, $saci);
            $this->logPriceDown($internalCode);
        } elseif($saci > $fbitsTo) { // sobe preço
            $this->addPrice($sku, 0, $saci);
            $this->logPriceUp($internalCode);
        } else {
            $this->logPriceRight($internalCode);
        }

    }

 }