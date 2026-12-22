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

class ClienteOutrasInfosModel extends Model
{

    public $db = '2';

    public $table = 'ctmore';

    public $PK = 'custno';

    public $direction = 'ASC';

    public $pageSize = 1;

    public $fields = array(
            'tempoResidencia AS tempo_residencia'
    );

    public $belongsTo = array(
            'Profissoes' => array(
                    'T' => 'job',
                    'PK' => 'no',
                    'FK' => 'jobno',
                    'type' => 'LEFT',
                    'fields' => array(
                            'Profissoes.name AS profissao'
                    )
            )
    );


    /**
     * Retorna o tempo de moradia em meses e anos
     *
     * @param int $tempoMoradia
     * @param int $compara
     *
     * @return array
     */
    public function getTempoMoradia($tempoMoradia, $compara)
    {
        $anoMoradia = substr($tempoMoradia, (strlen($tempoMoradia) - 2));
        $anoCompara = date('y', $compara);
        $anos = ($anoCompara - $anoMoradia);

        $mesMoradia = substr($tempoMoradia, 0, (strlen($tempoMoradia) - 2));
        $mesCompara = date('m', $compara);
        $meses = abs($mesCompara - $mesMoradia);

        if ($anoMoradia > date('y')) {
            $anos = abs(100 - abs($anos));
        }

        if ($mesMoradia > date('m', $compara)) {
            $anos--;
            $meses = (12 - $meses);
        }

        $tempo = array(
                'anos' => $anos,
                'meses' => $meses
        );

        return $tempo;

    }


}
