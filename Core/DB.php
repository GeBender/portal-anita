<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework.
 *
 * PHP version 5.4.12
 *
 * @category  Config
 * @package   Core
 * @author    Ge Bender <gesianbender@gmail.com>
 * @copyright 2014 - Cupcake Project
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 * @version   GIT: <git_id>
 * @link      http://cupcakephp.com.br
 */
class DB
{
    const DB_SACI = "saci";
    const DB_DVLOP = "cupcake";

    public static $con = array();

    public static $banco;

    public static $persistent = false;

    public static $showErrors = false;

    public static $debug = false;


    /**
     * Conecta ao banco de dados
     *
     * @param string $banco
     *
     * @return multitype:|PDO
     */
    public static function connect($banco = false, $force = false)
    {
        $conf = CupcakeConfig::getConfigData();
        self::$banco = $banco;

        if ((int) $banco === 1 || $banco === false || $banco === "default") {
            $compl = "";
            $k = 0;
        } else {
            $compl = $banco;
            $k = $banco;
        }

        if (isset(self::$con[$k]) === true && !$force) {
            return self::$con[$k];
        } else {
            $attr = array(
                    PDO::ATTR_PERSISTENT => self::$persistent,
                    PDO::ATTR_AUTOCOMMIT => true
            );

            if (self::$debug === true) {
                $attr[PDO::ATTR_ERRMODE] = PDO::ERRMODE_EXCEPTION;
            }

            if (self::$showErrors === true) {
                $attr[PDO::ATTR_ERRMODE] = PDO::ERRMODE_EXCEPTION;
            }

            if (isset($conf["_dbPort" . $compl]) === true) {
                $conf["_dbPort" . $compl] = $conf["_dbPort" . $compl];
            } else {
                $conf["_dbPort" . $compl] = "3306";
            }

            $attr[PDO::ATTR_TIMEOUT] = 60;
            
            $con = new PDO("mysql:host=" . $conf["_dbHost" . $compl] . ";port=" . $conf["_dbPort" . $compl] . ";dbname=" . $conf["_dbDatabase" . $compl], $conf["_dbUser" . $compl], $conf["_dbPasswd" . $compl], $attr);
            
            // if (Cupcake::isCupcakeer()) {
                $con->query("SET SESSION sql_mode = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION'");
                // $con->query("SET SESSION validate_password_policy = LOW");
                // $con->query("SET NAMES 'utf8'");
                // $con->query("SET SESSION SQL_SAFE_UPDATES = 0");
            // }

            $con->beginTransaction();
            
            self::$con[$k] = $con;

            return $con;
        }//end if

    }
    //ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION

    /**
     * Executa query de devolve retorno
     *
     * @param Sql $sql
     * @param array $bindValues
     * @param int $banco
     *
     * @return array
     */
    public static function restore($sql, $bindValues = array(), $banco = false)
    {
        // self::run("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION'");
        // try {
            $con = self::connect($banco);
            $con->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmt = $con->prepare($sql);
            if (count($bindValues) > 0) {
                foreach ($bindValues as $parametro => $valor) {
                    $stmt->bindValue($parametro, $valor);
                }
            }

            $stmt->execute();

            $resultSet = array();
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $resultSet[] = $row;
            }

            return $resultSet;
        // } catch (PDOException $erro) {
        //     dbg($erro, true);
        // }//end try

    }


    /**
     * Retorna o total de linhas do select anterior
     *
     * @param int $banco
     *
     * @return int
     */
    public static function rowCount($banco = false)
    {
        $con = self::connect($banco);
        $foundRows = $con->query("SELECT FOUND_ROWS() rows")->fetchColumn();

        return $foundRows;

    }


    /**
     * Executa uma query do tipo UPDATE
     *
     * @param string $sql
     * @param array $bindValues
     * @param int $banco
     *
     * @return PDOStatement
     */
    public static function update($sql, $bindValues = array(), $banco = false)
    {
        return self::run($sql, $bindValues, $banco);

    }


    /**
     * Executa uma query do tipo INSERT
     *
     * @param string $sql
     * @param array $bindValues
     * @param int $banco
     *
     * @return PDOStatement
     */
    public static function insert($sql, $bindValues = array(), $banco = false)
    {
        if($banco === false) {
            $banco = self::$banco;
        } 
        return self::run($sql, $bindValues, $banco);
    }


    /**
     * Executa uma query do tipo DELETE
     *
     * @param string $sql
     * @param array $bindValues
     * @param int $banco
     */
    public static function delete($sql, $bindValues = array(), $banco = false)
    {
        return self::run($sql, $bindValues, $banco);

    }


    /**
     * Executa uma query do tipo indefinido
     *
     * @param string $sql
     * @param array $bindValues
     * @param int $banco
     *
     * @return PDOStatement
     */
    public static function run($sql, $bindValues = array(), $banco = false)
    {
        // try {
            $con = self::connect($banco, true);
            $con->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmt = $con->prepare($sql);
            if (count($bindValues) > 0) {
                foreach ($bindValues as $parametro => $valor) {
                    $stmt->bindValue($parametro, $valor);
                }
            }

            $stmt->execute();
            $con->commit();
            $con->beginTransaction();
            return $stmt;
        // } catch (PDOException $erro) {
        //     dbg($erro, true);
        // }

    }


}
