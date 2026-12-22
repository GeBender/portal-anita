<?php
Requirer::file('model.Fbits.FbitsBrand');
Requirer::file('model.Fbits.FbitsCategory');
Requirer::file('model.Fbits.FbitsOrder');
Requirer::file('model.Fbits.FbitsOrderCollection');
Requirer::file('model.Fbits.FbitsProduct');
Requirer::file('model.Fbits.FbitsProductAttribute');
Requirer::file('model.Fbits.FbitsProductCollection');
Requirer::file('model.Fbits.FbitsProductImage');
Requirer::file('model.Fbits.FbitsStock');

use GuzzleHttp\Client;
use GuzzleHttp\Middleware;

class FbitsApi {

    public $client;
    public $uri = 'https://api.fbits.net';
    public $key = 'Anita-72a16907-431d-4f03-a359-9ecea325b469';
    public $headers = [];
    public $baseOptions = [];

    public function __construct() {
        $this->client = new Client(['base_uri' => $this->uri, 'http_errors' => false]);
        $this->headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'Authorization' => 'Basic ' . $this->key
        ];

        $this->baseOptions = [
            'headers' => $this->headers,
            'debug' => false,
            'stream' => true
        ];
    }   

    public function request($method, $uri, $options=[], $persist=true) {
        $statusCode = false;
        
        while ($statusCode !== 200 && $statusCode !== 422 && $statusCode !== 201) {
            $response = $this->client->request($method, $uri, $options);
            $statusCode = $response->getStatusCode();

            // if ($statusCode !== 200) {
                // echo $statusCode . ' *';
                // sleep(9);
                // flush();
            // }
            if ($persist === false) {
                break;
            }
        }

        return $response;
    }

    public function getBrands() {
        $response = $this->request('GET', '/fabricantes', array_merge([], $this->baseOptions)); 
        return $this->hydrateBrands($this->proceedResponse($response));
    }

    public function getProductCategories($identifier, $type="sku") {
        $options = [
            'query' => ['tipoIdentificador' => $type]
        ];

        $response = $this->request('GET', '/produtos/'.$identifier.'/categorias', array_merge($options, $this->baseOptions), false); 
        $return = $this->proceedResponse($response);
        return (is_array($return)) ? $return : [];
    }

    public function getRelationships($identifier, $type="sku") {
        $options = [
            'query' => ['tipoIdentificador' => $type]
        ];

        $response = $this->request('GET', '/produtos/'.$identifier.'/relacionados', array_merge($options, $this->baseOptions), false); 
        $return = $this->proceedResponse($response);
        return (is_array($return)) ? $return : [];
    }

    public function getCategories() {
        $response = $this->request('GET', '/categorias', array_merge([], $this->baseOptions)); 
        return $this->hydrateCategories($this->proceedResponse($response));
    }

    public function getStock($sku) {
        $sku = preg_replace('/[^0-9]/', '',$sku );
        $options = [
            'query' => [
                'tipoIdentificador' => 'sku'
            ]
        ];
        
        $response = $this->request('GET', '/produtos/'.$sku.'/estoque', array_merge($options, $this->baseOptions)); 
        return $this->hydrateStock($this->proceedResponse($response));
    }

    public function getProductImages($sku) {
        $options = [
            'query' => [
                'tipoIdentificador' => 'Sku',
                'produtosIrmaos' => 'true'
            ]
        ];
        
        $response = $this->request('GET', '/produtos/'.$sku.'/imagens', array_merge($options, $this->baseOptions)); 
        $images = $this->proceedResponse($response);
        
        $imagesCollection = [];
        foreach ($images as $image) {
            $imagesCollection[] = $this->hydrateImage($image);
        }
        return $imagesCollection;
    }

    public function getProduct($identifier, $type="sku") {
        $identifier = preg_replace('/[^0-9]/', '', $identifier);
        $options = [
            'query' => [
                'tipoIdentificador' => $type,
                'camposAdicionais' => ['Atributo', 'Estoque', 'Informacao']
            ]
        ];

        $response = $this->request('GET', '/produtos/'.$identifier, array_merge($options, $this->baseOptions)); 
        $product = $this->proceedResponse($response);

        return $this->hydrateProduct($product);
    }

    public function getOrdersBetweenDates($from, $to, $situation) {
        $options = [
            'query' => [
                'dataInicial' => $from,
                'dataFinal' => $to,
                'enumTipoFiltroData' => 'DataModificacaoStatus',
                'situacoesPedido' => $situation

            ]
        ];

        $response = $this->request('GET', '/pedidos', array_merge($options, $this->baseOptions)); 
        $orders = $this->proceedResponse($response);
        $OrderCollection = new FbitsOrderCollection();

        foreach ($orders as $order) {
            if (!$order) { var_dump('Null order - Fbits response statusCode: ' . $response->getStatusCode()); }
            $FbitsOrder = $this->hydrateOrder($order);
            $OrderCollection->addOrder($FbitsOrder);
        }

        return $OrderCollection;
    }

    public function getProducts($pagina=1, $quantidadeRegistros=50) {
        $options = [
            'query' => [
                'pagina' => $pagina,
                'quantidadeRegistros' => $quantidadeRegistros,
                'camposAdicionais' => ['Atributo', 'Estoque']
            ]
        ];

        $response = $this->request('GET', '/produtos', array_merge($options, $this->baseOptions)); 
        $products = $this->proceedResponse($response);

        $ProductCollection = new FbitsProductCollection();

        foreach ($products as $product) {
            if (!$product) { var_dump('Null product - Fbits response statusCode: ' . $response->getStatusCode()); }
            $FbitsProduct = $this->hydrateProduct($product);
            $ProductCollection->addProduct($FbitsProduct);
        }

        return $ProductCollection;
    }

    public function putStock($stock) {
        $options = [
            'query' => ['tipoIdentificador' => 'Sku'],
            'body' => $stock
        ];
        $response = $this->request('PUT', '/produtos/estoques', array_merge($options, $this->baseOptions)); 
        return $this->proceedResponse($response);
    }

    public function putPrices($prices) {
        $options = [
            'query' => ['tipoIdentificador' => 'Sku'],
            'body' => $prices
        ];

        $response = $this->request('PUT', '/produtos/precos', array_merge($options, $this->baseOptions)); 
        return $this->proceedResponse($response);
    }

    public function putProduct($identifier, $product, $type="ProdutoVarianteId") {
        $identifier = preg_replace('/[^0-9]/', '', $identifier);
        $options = [
            'query' => ['tipoIdentificador' => $type],
            'body' => $product
        ];

        $response = $this->request('PUT', '/produtos/'.$identifier, array_merge($options, $this->baseOptions), false);
        return $this->proceedResponse($response);
    }

    public function postProduct($product) {
        $response = $this->request('POST', '/produtos/', array_merge(['body' => $product], $this->baseOptions));
        return $this->proceedResponse($response);
    }

    public function postInformation($identificador, $information, $tipoIdentificador) {
        $options = [
            'query' => ['tipoIdentificador' => $tipoIdentificador],
            'body' => $information
        ];

        $response = $this->request('POST', '/produtos/'.$identificador.'/informacoes', array_merge($options, $this->baseOptions), false);
        return $this->proceedResponse($response);
    }

    public function postCategories($identificador, $categories, $tipoIdentificador) {
        $options = [
            'query' => ['tipoIdentificador' => $tipoIdentificador],
            'body' => $categories
        ];

        $response = $this->request('POST', '/produtos/'.$identificador.'/categorias', array_merge($options, $this->baseOptions), false);
        return $this->proceedResponse($response);
    }

    public function postImages($identificador, $images, $tipoIdentificador='sku') {
        $options = [
            'query' => [
                'tipoIdentificador' => $tipoIdentificador,
                'tipoRetorno' => 'ListaIds'
            ],
            'body' => $images
        ];

        $response = $this->request('POST', '/produtos/'.$identificador.'/imagens', array_merge($options, $this->baseOptions), false);
        return $this->proceedResponse($response);
    }

    public function proceedResponse($response) {
        $body = $response->getBody();
        $return = '';
        while (!$body->eof()) {
            $return .= $body->read(1024);
        }
        return json_decode($return);
    }

    public function hydrateProduct(StdClass $product) {
        $FbitsProduct = $this->hydrate('FbitsProduct', $product);
        foreach ($FbitsProduct->stock() as $k => $v) {
            $FbitsProduct->setStock($k, $this->hydrateStock($v));
        }
        foreach ($FbitsProduct->attributes() as $k => $v) {
            $FbitsProduct->setAttribute($k, $this->hydrateAttribute($v));
        }
        return $FbitsProduct;
    }

    public function hydrateOrder(StdClass $order) {
        return $this->hydrate('FbitsOrder', $order);
    }

    public function hydrateBrands(Array $brands) {
        $hydratedBrands = [];
        foreach($brands as $brand) {
            $hydratedBrands[] = $this->hydrate('FbitsBrand', $brand);
        }
        return $hydratedBrands;
    }

    public function hydrateCategories(Array $categories) {
        $hydratedCategories = [];
        foreach($categories as $category) {
            $hydratedCategories[] = $this->hydrate('FbitsCategory', $category);
        }
        return $hydratedCategories;
    }

    public function hydrateStock(StdClass $stock) {
        return $this->hydrate('FbitsStock', $stock);
    }

    public function hydrateImage(StdClass $productImage) {
        return $this->hydrate('FbitsProductImage', $productImage);
    }

    public function hydrateAttribute(StdClass $attribute) {
        return $this->hydrate('FbitsProductAttribute', $attribute);
    }

    public function hydrate($className, $stdClass) {
        return unserialize(sprintf(
            'O:%d:"%s"%s',
            strlen($className),
            $className,
            strstr(strstr(serialize($stdClass), '"'), ':')
        ));
    }

    public function updateProduct(FbitsProduct $FbitsProduct) {
        $jsonProduct = json_encode(get_object_vars($FbitsProduct));
        $return = $this->putProduct($FbitsProduct->getProdutoVarianteId(), $jsonProduct);

        return $return;
    }

    public function getUsuariosNewsletter($page=1, $ini=false, $end=false) {
        $options = [
            'query' => [
                'ordenarPor' => 'DataCadastro',
                'doubleOptIn' => 'true',
                'pagina' => $page
            ]
        ];

        if ($ini != false) {
            $options['query']['dataInicial'] = $ini;
        }

        if ($end != false) {
            $options['query']['dataFinal'] = $end;
        }

        $response = $this->request('GET', '/usuarios/newsletter', array_merge($options, $this->baseOptions));
        $users = $this->proceedResponse($response);

        return $users;
    }

}
