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

class DocumentosDoClienteController extends Controller
{

    public $allowToAll = true;


    /**
     * Salva via ajax
     * @return string
     */
    public function salvar()
    {
        $fileName = $this->getFileName();
        $this->saveFile($this->request["base64Doc"], $fileName);
        $this->saveDB($fileName);

        return "5;";

    }


    /**
     * Salva arquivo
     *
     * @param string $base64Doc
     * @param string $fileName
     */
    public function saveFile($base64Doc, $fileName)
    {
        $path = $this->getPath();

        $img = $base64Doc;
        $img = str_replace('data:image/png;base64,', '', $img);
        $img = str_replace('data:image/jpeg;base64,', '', $img);
        $img = str_replace(' ', '+', $img);
        $data = base64_decode($img);

        file_put_contents($path . $fileName, $data);

    }


    /**
     * Retorna o caminho
     * @return string
     */
    public function getPath()
    {
        $ds = DIRECTORY_SEPARATOR;
        (isset(Cupcake::$conf["appFolder"]) === true) ? $appFolder = Cupcake::$conf["appFolder"] : $appFolder = false;
        return str_replace('homolog', 'portal', $_SERVER["DOCUMENT_ROOT"] . $ds . $appFolder . $ds . $this->DocumentosDoCliente->docDir . $ds);

    }


    /**
     * Pega o nome do arquivo
     * @return string
     */

    public function getFileName()
    {
        return $this->request["numeroCliente"] . "_" . $this->request["tipoDoc"] . "_" . time() . ".png";

    }


    /**
     * Salva no banco de dados
     * @param string $fileName
     */
    public function saveDB($fileName)
    {
        $data = date("Y-m-d");
        (isset($this->request["observacoesDoc"]) === true) ? $observacoesDoc = $this->request["observacoesDoc"] : $observacoesDoc = false;

        $sql = 'INSERT INTO ' . $this->DocumentosDoCliente->table . '
						  ( numero_cliente,
						    tipo,
						    imagem,
						    data,
							observacoes )
				   VALUES ( \'' . $this->request["numeroCliente"] . '\',
				   			\'' . $this->request["tipoDoc"] . '\',
				   			\'' . $fileName . '\',
				   			\'' . $data . '\',
							\'' . $observacoesDoc . '\' )';
        DB::insert($sql);

    }


    /**
     * Retorna um documento
     *
     * @param int $numeroCliente
     * @return ResultSet
     */
    public function get($numeroCliente)
    {
        $Select = $this->newSelect();
        $Select->addCondition("numero_cliente = :numero_cliente", array(
                ":numero_cliente" => $numeroCliente
        ));
        
        $lista = $Select->listAll();
        return $lista;

    }


    /**
     * Retorna os tipos
     * @return array
     */
    public function getTipos()
    {
        return $this->DocumentosDoCliente->tipos;

    }


    /**
     * Deleta por ajax
     * @return string
     */
    public function deletar()
    {
        $numeroCliente = $this->identificaParametro("numeroCliente", 1);
        $docId = $this->identificaParametro("docId", 2);

        $Select = $this->newSelect();
        $Select->addConditions(array(
                "numero_cliente = :numeroCliente",
                "id = :id"
        ), array(
                ":numeroCliente" => $numeroCliente,
                ":id" => $docId
        ));

        $doc = $Select->find();
        if (isset($doc) === true) {
            $this->delete($docId);
            $this->deleteFile($doc["imagem"]);
        }

        return "5;";

    }


    /**
     * Deleta arquivo
     * @param string $fileName
     */
    public function deleteFile($fileName)
    {
        $path = $this->getPath();
        unlink($path . $fileName);

    }


}
