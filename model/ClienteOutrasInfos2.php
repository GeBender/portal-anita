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

class ClienteOutrasInfos2Model extends Model
{

    public $db = '2';

    public $table = 'ctmore2';

    public $PK = 'custno';

    public $direction = 'ASC';

    public $pageSize = 1;

    public $fields = array(
            'universityOk AS universitario',
            'universityType AS universidade_tipo',
            'universityName AS universidade',
            'courseName AS curso',
            'enddate AS termino',
            'FORMAT(mensalidade/100, 2) AS mensalidade'
    );


    /**
     * Retorna a data de termino
     *
     * @param int $termino
     *
     * @return string
     */
    public function getTermino($termino)
    {
        $ano = substr($termino, 0, (strlen($termino) - 2));
        $mes = substr($termino, (strlen($termino) - 2));

        return $mes.'/'.$ano;

    }


}
