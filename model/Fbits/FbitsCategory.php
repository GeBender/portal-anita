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

class FbitsCategory
{
    /** Atributos vindos da API Fbits **/
    public $id;
    public $nome;
    public $caminhoHierarquia;
    public $ativo;

    public function getId() {
        return $this->id;
    }

    public function getName() {
        return $this->nome;
    }

    public function getPathName() {
        return $this->caminhoHierarquia;
    }

    public function isActive() {
        return ($this->ativo === true) ? true : false;
    }

}
