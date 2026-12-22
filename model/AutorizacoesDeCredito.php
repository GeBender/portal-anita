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

class AutorizacoesDeCreditoModel extends Model
{

    public $db = '2';

    public $table = 'eordaut';

    public $PK = array(
            'storeno',
            'eordno'
    );

    public $order = 'issueDate DESC, AutorizacoesDeCredito.issueTime';

    public $direction = 'DESC';

    public $pageSize = 100;

    public $recursivityUp = 2;

    public $fields = array(
            'CONCAT(AutorizacoesDeCredito.storeno, \'.\', AutorizacoesDeCredito.eordno) AS lojaContrato'
    );

    public $belongsTo = array(
            'Clientes' => array(
                    'T' => 'custp',
                    'PK' => 'no',
                    'FK' => 'custno',
                    'fields' => array(
                            'cpf_cgc AS documento',
                            'Clientes.no AS cod_cliente',
                            'Clientes.name AS nome'
                    )
            ),
            'Pendencias' => array(
                    'T' => 'eordpend',
                    'PK' => 'storeno',
                    'FK' => 'AutorizacoesDeCredito.storeno',
                    'conditions' => ' AND Pendencias.eordno = AutorizacoesDeCredito.eordno',
                    'fields' => array(
                            'date_format(Pendencias.issueDate,\'%d/%m/%y\') AS data',
                            'CONCAT(floor((Pendencias.issueTime/60)/60), \':\', floor(mod((Pendencias.issueTime/60), 60))) as hora',
                            '(amt / 100) AS valor'
                    )
            )
    );


    /**
     * Retirna o tempo na fila
     *
     * @param array $dados
     * @param int $timeComp
     *
     * @return array
     */
    public function tempoDefila($dados, $timeComp)
    {
        $data = explode('/', $dados['data']);
        $hora = explode(':', $dados['hora']);
        $time = mktime($hora[0], $hora[1], 0, $data[1], $data[0], $data[2]);

        $dif = ($timeComp - $time);

        $tempoDeFila = array(
                'dias' => 0,
                'horas' => 0,
                'minutos' => 0
        );

        $tempoDeFila['dias'] = floor($dif / 86400);
        $tempoDeFila['horas'] = floor((($dif % 86400) / 60) / 60);
        $tempoDeFila['minutos'] = floor((($dif % 86400) / 60) % 60);

        return $tempoDeFila;

    }


}
