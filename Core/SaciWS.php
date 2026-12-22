<?php

Requirer::file('model.Saci.SaciProduct');
Requirer::file('model.Saci.SaciStock');

class SaciWS {

    public $crypt;
    
    public $url;
    public $method;
    public $SoapClient;
    
    const WEB_SERVICE_DE_PRODUTO = "produtows";
    
    public function __construct() {
        $this->setCrypt(Cupcake::$conf['crypt-saci']);
        $this->setUrl(Cupcake::$conf['ws-saci']);
    }

    public function setCrypt($crypt) {
        $this->crypt = $crypt;
    }

    public function setUrl($url) {
        $this->url = $url;
    }

    public function setMethod($v) {
        $this->method = $v;
    }

    public function setSoapClient(SoapClient $SoapClient) {
        $this->SoapClient = $SoapClient;
    }

    public function getCrypt() {
        return $this->crypt;
    }

    public function getUrl() {
        return $this->url;
    }

    public function getMethod() {
        return $this->method;
    }

    public function getSoapClient() {
        return $this->SoapClient;
    }    

    public function connectToWebService() {
        $this->setSoapClient(new soapclient($this->getUrl().$this->getMethod().'.php?wsdl'));
    }

    public function product() {
        $this->setMethod(self::WEB_SERVICE_DE_PRODUTO);
        $this->connectToWebService();

        return $this->getSoapclient();
    }

    public function getProduct($internalCode, $PrdDAO) {
        $SaciProduct = new SaciProduct();
        $xml = $SaciProduct->xmlToWsGet((int) $internalCode);
        
        $stdClassProduct = $this->requestProduct($xml);
        if (!isset($stdClassProduct->dados->produto)) {
            $PrdDAO->activeSite($internalCode);
            $stdClassProduct = $this->requestProduct($xml);
        }

        if (isset($stdClassProduct->dados->produto)) {
            $SaciProduct = $this->hydrateProduct($stdClassProduct->dados->produto);
            $lastChangeDate = $PrdDAO->getLastChangeDate($internalCode);
            $SaciProduct->setLastChangeDate($lastChangeDate);

            return $SaciProduct;
        } 
        
        return false;
    }

    // public function validateProduct($xml) {
    //     $xmlProduct = $this->product()->validarNovos($this->getCrypt(), $xml);
    //     $result = $this->xmlToStdClass($xmlProduct);

    //     return $result;
    // }

    public function requestProduct($xml) {
        $xmlProduct = $this->product()->listar($this->getCrypt(), $xml);
        return $this->xmlToStdClass($xmlProduct);
    }

    public function xmlToStdClass($xml) {
        $xmlClass = simplexml_load_string($xml);
        $json = json_encode($xmlClass);
        
        return json_decode($json);
    }

    public function hydrateProduct($stdClass) {
        $SaciProduct = $this->hydrate("SaciProduct", $stdClass);
        if(is_array($SaciProduct->stock()) === false) {
            $SaciProduct->estoque = [$SaciProduct->estoque];
        }
        foreach ($SaciProduct->stock() as $k => $v) {
            $SaciProduct->setStock($k, $this->hydrate('SaciStock', $v));
        }
        return $SaciProduct;
    }

    public function hydrate($className, $stdClass) {
        return unserialize(sprintf(
            'O:%d:"%s"%s',
            strlen($className),
            $className,
            strstr(strstr(serialize($stdClass), '"'), ':')
        ));
    }
}
