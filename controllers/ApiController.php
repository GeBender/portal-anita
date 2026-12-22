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

class ApiController extends Controller
{

    public function carrinho()
    {
        return '{
                   "CEP":null,
                   "Usuario":null,
                   "Loja":{
                      "Nome":"anita",
                      "Google":{
                         "Analytics":{
                            "Ativo":true,
                            "Ids":[
                               "UA-40949227-1"
                            ]
                         },
                         "TagManager":{
                            "Ativo":true,
                            "Id":"GTM-MDVN7QJ"
                         }
                      },
                      "Ebit":{
                         "Modal":false,
                         "Id":""
                      },
                      "Buscape":{
                         "Id":""
                      }
                   },
                   "Produtos":[
                      {
                         "ProdutoVarianteId":566600,
                         "ProdutoId":130547,
                         "Nome":"Bota Schutz BLACK",
                         "UrlImagem":"https://anita.fbitsstatic.net/img/p/566600/bota-schutz-black-130547/566600.jpg?w=70&h=70",
                         "Quantidade":1,
                         "PrecoDe":790.0000,
                         "PrecoPor":790.0000,
                         "Brinde":false,
                         "PrecoPorComAjustesProduto":0.0,
                         "SKU":"2162150002",
                         "Categoria":null,
                         "CategoriasGoogle":[

                         ],
                         "Fabricante":"",
                         "PrazoEntrega":{
                            "Titulo":"",
                            "Descricao":"",
                            "SegundoTitulo":"",
                            "SegundaDescricao":"",
                            "PrazoProduto":0
                         },
                         "Atributos":[
                            {
                               "Nome":"COR",
                               "Valor":"PRETO",
                               "Tipo":0
                            },
                            {
                               "Nome":"TAMANHO",
                               "Valor":"34",
                               "Tipo":0
                            }
                         ],
                         "Informacoes":null,
                         "Url":null,
                         "ParcelamentoQuantidade":0,
                         "ParcelamentoValor":0.0,
                         "ParcelamentoJuro":false
                      }
                   ],
                   "Login":null,
                   "ValorFrete":0.0,
                   "ValorTotal":790.0000,
                   "Cupom":null,
                   "Pedido":null,
                   "Pedidos":null,
                   "Frete":null,
                   "DataAlteracao":"2019-05-28T19:00:43.353",
                   "Id":"c6e11d44-779d-4d61-a529-ed67c4927fab"
                }';
    }
}
