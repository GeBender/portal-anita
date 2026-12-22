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

class FbitsProduct
{

    const PRODUCT_SITE_LIVE = '3 years';

    /** Atributos vindos da API Fbits **/
    public $produtoVarianteId;
    public $produtoId;
    public $idPaiExterno;
    public $idVinculoExterno;
    public $sku;
    public $nome;
    public $nomeProdutoPai;
    public $urlProduto;
    public $exibirMatrizAtributos = 'Neutro';
    public $contraProposta = true;
    public $fabricante;
    public $autor;
    public $editora;
    public $colecao;
    public $genero;
    public $precoCusto;
    public $precoDe;
    public $precoPor;
    public $fatorMultiplicadorPreco = 1;
    public $prazoEntrega = 0;
    public $valido = true;
    public $exibirSite;
    public $freteGratis = "Neutro";
    public $trocaGratis;
    public $peso = 550;
    public $altura = 0;
    public $comprimento = 0;
    public $largura = 0;
    public $garantia;
    public $isTelevendas;
    public $ean;
    public $localizacaoEstoque;
    public $listaAtacado;
    public $estoque = [];
    public $atributos = [];
    public $quantidadeMaximaCompraUnidade;
    public $quantidadeMinimaCompraUnidade;
    public $condicao = 'Novo';
    public $informacoes = [];
    public $dataCriacao;
    public $dataAtualizacao;
    public $spot = true;
    public $paginaProduto = true;
    public $marketplace = true;

    public $maxPortions = 10;
    public $minPortion = 19.90;
    public $newsDays = 30;
    public $freeShipping = 199;
    public $fullFreeShipping = 599;

    public $listaAtributos = [];
    public $categorias = [];
    public $images = [];

    public function setSku($sku) {
        $this->sku = $sku;
    }

    public function setName($name) {
        $this->nome = $name;
    }

    public function setIdPaiExterno($idPaiExterno) {
        $this->idPaiExterno = $idPaiExterno;
    }

    public function setIdVinculoExterno($idVinculoExterno) {
        $this->idVinculoExterno = $idVinculoExterno;
    }

    public function setFabricante($fabricante) {
        $this->fabricante = $fabricante;
    }

    public function setPriceFrom($priceFrom) {
        $this->precoDe = $priceFrom;
    }

    public function setPriceTo($priceTo) {
        $this->precoPor = $priceTo;
    }

    public function setShow($show) {
        $this->exibirSite = $show;
    }

    public function setWeight($weight) {
        return $this->peso = $weight;
    }

    public function setHeight($height) {
        return $this->altura = $height;
    }

    public function setLength($length) {
        return $this->comprimento = $length;
    }

    public function setWidth($width) {
        return $this->largura = $width;
    }

    public function isVisible() {
        return ($this->exibirSite === true ) ? true : false;
    }

    public function isOld() {
        return ($this->getTimeCreation() < $this->getTimeExpiration()) ? true : false;
    }

    public function getSiteVisibility() {
        return $this->exibirSite;
    }

    public function getProductId() {
        return $this->produtoId;
    }

    public function getTimeCreation() {
        return strtotime($this->dataCriacao);
    }

    public function getTimeExpiration() {
        return strtotime('-' . self::PRODUCT_SITE_LIVE);
    }

    public function getName() {
        return $this->nome;
    }

    public function getIdPaiExterno() {
        return $this->idPaiExterno;
    }

    public function getShortName() {
        $nome = explode(' ', $this->nome);
        array_pop($nome);

        return implode($nome, ' ');
    }

    public function stock() {
        return $this->estoque;
    }

    public function informations() {
        return $this->informacoes;
    }

    public function information($k) {
        return (isset($this->informacoes[0]) === true) ? $this->informacoes[0] : false;
    }

    public function categories() {
        return $this->categorias;
    }

    public function getProdutoVarianteId() {
        return $this->produtoVarianteId;
    }

    public function setProdutoId($produtoId) {
        return $this->produtoId = $produtoId;
    }

    public function setProdutoVarianteId($produtoVarianteId) {
        return $this->produtoVarianteId = $produtoVarianteId;
    }

    public function attributes() {
        return $this->atributos;
    }

    public function hasAvailabeStock() {
        return (bool) $this->getAvailableStock();
    }

    public function getAvailableStock() {
        return ($this->estoque->estoqueFisico - $this->estoque->estoqueReservado);
    }

    public function getQuantity() {
        $quantity = 0;
        foreach ($this->stock() as $stock) {
            $quantity += $stock->all();
        }
        return $quantity;
    }

    public function getReserved() {
        $reserved = 0;
        foreach ($this->stock() as $stock) {
            $reserved += $stock->reserved();
        }
        return $reserved;
    }

    public function getInternalCode() {
        return substr($this->sku, 0, 6);
    }

    public function getSku() {
        return $this->sku;
    }

    public function getCodeBar() {
        return $this->getSku();
    }

    public function getAttribute($name) {
        foreach ($this->atributos as $atributo) {
            if ($atributo->nome === $name) {
                return $atributo;
            }                    
        }
    }

    public function getAttributeValue($name) {
        foreach ($this->atributos as $atributo) {
            if ($atributo->nome === $name) {
                return $atributo->valor;
            }                    
        }
        return false;
    }

    public function getColor() {
        return $this->getAttribute('COR')->valor;
    }

    public function getColorName() {
        return $this->getColor();
    }

    public function getColorCode() {
        return trim(substr($this->getName(), strrpos($this->getName(), ' ')));
    }

    public function getSize() {
        return $this->getAttribute('TAMANHO')->valor;
    }

    public function getLabelColor() {
        if ($this->getSiteVisibility() === false) {
            return 'gray';
        }
        return 'blue';
    }

    public function getStatus() {
        if ($this->getSiteVisibility() === false) {
            return 'Ignorado';
        }
        return 'Atualizado';
    }

    public function deleteAttribute($name) {
        foreach ($this->attributes() as $k => $v) {
            if ($v->getName() === $name) {
                unset($this->atributos[$k]);
                unset($this->listaAtributos[$k]);
            }
        }
        $this->atributos = array_values($this->atributos);
        $this->listaAtributos = array_values($this->listaAtributos);
    }

    public function resetStock() {
        $this->estoque = [];
    }

    public function resetAttributes() {
        $this->atributos = [];
        $this->listaAtributos = [];
    }

    public function addAttribute(FbitsProductAttribute $FbitsProductAttribute) {
        $this->atributos[] = $FbitsProductAttribute;
        $this->listaAtributos[] = $FbitsProductAttribute->getToList();
    }

    public function setAttribute($k, FbitsProductAttribute $FbitsProductAttribute) {
        $this->atributos[$k] = $FbitsProductAttribute;
        $this->listaAtributos[$k] = $FbitsProductAttribute->getToList();
    }

    public function addStock(FbitsStock $FbitsStock) {
        $this->estoque[] = $FbitsStock;
    }

    public function setStock($k, FbitsStock $FbitsStock) {
        $this->estoque[$k] = $FbitsStock;
    }

    public function getPriceFrom() {
        return ($this->precoDe > 0) ? $this->precoDe : $this->precoPor;
    }

    public function getPriceTo() {
        return ($this->precoPor > 0) ? $this->precoPor : $this->precoDe;
    }

    public function getDiscount() {
        return ($this->getPriceFrom() - $this->getPriceTo());
    }

    public function getProportionalDiscount() {
        return round(($this->getDiscount() * 100) / $this->getPriceFrom(), 2);
    }

    public function removeSiteVisibility() {
        $this->setSiteVisibility(false);
    }

    public function setSiteVisibility($flag) {
        $this->exibirSite = $flag;
    }

    public function getMaxPortions() {
        for($i=$this->maxPortions; $i>0; $i--) {
            $portion = ($this->getPriceTo()/$i);
            if ($portion > $this->minPortion) {
                return $i;
            }
        }
    }

    public function getMinPortionValue() {
        $portion = ($this->getPriceTo() / $this->getMaxPortions());
        $parts = explode(".", (string) $portion);
        $parts[1] = (isset($parts[1]) === true) ? substr($parts[1], 0, 2) : "00";
        
        return (float) implode(".", $parts);
    }

    public function getUrlProduct() {
        return $this->urlProduto;
    }

    public function isNew() {
        $now = time();
        $datediff = time() - strtotime($this->dataCriacao);
        
        $days = (round($datediff / (60 * 60 * 24)));
        return ($days < $this->newsDays) ? true : false;
    }
    
    public function hasFreeShipping() {
        return ($this->getPriceTo() >= $this->freeShipping) ? true : false;
    }

    public function hasFullFreeShipping() {
        return ($this->getPriceTo() >= $this->fullFreeShipping) ? true : false;
    }

    public function getDiscountRate() {
        return ceil(((($this->getPriceFrom()-$this->getPriceTo())*100)/$this->getPriceFrom()));
    }

    public function getWeight() {
        return $this->peso;
    }

    public function getHeight() {
        return $this->altura;
    }

    public function getLength() {
        return $this->comprimento;
    }

    public function getWidth() {
        return $this->largura;
    }

    public function getBrand() {
        return $this->fabricante;
    }

    public function addInformation($information) {
        $this->informacoes[] = $information;
    }

    public function addCategory($categoryId) {
        $this->categorias[] = $categoryId;
    }

    public function addImage($image) {
        $this->images[] = $image;
    }

    public function getJsonImages() {
        if (count($this->images) === 0) {
            return false;
        }
        
        $images = [];
        foreach ($this->images as $image) {
            $images[] = $image->toArray();

        }
        return json_encode($images);
    }

    public function categoriesToJson() {
        $categories = [
            'categoriaPrincipalId' => $this->categorias[0],
            'listaCategoriaId' => []
        ];

        foreach($this->categories() as $categoriaId) {
            $categories['listaCategoriaId'][] = $categoriaId;
        }

        return json_encode($categories);
    }



}
