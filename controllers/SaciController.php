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

use GuzzleHttp\Client;

Requirer::file('Core.Controller');
Requirer::file('Core.SaciWS');
Requirer::file('model.Saci.SaciProduct');
Requirer::file('model.Saci.SaciProductCollection');
Requirer::file('model.Saci.SaciStock');
Requirer::file('DAO.SqldadosPrdDAO');

class SaciController extends Controller
{

    public function produtosListar() {
        Cupcake::$layout = 'blank';

        $sku = Cupcake::param(1);
        $internalCode = substr($sku, 0, 6);

        $SaciWS = new SaciWS();
        $PrdDAO = new SqldadosPrdDAO();

        $product = $SaciWS->getProduct($internalCode, $PrdDAO);
        echo json_encode($product);
    }

}
