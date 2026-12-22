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

class ClienteConjugeModel extends Model
{

    public $db = '2';

    public $table = 'ctspo';

    public $PK = 'custno';

    public $direction = false;

    public $pageSize = 1;

    public $fields = array(
            'ClienteConjuge.name AS nome',
            'profession AS cargo',
            'employer AS empresa',
            'DATE_FORMAT(wage_dt, \'%d/%m/%Y\') AS data_admissao',
            'ddd_empl AS ddd_prof',
            'tel_empl AS telefone_prof'
    );

    public $recursivityDown = 1;

    public $hasOne = array(
            'ClienteRenda' => array(
                    'T' => 'ctrenda',
                    'PK' => 'custno',
                    'FK' => 'ClienteConjuge.custno',
                    'fields' => array(
                            'fontePagadora AS fonte_pagadora',
                            '(declarada/100) AS declarada',
                            '(comprovada/100) AS comprovada',
                            'DATE_FORMAT(ClienteRenda.date, \'%d/%m/%Y\') AS data_renda',
                            'docno AS comprovante'
                    ),
                    'conditions' => ' AND ClienteRenda.auxShort1 = 1'
            )
    );

    public $belongsTo = array(
            'Profissoes' => array(
                    'T' => 'job',
                    'PK' => 'no',
                    'FK' => 'wage_dt_comprov',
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
