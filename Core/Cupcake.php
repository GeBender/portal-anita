<?php
/**
 * CupcakePHP : Rapid and Tast Development Framework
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
@header('Content-Type: text/html; charset=utf-8');
set_include_path(dirname(dirname(__FILE__)));

require_once 'vendor/autoload.php';
require_once 'Core/Debug.php';
require_once 'Core/Requirer.php';

Requirer::file('config.CupcakeConfig');
Requirer::file('Core.DB');
Requirer::file('Core.Auth');
Requirer::file('Core.Flash');
Requirer::file('Core.Criptonita');
Requirer::file('Core.NoInjection');

/**
 * Bootstrap class
 *
 * @category Builder
 * @package  Core
 * @author   Ge Bender <gesianbender@gmail.com>
 * @license  http://www.opensource.org/licenses/mit-license.php MIT License
 * @link     http://cupcakephp.com.br
 */
class Cupcake
{

    public static $conf;

    public static $userSession;

    public static $path;

    public static $here;

    public static $controller;

    public static $action;

    public static $vars = array();

    public static $params;

    public static $controllers = array();

    public static $models = array();

    public static $helpers = array();

    public static $plugins = array();

    public static $layout = 'default';


    /**
     * Construtor, roda o framework e devolve a view renderizada
     *
     * @return string
     */
    public static function bake()
    {
        self::$conf = CupcakeConfig::getConfigData();

        @session_start();
        self::registerUser();
        self::errorControl();
        self::definePath();
        self::cleanData();
        self::recuperaDados();
        
        $controller = self::defineController();
        self::$controller = self::usesController($controller);
        self::defineAction($controller);

        self::defineParams();
                
        $content = self::runAction();

        echo $content;

    }


    /**
     * Aplica handler de erro de acordo com o usuario
     *
     * @return void
     */
    public static function errorControl()
    {
        if (self::isCupcakeer() === true) {
            // ini_set('display_errors', true);
            // ini_set('error_reporting', (E_ALL ^ E_DEPRECATED ^ E_STRICT));
        }

    }


    /**
     * Retrieve App url
     *
     * @return string
     */
    public static function url()
    {
        $protocol = self::getUrlProtocol();
        $url = $protocol.'://' . $_SERVER['HTTP_HOST'] . '/';
        if (isset(self::$conf['appFolder']) === true) {
            $url .= ((bool) self::$conf['appFolder']) ? self::$conf['appFolder'] . '/' : "";
        }

        return $url;

    }


    /**
     * Retrieve URL Protocol
     *
     * @return string
     */
    public static function getUrlProtocol()
    {
        if (isset($_SERVER['HTTPS']) === true) {
            $protocol = 'https';
        } else {
            $protocol = 'http';
        }

        return $protocol;

    }


    /**
     * Limpa alguns globais
     *
     * @return void
     */
    public static function cleanData()
    {
        $_POST = self::cleanArray($_POST);
        $_GET = self::cleanArray($_GET);

    }


    /**
     * Limpa um array
     *
     * @param unknown $input > um array com algum valor vazio (ou nao)
     *
     * @return multitype:
     */
    public static function cleanArray($input)
    {
        if (is_array($input) === false) {
            $input = array();
        }

        foreach ($input as &$value) {
            if (is_array($value) === true) {
                $value = self::cleanArray($value);
            }
        }

        return array_filter($input);

    }


    /**
     * Registra o usuario da SESISON no objeto
     *
     * @return void
     */
    public static function registerUser()
    {
        if (isset($_SESSION['sessao']) === true) {
            self::$userSession = $_SESSION['sessao'];
        } else if (isset($_COOKIE['loginIntranetAnita']) === true) {
            $userId = base64_decode($_COOKIE['loginIntranetAnita']);
            $UsuariosController = self::usesController('Usuarios');
            $usuario = $UsuariosController->getToLoginPeloId($userId);
            self::$userSession = $usuario;
            $_SESSION["sessao"] = $usuario;
        }

    }


    /**
     * Recupera os dados de navegacao postados pelo framework
     *
     * @return void
     */
    public static function recuperaDados()
    {
        if (isset($_GET['navData']) === true) {
            $navData = Criptonita::decode($_GET['navData']);
            $navData = unserialize($navData);

            if (is_array($navData) === false) {
                $navData = array();
            }

            $_POST = array_merge($navData, $_GET);
            $_GET = $_POST;
        }

    }


    /**
     * Executa o metodo dinamicamente pelo framework
     *
     * @return string
     */
    public static function runAction()
    {
        if (isset(self::$action) === true) {
            $controller = self::$controller;
            $action = self::$action;

            return $controller->$action();
        }

    }


    /**
     * Define um controler para o framework
     *
     * @return string
     */
    public static function defineController()
    {
        // var_dump(self::$path[0]);
        // var_dump(self::getControllerName(self::$path[0]));
        // var_dump(Requirer::hasFile('controllers.' . self::getControllerName(self::$path[0])));
        // die;
        if (Requirer::hasFile('controllers.' . self::getControllerName(self::$path[0])) === true) {
            $controller = ucfirst(self::$path[0]);
        } else {
            if (self::$path == null) {
                self::$path = array();
            }
            @array_unshift(self::$path, 'index');
            $controller = 'Index';
        }

        return $controller;

    }


    /**
     * Define o metodo dinamicamente pela url
     *
     * @return void
     */
    public static function defineAction($controller)
    {
        self::$action = 'index';
        if (isset(self::$path[1]) === true) {
            if (self::$path[1] !== '') {
                $name = explode('.', self::$path[1]);
                $basename = self::camelVar($name[0]);
                self::$action = basename($basename);
            }
        }
        return self::$action;

    }


    /**
     * Define os parametros dinamicamente
     *
     * @return void
     */
    public static function defineParams()
    {
        for ($i = 2; isset(self::$path[$i]); $i++) {
            if (self::$path[$i] !== '') {
                self::$params[] = urldecode(self::$path[$i]);
            }
        }

    }

    public static function param($index)
    {
        return (isset(self::$params[($index -1)]) ===  true) ? self::$params[($index -1)] : false;
    }


    /**
     * Formata uma string para o modelo Camel
     *
     * @param string $str > String a ser convertida
     *
     * @return string
     */
    public static function camelVar($str)
    {
        $strArray = explode('-', $str);
        $camel = '';
        foreach ($strArray as $k => $v) {
            if ($k > 0) {
                $v = ucfirst($v);
            }

            $camel .= $v;
        }

        return $camel;

    }


    /**
     * Define o caminho
     *
     * @return void
     */
    public static function definePath()
    {
        $parsedUrl = str_replace('/' . self::$conf['appFolder'] . '/', '', parse_url($_SERVER['REQUEST_URI']));

        self::$path = explode('/', $parsedUrl['path']);
        if ((bool) self::$conf['appFolder'] === false) {
            array_shift((self::$path));
        }
        if(self::$path[0] === '') {
            array_shift((self::$path));
        }
        self::$here = self::url() . implode('/', self::$path);

        if (isset(self::$path[0]) === false) {
            self::$path[0] = 'index';
        }

    }


    /**
     * Renderiza tela do framework
     *
     * @param string $content > Caminho da view
     *
     * @return void
     */
    public static function render($content = false, $return = false)
    {
        if ($content === false) {
            $content = self::$path[0];
        }

        self::set('content', $content);

        $View = self::usesHelper('View');
        foreach (self::$models as $name => $class) {
            $name = str_replace('Model', '', $name);
            $View->$name = $class;
        }

        self::set('View', $View);
        $content = Requirer::render('view.layouts.' . self::$layout, 'phtml', true);
        return $content;
    }


    /**
     * Seta o controller e deixa pronto par uso
     *
     * @param string $class > Nome do controller
     *
     * @return Controller:
     */
    public static function usesController($class)
    {
        $controllerName = self::getControllerName($class);
        $model = self::usesModel(self::camelVar($class));

        if (isset(self::$controllers[$controllerName]) === false) {
            Requirer::file('controllers.' . $controllerName);
            self::$controllers[$controllerName] = new $controllerName();

            if (isset($model) === true) {
                $className = self::camelVar($class);
                self::$controllers[$controllerName]->$className = $model;
            }
        }

        return self::$controllers[$controllerName];

    }


    /**
     * Carrega um model e deixa para uso
     *
     * @param string $class > nome do model
     *
     * @return Model
     */
    public static function usesModel($class)
    {
        $modelName = $class . 'Model';
        if (isset(self::$models[$modelName]) === false && Requirer::hasFile('model.' . $class) === true) {
            Requirer::file('model.' . $class);
            self::$models[$modelName] = new $modelName();
            self::$models[$modelName]->name = ucfirst($class);
        }

        if (isset(self::$models[$modelName]) === true) {
            return self::$models[$modelName];
        }

    }


    /**
     * Retrieve ControllerName
     *
     * @param string $class > Classe do controller
     *
     * @return string
     */
    public static function getControllerName($class)
    {
        return ucfirst(self::camelVar($class)) . 'Controller';

    }


    /**
     * Carrega um helper
     *
     * @param string $class > Nome do helper
     *
     * @return Helper
     */
    public static function usesHelper($class)
    {
        $helperName = ucfirst($class) . 'Helper';

        if (isset(self::$helpers[$helperName]) === false) {
            Requirer::file('helpers.' . $helperName);
            self::$helpers[$helperName] = new $helperName();

            self::set($helperName, self::$helpers[$helperName]);
        }

        return self::$helpers[$helperName];

    }


    /**
     * Carrega um plugin
     *
     * @param string $pluginName > Nome do plugin
     *
     * @return Plugin:
     */
    public static function usesPlugin($pluginName)
    {
        if (isset(self::$plugins[$pluginName]) === false) {
            Requirer::file("plugins.{$pluginName}.{$pluginName}");
            self::$plugins[$pluginName] = new $pluginName();
        }

        return self::$plugins[$pluginName];

    }


    /**
     * Carrega um component
     *
     * @param string $componentName > Nome do component
     *
     * @return void
     */
    public static function loadComponent($componentName)
    {
        self::showComponent($componentName, true);

    }


    /**
     * Carrega o componente
     *
     * @param string $componentName > Nome do componente
     * @param bool   $noRender      > Se vai ou nao renderizar
     *
     * @return void
     */
    public static function showComponent($componentName, $noRender = false)
    {
        $componentClassName = self::getComponentName($componentName);

        $path = 'components.' . $componentName . 'Component';
        if (Requirer::hasFile($path) === true) {
            Requirer::file($path);

            $Component = new $componentClassName($componentName);
        } else {
            Requirer::file('Core.Component');
            $Component = new Component($componentName);
        }

        $Component->work();
        if ($noRender === false) {
            $Component->render();
        }

    }


    /**
     * Retorna o nome da classe
     *
     * @param string $componentName > Nome do componente
     *
     * @return string
     */
    public static function getComponentName($componentName)
    {
        $componentClassName = explode('.', $componentName);
        $componentClassName = array_pop($componentClassName);
        $componentClassName .= 'Component';

        return $componentClassName;

    }


    /**
     * Verifica se o acesso eh de desenvolvedor
     *
     * @return boolean
     */
    public static function isCupcakeer()
    {   //return true;
        if ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === 'local.host' || $_SERVER['SERVER_NAME'] === 'anita.dev' || $_SERVER['SERVER_NAME'] === 'anita.local' ||  strstr($_SERVER['PHP_SELF'], 'homolog')) {
            return true;
        } else {
            return false;
        }

    }


    /**
     * Seta uma variavel
     *
     * @param string   $name > Nome da variavel
     * @param multiple $var  > Valor da variavel
     *
     * @return void
     */
    public static function set($name, $var)
    {
        self::$vars[$name] = $var;

    }


    /**
     * Retorna o valor de uma variavel
     *
     * @param string $name > Nome da variavel
     *
     * @return multitype
     */
    public static function get($name)
    {
        if (isset(self::$vars[$name]) === true) {
            return self::$vars[$name];
        }

    }


    /**
     * Verifica se a navegacao eh via Ajax
     *
     * @return boolean
     */
    public static function ajaxDetect()
    {
        if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) === false && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            return true;
        } else {
            return false;
        }

    }


    /**
     * Retorna a url do index do sistema
     *
     * @return string
     */
    public static function getIndex()
    {
        return self::$conf['url'];

    }


    /**
     * Retorna o endereco atual do script
     *
     * @return void
     */
    public static function here()
    {
        return self::$here;

    }


    /**
     * Envia cabecalios para salvar arquivo
     *
     * @param string $file > Nome do arquivo a ser salvo
     *
     * @return void
     */
    public static function save($file)
    {
        header('Pragma: public');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Cache-Control: public');
        header('Content-Description: File Transfer');

        header('Content-type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $file . '"; Content-Transfer-Encoding: binary');

    }


}
