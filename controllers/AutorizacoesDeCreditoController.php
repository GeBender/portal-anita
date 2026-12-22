<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework.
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

class AutorizacoesDeCreditoController extends Controller
{

    public $pendenciasDaMesa = '30,34,9,29,28,10,8';


    /**
     * Torna o controller restrito
     */
    public function __construct()
    {
        parent::__construct();
        $this->restrito();

    }


    /**
     * Retorna pendencias de um cliente
     */
    public function doCliente()
    {
        $codCliente = $this->identificaParametro('codCliente', 1);
        $Select = $this->newSelect();

        $Select->addCondition('Clientes.no = :codCliente', array(
                ':codCliente' => $codCliente
        ));
        $Select->addFields(array(
                'Pendencias.remarks AS observacoes',
                'PendenciasTipo.name AS pendencia'
        ));
        $Select = $this->pendenciasDaMesa($Select);

        $pendencias = $Select->listAll();
        return $pendencias->result;

    }


    /**
     * @param bool $count
     *
     * @return int
     */
    public function pendentes($count = false)
    {
        $Select = $this->newSelect();
        $Select->addField('GROUP_CONCAT(DISTINCT PendenciasTipo.name SEPARATOR \'|\') AS pendencias');
        $Select->addOption('GROUP BY', 'Pendencias.eordno, Pendencias.storeno');
        $Select = $this->pendenciasDaMesa($Select);

        $this->uses("Crediario");
        $this->set("labeledFilters", $this->Crediario->getFiltrosUsados());

        if ($count === true) {
            $pendentes = $Select->listAll();
            return $pendentes->total;
        } else {
            $lista = $Select->paginate();
            $this->set('lista', $lista);
            $this->render('crediario.autorizacoesPendentes');
        }

    }


    /**
     * Adiciona condition no Select para filtrar pendências da mesa
     *
     * @param Sekect $Select
     * @return Select
     */
    public function pendenciasDaMesa($Select)
    {
        $Select->addConditions(array(
                'AutorizacoesDeCredito.status = :status',
                'Pendencias.pendType IN (' . $this->pendenciasDaMesa . ')'
        ), array(
                ':status' => '1'
        ));

        return $Select;

    }


}
