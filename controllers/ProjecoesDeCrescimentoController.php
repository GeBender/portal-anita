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

class ProjecoesDeCrescimentoController extends Controller
{

    public $allow = 'compras';


    /**
     * Pega a projeção de crescimento do semestre
     *
     * @param string $semestre
     * @return int
     */
    public function getProjecaoDoSemestre($semestre)
    {
        return 5;

    }


}
