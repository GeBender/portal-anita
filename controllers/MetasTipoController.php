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

class MetasTipoController extends Controller
{

    public $allow = 'Gerente';


    /**
     * Retorna lista com todos os tipos
     *
     * @return array
     */
    public function getAll()
    {
        $metas = $this->newSelect()->listAll();
        return $metas->result;

    }


    /**
     * Retorna lista com todos os tipos
     *
     * @return array
     */
    public function getMeta($id)
    {
        $meta = $this->newSelect(array(
                'conditions' => array(
                        'id = ' . $id
                )
        ))->listAll();

        return $meta->result[0];

    }


    /**
     * Retorna lista de metas
     *
     * @return array
     */
    public function getMetas($mes, $ano, $principal=false)
    {
        $udata = mktime(null, null, null, $mes, 1, $ano);

        $conditions = [
            'tipo <> \'configuracao\'',
            'tipo <> \'Inativa\'',
            'tipo <> \'lotaciograma\'',
            'data_ativacao <= \''.$ano.'-'.$mes.'-01\''
        ];

        if ($principal) {
            $conditions[] = 'principal = 1';
        }

        $metas = $this->newSelect(array(
                'conditions' => $conditions
        ))->listAll();
        return $metas->result;

    }


    /**
     * Retorna lista de metas do usuario logado
     *
     * @return array
     */
    public function getMetasDoUsuario($mes, $ano)
    {
        $udata = mktime(null, null, null, $mes, 1, $ano);
        $metas = $this->newSelect(array(
                'conditions' => array(
                        'tipo <> \'configuracao\'',
                        'tipo <> \'Inativa\'',
                        'data_ativacao <= \''.$ano.'-'.$mes.'-01\''
                )
        ))->listAll();

        foreach ($metas->result as $k => $v) {
            $perfis = explode(';', $v['perfis']);
            if (in_array(Cupcake::$userSession['tp_usr_nome'], $perfis) === false) {
                unset($metas->result[$k]);
            }
        }

        return array_values($metas->result);

    }


    /**
     * Retorna lista de configurações
     *
     * @return array
     */
    public function getConfiguracoes()
    {
        $metas = $this->newSelect(array(
                'conditions' => array(
                        'tipo = \'configuracao\''
                )
        ))->listAll();
        return $metas->result;

    }


    /**
     * Retorna lista de metas dinâmicas
     *
     * @return array
     */
    public function getDinamicas()
    {
        $metas = $this->newSelect(array(
                'conditions' => array(
                        '(dados = \'dinamicos\')',
                        'remuneracao_tipo <> \'configuracao\''
                )
        ))->listAll();
        
        return $metas->result;

    }


    /**
     * Retorna lista de salários
     *
     * @return array
     */
    public function getSalarios()
    {
        $metas = $this->newSelect(array(
                'conditions' => array(
                        'id = 12'
                )
        ))->listAll();
        return $metas->result;

    }

    public function getMetaPadrao($metaId, $loja, $padrao) {
    	$method = 'metaPadrao'.$metaId;
    	if (method_exists($this, $method) === true) {
    		return $this->$method($loja);
    	}

    	return $padrao;

    }

    public function metaPadrao5($loja) {
		$this->uses('MetasLotacao');
		$lotacao = $this->MetasLotacao->getLestUpdateDaLoja($loja['saci_id']);

//    	if ((int) $loja['emp_grupo'] === 1) {
//			return ((int) $lotacao * 2);
//		} else if ((int) $loja['emp_grupo'] === 2) {
			return ((int) $lotacao * 10);
//		}

		return $lotacao;
    }

}