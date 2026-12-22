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

class PortalConteudoController extends Controller
{

    public function __construct()
    {
        Auth::allowAllPermissions("Pessoal");
        // $controller = Cupcake::defineController();
        
        // if (Cupcake::$action === 'nappSync' || Cupcake::$action === 'natal2019' || Cupcake::$action === 'consultaCuponsNatal2019') {
        //     $this->allowToAll = true;
        // }

        parent::__construct();
        // $this->restrito();
        
    }


    public function getPops()
    {
        $pops = $this->newSelect(array(
            'conditions' => array(
                'setor = \'POPs\'',
                'status = \'Ativo\''
            )
        ))->run();
        
        return $this->agrupaSubSetor($pops->result);

    }

    public function getPauta()
    {
        $pauta = $this->newSelect(
        	array(
                'conditions' => array('sub_setor = \'Pautas\''),
        		'options' => array('ORDER BY' => 'id','DIRECTION' => 'DESC')
        	)
        )->run();
        
        return @$pauta->result[0];
    }


    public function getManuais()
    {
        $manuais = $this->newSelect(array(
                'conditions' => array('setor = \'Manuais\'')
        ))->run();

        return $this->agrupaSubSetor($manuais->result);

    }


    public function getTreinamentos()
    {
        $treinamentos = $this->newSelect(array(
                'conditions' => array(
                        'setor = \'Treinamentos\'',
                        'status = \'Ativo\'')
        ))->run();

        return $this->agrupaSubSetor($treinamentos->result);

    }


    public function getDocumentos()
    {
        $manuais = $this->newSelect(array(
                'conditions' => array('setor = \'Documentos\'')
        ))->run();

        return $this->agrupaSubSetor($manuais->result);

    }


    public function getLinks()
    {
        $manuais = $this->newSelect(array(
                'conditions' => array('setor = \'Links\''),
                'options' => array('ORDER BY' => 'ordem','DIRECTION' => 'ASC')
        ))->run();

        return $this->agrupaSubSetor($manuais->result);

    }

    public function getConteudo($id)
    {
        $conteudo = $this->newSelect(array(
                'conditions' => array("id = {$id}")
        ))->run();

        return $conteudo->result[0];

    }


    public function getAll()
    {
        $manuais = $this->newSelect(array())->run();
        return $manuais->result;

    }


    public function agrupaSetor(Array $dados)
    {
        $agrupado = array();
        foreach ($dados as $dado) {
            $agrupado[$dado['setor']][] = $dado;
        }

        return $agrupado;

    }


    public function agrupaSubsetor(Array $dados)
    {
        $agrupado = array();
        foreach ($dados as $dado) {
            $agrupado[$dado['sub_setor']][] = $dado;
        }

        return $agrupado;

    }

    public function formConteudo()
    {
    	$this->uses('PortalConteudo');
    	$this->set('conteudo', $this->PortalConteudo->getAll());

    	$this->uses('PortalConteudo');
    	$conteudos = $this->PortalConteudo->getAll();

    	$setores = $this->PortalConteudo->agrupaSetor($conteudos);
    	$subSetores = $this->PortalConteudo->agrupaSubsetor($conteudos);

    	$this->set('setores', '["' . implode('","', array_keys($setores)) . '"]');
    	$this->set('subSetores', '["' . implode('","', array_keys($subSetores)) . '"]');

    	$this->identificaParametro('id', 1);
        if (isset(Cupcake::$params[0]) === true) {
    		foreach ($conteudos as $conteudo) {
    			if ($conteudo['id'] === Cupcake::$params[0]) {
    				$this->set('conteudo', $conteudo);
    			}
    		}
    	}

    	$this->render('intranet.formConteudo');

    }

    public function salvaConteudo()
    {
    	$DS = DIRECTORY_SEPARATOR;
    	$data = $_POST['conteudo'];

    	if ((bool) $data['id'] === true) {
    		$this->uses('PortalConteudo');
    		$original = $this->PortalConteudo->getConteudo($data['id']);
    		if ((bool) $original['link'] === true && $_FILES["link"]["tmp_name"]) {
    			@unlink(dirname(__DIR__) . $DS . $original['link']);
    		}
    	}
    	if ((bool) $_FILES["link"]["name"] === true) {
    		$nomeTemporario = $_FILES["link"]["tmp_name"];
    		$path = 'server'.$DS.'php'.$DS.'files'.$DS.'conteudo'.$DS.$_FILES["link"]["name"];

    		$nomeReal = dirname(__DIR__).$DS. $path;
    		copy($nomeTemporario, $nomeReal);

    		$path = addslashes($path);
    	} else {
            $path = $data['link'];
        }

    	if((bool) $data['id'] === false) {
    		$sql = "INSERT INTO portal_conteudo
    						  ( setor,
					    		sub_setor,
					    		label,
					    		link,
					    		ordem,
					    		icone,
					    		status )
    				  VALUES  ( '{$data['setor']}',
					    		'{$data['sub_setor']}',
					    		'{$data['label']}',
					    		'{$path}',
					    		'0',
    							'{$data['icone']}',
    							'{$data['status']}')";
    	} else {
    		$sql = "UPDATE portal_conteudo
    				   SET setor = '{$data['setor']}',
			    		   sub_setor = '{$data['sub_setor']}',
			    		   label = '{$data['label']}',";
    		if (isset($nomeReal) === true) {
	    		$sql .= "  link = '{$path}', ";
    		}
    		$sql .= "	   icone = '{$data['icone']}',
    					   status = '{$data['status']}'
    				 WHERE id = '{$data['id']}'";
   		}

   		DB::insert($sql);
   		Flash::setAlert('Conteúdo salvo com sucesso');
   		header('location:'. Cupcake::url().'conteudo');
    }

    public function deletaConteudo()
    {
    	$this->identificaParametro('id', 1);
    	$this->uses('PortalConteudo');

    	$original = $this->PortalConteudo->getConteudo(Cupcake::$params[0]);
    	@unlink(dirname(__DIR__) . DIRECTORY_SEPARATOR . $original['link']);

    	$sql = "DELETE FROM portal_conteudo WHERE id = '".Cupcake::$params[0]."'";

    	DB::delete($sql);
    	Flash::setAlert('Conteúdo deletado com sucesso');
    	header('location:'. Cupcake::url().'conteudo');
    }

}

