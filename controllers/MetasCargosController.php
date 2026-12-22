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

class MetasCargosController extends Controller
{

    public $allow = ['Gerente', 'Pessoal'];

    public function __construct()
    {
        // $controller = Cupcake::defineController();
        // Cupcake::defineAction($controller);

        // if (Cupcake::$action === 'etiquetas' || Cupcake::$action === 'geraPrecos') {
            Auth::allowAllPermissions("Gerente");
            Auth::allowAllPermissions("Pessoal");
        // }
        parent::__construct();
    }


    public function getGrupo($grupo)
    {
        if ($grupo == "5") $grupo = "1";
        if ($grupo == "6") $grupo = "2";
        $grupo = $this->newSelect(array(
                'cache' => true,
                // 'debug' => true,
                'conditions' => array(
                        'grupo = \'' . $grupo . '\'',
                        'data_ativacao <= \'' . date('Y-m-d') . '\''
                )
        ))->listAll();

        return $grupo->result;

    }


    public function salvaLotacao()
    {
        $grupos = array(
                1,
                2,
                3,
        		4
        );

        $cargos[1] = $this->getGrupo('1,5');
        $cargos[2] = $this->getGrupo('2,6');
        $cargos[3] = $this->getGrupo(3);
        $cargos[4] = $this->getGrupo(4);

        $this->uses('Lojas');
        $lojas[1] = $this->Lojas->getPorGrupo('1,5');
        $lojas[2] = $this->Lojas->getPorGrupo('2,6');
        $lojas[3] = $this->Lojas->getPorGrupo(3);
        $lojas[4] = $this->Lojas->getPorGrupo(4);

        $this->uses('MetasLotacao');
        $this->uses('MetasRanking');
        $totalPorlojas = array();
        foreach ($grupos as $grupo) {
            foreach ($cargos[$grupo] as $cargo) {
                foreach ($lojas[$grupo] as $loja) {
                    (isset($_POST['lotacao_' . $grupo][$cargo['id']][$loja['saci_id']]) === true) ? $qtd = (int) $_POST['lotacao_' . $grupo][$cargo['id']][$loja['saci_id']] : $qtd = 0;
                    $metaLotacao = array(
                            'mes' => (int) $_POST['mes'],
                            'ano' => (int) $_POST['ano'],
                            'cargo' => (int) $cargo['id'],
                            'loja' => (int) $loja['saci_id'],
                            $_POST['campo'] => $qtd
                    );
                    $this->MetasLotacao->salvarTudo($metaLotacao, $_POST['campo']);
                    @$totalPorlojas[$loja['saci_id']] += $qtd;
                }
            }
        }

        if ($_POST['campo'] === 'executado') {
            $this->uses('MetasRanking');
            foreach ($totalPorlojas as $loja => $total) {
                $this->MetasRanking->atualizaMetas(11, $_POST['mes'], $_POST['ano'], $loja, $total);
            }
        }

        ($_POST['campo'] === 'meta') ? $msg = 'Metas' : $msg = 'Definições';
        return '6;'.$msg.' do lotaciograma mensal atualizadas.';

    }


}
