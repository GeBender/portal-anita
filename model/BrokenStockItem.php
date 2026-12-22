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
Requirer::file('Core.Model');

class BrokenStockItemModel extends Model
{
    public $db = "4";
    public $table = "site_pendencia_de_estoque";
    public $PK = array(
            'pendenciaId'
    );
    public $order = "pendenciaId";
    public $direction = "DESC";
    public $pageSize = 100;

    public $pendenciaId;
	public $pendenciaLoja;
	public $pendenciaCodigo;
	public $pendenciaCor;
	public $pendenciaTamanho;
	public $pendenciaCodigoDeBarras;
	public $pendenciaOcorrencias;
	public $pendenciaData;
	public $pendenciaStatus;

}
