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

Requirer::file('model.Fbits.FbitsUpdater');

class FbitsUserUpdater extends FbitsUpdater
{
	public $logPage = 0;
    public $logStart;
    public $lastLog;
    public $debug = false;

	public function __construct($echoAndFlush=false) {
		parent::__construct($echoAndFlush);
	}

	public function listFbitsUsuariosNewsletter($i, FbitsAPI $FbitsAPI) {
        return $FbitsAPI->getUsuariosNewsletter($i);
	}

    public function log($name) {
        $this->log = dirname(dirname(__DIR__))."/server/sync-logs/".$name.".csv";
        $this->writeLog('w', "", false);
    }
 }