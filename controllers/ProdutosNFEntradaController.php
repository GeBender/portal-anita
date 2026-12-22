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

class ProdutosNFEntradaController extends Controller
{

    public $allow = "Compras";


    /**
     * Retorna as entradas para plano de vendas
     *
     * @param int $ini
     * @param int $fim
     *
     * @return array
     */
    public function getEntradasParaPlanoDeVendas($ini, $fim)
    {
        (isset($this->request['loja']) === true) ? $condLoja = ' = ' . NoInjection::sql($this->request['loja']) : $condLoja = ' <> null';

        $entradas = $this->newSelect(array(
                'cache' => true,
                'conditions' => array(
                        'ProdutosNFEntrada.date BETWEEN ' . NoInjection::sql($ini) . ' AND ' . NoInjection::sql($fim),
                        'Produtos.groupno = ' . NoInjection::sql($this->request['centroLucro']),
                        'ProdutosNFEntrada.storeno ' . $condLoja,
                        'NFsEntrada.cfo IN (2102 , 1101, 2923, 1923)',
                        'NFsEntrada.account = \'02.17.03\'',
                        'NFsEntrada.vendno not in (507,3134,1556,1418,627,1349,8756,7883,11934,3136)',
                        'NFsEntrada.invse <> \'DV\''
                ),
                'options' => array(
                        'GROUP BY' => 'DATE_FORMAT(ProdutosNFEntrada.date, \'%m/%Y\')',
                        'ORDER BY' => 'DATE_FORMAT(ProdutosNFEntrada.date, \'%m/%Y\')',
                        'DIRECTION' => 'ASC'
                )
        ))->listAll();

        $entradasMes = array();
        foreach ($entradas->result as $entrada) {
            $entradasMes[$entrada['mes']] = $entrada;
        }

        return $entradasMes;

    }


    /**
     * Cria tabela temporária para cálculo do estoque parado, quando não houver a tabela
     *
     * @param int $loja
     *
     * @return string
     */
    public function geraDadosTemporarios($lojas, $interval='180')
    {
        $lojas = explode(',', $lojas);
        $tables = array();
        foreach ($lojas as $loja) {
            $table = 'intranet'.$interval.'_L' . $loja;
            $testTable = DB::restore('SHOW TABLES LIKE \''.$table.'\'', array(), 2);

            $sql = 'CREATE TEMPORARY TABLE '.$table.'
                        (SELECT a.prdno prdno
                           FROM sqldados.iprd AS a
                     INNER JOIN sqldados.inv AS b ON (a.invno = b.invno AND a.storeno = b.storeno)
                      LEFT JOIN sqldados.stk AS c ON (a.prdno = c.prdno AND a.storeno = c.storeno AND a.grade = c.grade)
                           JOIN sqldados.prd prd ON c.prdno = prd.no
                          WHERE a.date BETWEEN (DATE_SUB(CURDATE(), INTERVAL '.$interval.' DAY)) + 0
                            AND CURDATE() + 0
                            AND b.account LIKE \'02.17.03\'
                            AND a.cfop IN (2102,1102,2403,1403,2923,1923)
                            AND b.vendno NOT IN (507,3134,1556,1418,627,1349,8756,7883,11934,3136,62,170)
                            AND b.storeno = '.$loja.'
                            AND b.invse <> \'DV\'
                            AND (c.qtty_atacado + c.qtty_varejo) > 0
                       GROUP BY prdno)';
echo $sql;
            if (count($testTable) === 0) {
                DB::run($sql, array(), 2);
            }

            $tables[] = $table;
        }//end foreach

        return implode(',', $tables);

    }


}
