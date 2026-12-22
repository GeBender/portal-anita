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

class Controller
{

    public $helpers = array(
        "Sql",
        "Paginate"
    );

    public $name;

    public $model;

    public $request = array();

    public $allowToAll = false;

    public $allow;

    public $defaultConf;

    public $homologConf;


    /**
     *  Inicia os trabalhos
     */
    public function __construct()
    {
        Cupcake::set("user", Cupcake::$userSession);

        Auth::AllowUrl(Cupcake::url() . Cupcake::$userSession["tp_usr_index"], Cupcake::$userSession["tp_usr_nome"]);
        Auth::AllowUrl(Cupcake::url() . "login");
        Auth::AllowUrl(Cupcake::url() . "metas-ranking/salva-dinamicas");
        Auth::AllowUrl(Cupcake::url() . "metas-ranking/salva180");
        Auth::AllowUrl(Cupcake::url() . "metas-ranking/salva-inadimplencias");
        Auth::AllowUrl(Cupcake::url() . "compras/carteira-de-compras-abertas-csv");
        Auth::AllowUrl(Cupcake::url() . "clientes/importa-acoes-prisma");

        Auth::allowAllPermissions("Suporte");
        Auth::allowAllPermissions("Administrador");
        Auth::allowAllPermissions("Administrativo");

        if ($this->allowToAll === true) {
            $this->allow = array();
        }

        Auth::allow(get_class($this), $this->allow);

        if (isset(Cupcake::$userSession) === true) {
            $scape = Cupcake::$userSession["tp_usr_index"];
        } else {
            $scape = "sair";
        }
        $controller = Cupcake::defineController();
        Cupcake::defineAction($controller);

        if ($this->allowToAll === false) {
            if (!Auth::checkAuth(get_class($this)) && $controller !== 'Index' && Cupcake::$action !== 'login' && Cupcake::$action !== 'entrar') {
                Auth::getOut('/', 'faça login');
            }
            Auth::check(get_class($this), Cupcake::url() . $scape, "Permissão negada!");
        }

        Cupcake::cleanData();

        $this->request = array_merge($_GET, $_POST);
        if (isset(Cupcake::$params) === true) {
            $params = array(
                "params" => Cupcake::$params
            );
            $this->request = array_merge($params, $this->request);
        }

        $this->name = get_class($this);
        $this->model = str_replace("Controller", "", get_class($this));

        foreach ($this->helpers as $helper) {
            $this->$helper = Cupcake::usesHelper($helper);
        }

        if (isset($this->request['navData']) === true) {
            $this->request['navData'] = unserialize(Criptonita::decode($this->request['navData']));
        }
    }


    /**
     * Renderiza a capa
     */
    public function index()
    {
        Cupcake::render('index');
    }

    public function justLogged()
    {
        if (!Cupcake::$userSession) {
            header('location: /');
        }
    }

    /**
     * Deixa o controller restrito
     */
    public function restrito()
    {
        if (is_array(Cupcake::$userSession) === false && $this->allowToAll === false) {
            $this->sair();
        }
    }


    /**
     * Sai do sistema apagando a sessao e remetendo ao login
     */
    public function sair()
    {
        unset($_SESSION['sessao']);
        setcookie('loginIntranetAnita', null, -1);
        header('location:' . Cupcake::url());
        die();
    }


    /**
     * Renderiza a tela de login
     */
    public function login()
    {
        Cupcake::set("no_visible_elements", true);
        return Cupcake::render('login');
    }


    /**
     * Instancia um controlador
     *
     * @param string $controller
     */
    public function uses($controller)
    {
        $this->$controller = Cupcake::usesController($controller);
        return $this->$controller;
    }


    /**
     * Retorno o objeto para selects
     *
     * @param array $options
     *
     * @return Select
     */
    public function newSelect($options = array())
    {
        $return = new Select(Cupcake::$models[$this->model . "Model"], $options);
        return $return;
    }


    /**
     * @param array $options
     * @return Update
     */
    public function newUpdate($options = array())
    {
        $return = new Update(Cupcake::$models[$this->model . "Model"], $options);
        return $return;
    }


    /**
     * @param array $options
     * @return Create
     */
    public function newCreate($options = array())
    {
        $return = new Create(Cupcake::$models[$this->model . "Model"], $options);
        return $return;
    }


    /**
     * Identifica parametro dentre varios, nome ao boi
     *
     * @param string $nome
     * @param int $k
     */
    public function identificaParametroEmArray($nome, $k)
    {
        if (isset($this->request["params"][$k]) === true) {
            if ($this->request["params"][$k] !== false) {
                $this->request[$nome] = array(
                    $this->request["params"][$k]
                );
            }
        }
    }


    /**
     * Identifica um parametro, nome ao boi
     *
     * @param unknown $nome
     * @param unknown $k
     *
     * @return mixed
     */
    public function identificaParametro($nome, $k)
    {
        $k--;
        if (isset($this->request["params"][$k]) === true) {
            if ($this->request["params"][$k] !== false) {
                $this->request[$nome] = $this->request["params"][$k];
                return $this->request[$nome];
            }
        }
    }


    /**
     * Identifica todos parametros, nome aos bois
     *
     * @param array $array
     */
    public function identificaParametros($array)
    {
        foreach ($array as $k => $v) {
            $this->request[$v] = $this->request["params"][$k];
        }
    }


    /**
     * Prepara variaveis para rendereizar uma view pelo framework
     *
     * @param string $layout
     */
    public function render($layout = false, $return = false)
    {
        if (isset($_POST["print"]) === true || isset($_GET["print"]) === true) {
            Cupcake::$layout = ($_POST["print"] == '1') ? "printAnita" : "printStiloA";
        }

        unset($this->request["navData"]);
        $this->set("request", $this->request);

        foreach ($this->request as $k => $v) {
            $this->set($k, $v);
        }

        $content = Cupcake::render($layout, $return);
        if ($return) {
            return $content;
        }

        echo $content;
    }


    /**
     * Ativa modo de depuracao de impressao (troca layout)
     */
    public function debugPrint()
    {
        Cupcake::$layout = "printStiloA";
        $this->request["print"] = true;
    }


    /**
     * Ativa modo de depuracao de geracao de arquivo (troca layout)
     */
    public function debugSave()
    {
        Cupcake::$layout = "blank";
    }


    /**
     * Setter simples
     *
     * @param string $name
     * @param mixed $v
     */
    public function set($name, $v)
    {
        Cupcake::set($name, $v);
    }


    /**
     * getter simples
     *
     * @param string $name
     */
    public function get($name)
    {
        return Cupcake::get($name);
    }


    /**
     * Atalho para a execucao de um select padrao
     *
     * @return ResultSet
     */
    public function listAll()
    {
        $Select = $this->newSelect();
        return $Select->listAll();
    }


    /**
     * Salva o resultado do que foi renderizado
     *
     * @param string $filename
     */
    public function save($filename)
    {
        Cupcake::$layout = "blank";

        header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
        header("Last-Modified: " . gmdate("D,d M YH:i:s") . " GMT");
        header("Cache-Control: no-cache, must-revalidate");
        header("Pragma: no-cache");
        header("Content-type: text/html");
        header("Content-Disposition: attachment; filename='" . $filename . "'");

        header("Content-Type: application/force-download");
        header("Content-Type: application/octet-stream");
        header("Content-Type: application/download");
        header("Content-Description: File Transfer");
    }


    /**
     * Carrega um plugin no Cupcake
     *
     * @param string $pluginName
     *
     * @return mixed
     */
    public function usesPlugin($pluginName)
    {
        $this->$pluginName = Cupcake::usesPlugin($pluginName);
    }


    /**
     * Define que a tela ser? com layout sem elementos perif?ricos
     */
    public function hideElements()
    {
        Cupcake::set("no_visible_elements", true);
    }


    /**
     * Deleta um registro do modelo setado
     *
     * @param int $pkVal
     *
     * @return ResultSet
     */
    public function delete($pkVal)
    {
        $Sql = new DvlopDelete(Cupcake::$models[$this->model . "Model"]);
        $Sql->addCondition($Sql->getPK() . " = :pk", array(
            ":pk" => $pkVal
        ));

        return $Sql->run();
    }


    /**
     * Deleta os registros do modelo que passarem nas condi??es
     *
     * @param array $conditions
     *
     * @return ResultSet
     */
    public function deleteWhere($conditions)
    {
        $Sql = new DvlopDelete(Cupcake::$models[$this->model . "Model"]);
        foreach ($conditions as $condition) {
            $Sql->addCondition($condition);
        }

        return $Sql->run();
    }


    /**
     * Retorna o valor de confugira??o de acordo com o ambiente
     *
     * @param string $config
     *
     * @return mixed
     */
    public function getConfig($config = false)
    {
        if (Cupcake::isCupcakeer() === true && isset($this->homologConf[$config]) === true) {
            return $this->homologConf[$config];
        } else if (isset($this->defaultConf[$config]) === true) {
            return $this->defaultConf[$config];
        }
    }


    /**
     * Altera config de recursividade acima, do model
     * @param unknown $recursivityUp
     */
    public function recursivityUp($recursivityUp)
    {
        $modelName = $this->model;
        $this->$modelName->recursivityUp = $recursivityUp;
    }


    /**
     * Seleciona dados de um hasMany
     *
     * @param string $child
     * @param int $id
     *
     * @return array
     */
    public function getChildren($child, $id)
    {
        $parentModel = Cupcake::usesModel($this->model);
        $childModel = Cupcake::usesModel($child);
        $hasMany = $parentModel->hasMany[$child];

        $Select = new Select($childModel);
        $Select->addCondition($hasMany['FK'] . ' = :id', array(
            ':id' => $id
        ));
        $childs = $Select->listAll();

        return $childs->result;
    }


    public function allow($profiles)
    {
        $permission = get_class($this);
        Auth::deny($permission, $profiles);
        Auth::allow($permission, $profiles);

        if (Auth::checkFullPermission($permission) === false) {
            Flash::setAlert('Sem permissão para acessar esta página');
            header('Location:' . Cupcake::url());
        }
    }

    public function deny($profiles)
    {
        $permission = get_class($this);
        Auth::deny($permission, $profiles);
        // Auth::allow($permission, $profiles);

        if (Auth::checkFullPermission($permission) === false) {
            Flash::setAlert('Sem permissão para acessar esta página');
            header('Location:' . Cupcake::url());
        }
    }

    public function sanitize($string, $force_lowercase = true, $anal = false)
    {
        $strip = array(
            "~",
            "`",
            "!",
            "@",
            "#",
            "$",
            "%",
            "^",
            "&",
            "*",
            "(",
            ")",
            "_",
            "=",
            "+",
            "[",
            "{",
            "]",
            "}",
            "\\",
            "|",
            ";",
            ":",
            "\"",
            "'",
            "&#8216;",
            "&#8217;",
            "&#8220;",
            "&#8221;",
            "&#8211;",
            "&#8212;",
            "—",
            "–",
            ",",
            "<",
            ">",
            "/",
            "?"
        );
        $clean = trim(str_replace($strip, "", strip_tags($string)));
        $clean = preg_replace('/\s+/', "-", $clean);
        $clean = ($anal) ? preg_replace("/[^a-zA-Z0-9]/", "", $clean) : $clean;
        return ($force_lowercase) ?
            (function_exists('mb_strtolower')) ?
            mb_strtolower($clean, 'UTF-8') :
            strtolower($clean) :
            $clean;
    }
}
