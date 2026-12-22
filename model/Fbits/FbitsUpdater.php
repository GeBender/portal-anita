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

class FbitsUpdater
{
	public $echoAndFlush = false;
	public $log;

	public function __construct($echoAndFlush) {
		$this->echoAndFlush = $echoAndFlush;
	}

	public function echoAndFlush($string) {
		if ($this->echoAndFlush === true) {
			echo utf8_decode($string . "\n");
			flush();
		}

		if ($this->log) {
			$this->writeLog('a', $string);
		}
	}

	public function inflateLog($amount) {
		$log = [];
		for ($i=0; $i < $amount; $i++) { 
			$log[] = true;
		}
		return $log;
	}

  public function log($name) {
  	$this->log = dirname(dirname(__DIR__))."/server/sync-logs/".$name.".html";

		if (isset($_GET['continue']) === false) {
			$initLog = '<h1 style="margin-bottom:-50px;">' . date('d-m-Y - H:i:s') . "</h1><br><br>
	        <script>
	        	setTimeout(function(){
				   window.location.reload(1);
				}, 30000);
			</script>";

      $this->writeLog('w', $initLog);
	  }
  }

  public function writeLog($mode, $string, $br=true) {
  	$handle = fopen($this->log, $mode);
  	$br = ($br == true) ? "\n" : "";
  	
		fwrite($handle, ($string) . $br);
		fclose($handle);
		unset($handle);
  }

}