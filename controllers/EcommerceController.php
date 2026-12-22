<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework
 *
 * PHP version 5.4.12
 *
 * @category  Controller
 * @package   ClientApp
 * @author    Ge Bender <gesianbender@gmail.com>
 * @copyright 2014 - Cupcake Project
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 * @version   GIT: <git_id>
 * @link      http://cupcakephp.com.br
 */
Requirer::file('Core.Controller');
Requirer::file('Core.FbitsAPI');
Requirer::file('Core.SaciWS');
Requirer::file('Core.ListFiles');
Requirer::file('DAO.SqldadosPrdDAO');
Requirer::file('model.Fbits.FbitsProductAttribute');
Requirer::file('model.Fbits.FbitsProductInformation');
Requirer::file('model.Fbits.FbitsProductImage');
Requirer::file('model.Fbits.FbitsStock');

class EcommerceController extends Controller
{

    public function mailmkt() {
        $template = (isset(Cupcake::$params[0]) === true) ? Cupcake::$params[0] : false;
        $this->set('template', $template);

        return Cupcake::render('ecommerce.mailmkt');
    }

    public function renderTemplate1() {
        $FbitsAPI = new FbitsAPI();
        $spots = [];
        for ($i=0; $i<9; $i++) {
            if (isset($_GET['sku'][$i]) === true) {
                $product = $FbitsAPI->getProduct($_GET['sku'][$i]);
                $images = $FbitsAPI->getProductImages($_GET['sku'][$i]);
                
                $produtoSpot = [
                    'foto' => str_replace("w=800&h=800", 'w=180&h=180', $images[0]->url),
                    'nome' => $product->getShortName(),
                    'precode' => number_format($product->getPriceFrom(), 2, ',', '.'),
                    'precopor' => number_format($product->getPriceTo(), 2, ',', '.'),
                    'link' => $product->getUrlProduct(),
                    'maxParcelas' => $product->getMaxPortions(),
                    'minParcela' => number_format($product->getMinPortionValue(), 2, ',','.'),
                    'lancamento' => $product->isNew(),
                    'freteGratis' => $product->hasFreeShipping(),
                    'freteGratisTotal' => $product->hasFullFreeShipping(),
                    'desconto' => $product->getDiscountRate()
                ];
                $spots[] = $produtoSpot;

            } else {
                $spots[] = false;
            }
        }
        $this->set('spots', $spots);

        Cupcake::$layout = 'blank';
        $header = Cupcake::render('ecommerce.mailmkt.header1');
        $header = str_replace('  ', ' ', str_replace('  ', ' ',preg_replace( "/\r|\n/", "", $header)));
        $this->set('header', $header);

        $topo = Cupcake::render('ecommerce.mailmkt.topo1');
        $body = Cupcake::render('ecommerce.mailmkt.template1');
        $footer = Cupcake::render('ecommerce.mailmkt.footer1');

        return  "7;template-container;".$header.$topo.$body.$footer;
    }

    public function produtos() {
        return $this->render('ecommerce.produtos');
    }

    public function consultarProduto() {
        $SqldadosPrdDAO = new SqldadosPrdDAO();
        $SaciWS = new SaciWS();
        $FbitsAPI = new FbitsAPI();

        $brands = $FbitsAPI->getBrands();
        $this->set('brands', $brands);

        $categories = $FbitsAPI->getCategories();
        asort($categories);
        $this->set('categories', $categories);

        $SaciProduct = $SaciWS->getProduct($_GET['codigo'], $SqldadosPrdDAO);
        $this->set('SaciProduct', $SaciProduct);

        $FbitsProduct = ($SaciProduct) ? $FbitsAPI->getProduct($SaciProduct->aStock()->getSku()) : new FbitsProduct();
        if ($FbitsProduct->getProductId()) {
            $this->set('msg', 'Produto já cadastrado. <a target="_BLANK" href="http://admin.anita.com.br/NewProduto/?termoBusca='.$_GET['codigo'].'">Clique aqui para editar</a>.');
        } else {
            $this->set('FbitsProduct', $FbitsProduct);
            
            $related = ($SaciProduct) ? $FbitsAPI->getRelationships($SaciProduct->aStock()->getSku()) : [];
            $variants = [];
            foreach ($related as $k => $v) {
                $variants[$v->sku] = $v->produtoVarianteId;
            }
            $this->set("variants", $variants);

            $productCategories = $FbitsAPI->getProductCategories($FbitsProduct->getSku());
            $productCategoryIds = [];
            foreach ($productCategories as $productCategory) {
                $productCategoryIds[] = $productCategory->id;
            }
            $this->set('productCategoryIds', $productCategoryIds);

            $photos = [];
            $this->set('grafico', 'http://192.168.36.4/inserir-site/');
            $ListFiles = new ListFiles('http://192.168.36.4/');
            foreach ($SaciProduct->colors() as $color) {
                $photos[$color->getColor()] = $ListFiles->getImages('inserir-site/'.$SaciProduct->getInternalCode().'/'.$color->getColor());
            }
            $this->set('photos', $photos);
        }
        return $this->render('ecommerce.produtos');
    }
    
    public function salvarProduto() {
        $FbitsAPI = new FbitsAPI();

        $erro = $this->validaPostProduto();
        if ($erro !== false) {
            return '0;'.$erro;
        }

        foreach ($_POST['cores'] as $attr) {
            foreach ($attr['grade'] as $size => $stock) {
                $FbitsProduct = $FbitsAPI->getProduct($stock['sku']);
                $FbitsProduct->setFabricante($_POST['fabricante']);
                $FbitsProduct->setSku($stock['sku']);

                $FbitsProduct->setIdPaiExterno($stock['idPaiExterno']);
                $FbitsProduct->setIdVinculoExterno($stock['idVinculoExterno']);
                
                $precoDe = str_replace(",", ".", str_replace(".", "", $_POST['precoDe']));
                $FbitsProduct->setPriceFrom($precoDe);

                $precoPor = str_replace(",", ".", str_replace(".", "", $_POST['precoPor']));
                $FbitsProduct->setPriceTo($precoPor);

                $FbitsProduct->setWeight($_POST['peso']);
                $FbitsProduct->setHeight((isset($_POST['altura'])) ? (int) $_POST['altura'] : 0);
                $FbitsProduct->setLength((isset($_POST['comprimento'])) ? (int) $_POST['comprimento'] : 0);
                $FbitsProduct->setWidth((isset($_POST['largura'])) ? (int) $_POST['largura'] : 0);

                $FbitsProduct->resetAttributes();
                $cor = (isset($attr['cor'])) ? $attr['cor'] : $attr['cor_saci'];
                $FbitsProduct->setName($_POST['nome']);
                
                $FbitsProduct->addAttribute(new FbitsProductAttribute('Selecao', 'true', 'COR', strtoupper($cor), 'true'));
                $FbitsProduct->addAttribute(new FbitsProductAttribute('Configuracao', 'false', 'COR_SACI', strtoupper($attr['cor_saci']), 'false'));

                $FbitsProduct->setShow((bool) @$stock['exibirNoSite']);

                $FbitsProduct->resetStock();
                $FbitsProduct->deleteAttribute('TAMANHO');
                
                $FbitsProduct->addAttribute(new FbitsProductAttribute('Selecao', 'true', 'TAMANHO', $size, 'true'));
                $FbitsProduct->addStock(new FbitsStock((isset($stock['qtd']) ? $stock['qtd'] : '0'), 0, '1'));

                // TODO: EDIÇÃO - DELETAR AS QUE NÃO ESTIVEREM SIDO POSTADAS
                foreach ($_POST['categorias'] as $categoriaId) {
                    $FbitsProduct->addCategory($categoriaId);
                }

                if (isset($stock['produtoId'])) {
                    $jsonFbitsProduct = json_encode(get_object_vars($FbitsProduct));
                    $FbitsAPI->putProduct($stock['sku'], $jsonFbitsProduct, 'sku');
                    $produtoVarianteId = $stock['produtoVarianteId'];
                } else {
                    $FbitsProduct->setName($FbitsProduct->getName() . ' - ' . strtoupper($cor));
                    $jsonFbitsProduct = json_encode(get_object_vars($FbitsProduct));
                    $produtoVarianteId = $FbitsAPI->postProduct($jsonFbitsProduct);
                }

                if (isset($_POST['uploadPhotos'][$stock['sku']])) {
                    $order = 1;
                    foreach ($_POST['uploadPhotos'][$stock['sku']] as $k => $upload) {
                        $image = new FbitsProductImage();
                        $image->setBase64($_POST['base64Photos'][$stock['sku']][$k]);
                        $image->setOrder($order);

                        $FbitsProduct->addImage($image);
                        $order++;
                    }
                    $jsonImages = $FbitsProduct->getJsonImages();
                    if ($jsonImages != false) {
                        $resultImages = $FbitsAPI->postImages($produtoVarianteId, $jsonImages, 'ProdutoVarianteId');
                    }
                }
                
                // TODO: Editar quando existir
                $information = new FbitsProductInformation('', 'Informacoes');
                $information->setText(@$_POST['info']);
                $FbitsAPI->postInformation($produtoVarianteId, $information->toJson(), "ProdutoVarianteId");
                
                $FbitsAPI->postCategories($produtoVarianteId, $FbitsProduct->categoriesToJson(), "ProdutoVarianteId");
            }
        }
       
        return '0;Tudo ok!';
    }

    public function validaPostProduto() {
        if ((bool) $_POST['nome'] === false) {
            return 'ERRO: O campo nome deve ser preenchido.';
        }
        if (isset($_POST['fabricante']) === false) {
            return 'ERRO: O campo marca deve ser preenchido.';
        }
        if (isset($_POST['categorias']) === false) {
            return 'ERRO: O campo categorias deve ser preenchido.';
        }

        return false;
    }

}

