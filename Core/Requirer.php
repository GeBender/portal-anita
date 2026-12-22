<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework.
 *
 * PHP version 5.4.12
 *
 * @category  Builder
 * @package   Core
 * @author    Ge Bender <gesianbender@gmail.com>
 * @copyright 2014 - Cupcake Project
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 * @version   GIT: <git_id>
 * @link      http://cupcakephp.com.br
 */

/**
 * Requirer class > facilita a unclisao de arquivos
 *
 * @category Builder
 * @package  Core
 * @author   Ge Bender <gesianbender@gmail.com>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT License
 * @link     http://cupcakephp.com.br
 */
class Requirer
{


    /**
     * Inclui um arquivo
     *
     * @param string $path > Caminho
     * @param string $extensao > Extensao
     *
     * @return string
     */
    public static function file($path, $extensao = 'php')
    {
        $path = self::getPath($path, $extensao);
        extract(Cupcake::$vars);

        require_once $path;

    }


    /**
     * Renderiza um arquivo
     *
     * @param string $path > Caminho
     * @param string $extensao > Extensao
     *
     * @return string
     */
    public static function render($path, $extensao = 'phtml', $return = false)
    {
        $path = self::getPath($path, $extensao);
        extract(Cupcake::$vars);

        if ($return) {
            ob_start();
                require $path;
                $return = ob_get_contents();
            ob_end_clean();
            return $return;
        } else {
            require $path;
        }
    }


    /**
     * Verifica se arquivo existe
     *
     * @param string $path > Caminho
     * @param string $extensao > Extensao
     *
     * @return boolean
     */
    public static function hasFile($path, $extensao = 'php')
    {
        $path = self::getPath($path, $extensao);

        return file_exists($path);

    }


    /**
     * Monta o caminho completo
     *
     * @param string $path > Caminho
     * @param string $extensao > Extensao
     *
     * @return string
     */
    public static function getPath($path, $extensao = 'php')
    {
        $s = DIRECTORY_SEPARATOR;
        $baseDir = dirname(dirname(__FILE__)) . $s;

        return $baseDir . str_replace('.', $s, $path) . '.' . $extensao;

    }


}

