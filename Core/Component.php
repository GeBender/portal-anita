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
Requirer::file("Core.Controller");

class Component extends Controller
{

    public $name;


    public function __construct($componentName)
    {
        $this->name = str_replace("Component", "", $componentName);

    }


    public function work()
    {

    }


    public function render($layout=false, $return = false)
    {
        foreach (Cupcake::$models as $modelName => $modelClass) {
            $modelName = str_replace("Model", "", $modelName);
            $$modelName = $modelName;
            $this->set($modelName, $modelClass);
        }

        foreach (Cupcake::$helpers as $helperName => $helperClass) {
            $helperName = str_replace("Helper", "", $helperName);
            $$helperName = $helperName;
            $this->set($helperName, $helperClass);
        }

        foreach (Cupcake::$controllers as $controllerName => $controllerClass) {
            $$controllerName = $controllerName;
            $this->set($controllerName, $controllerClass);
        }

        $name = $this->fixViewName($this->name);
        $layout = ($layout === false) ? "view.components.{$name}" : $layout; 
        Requirer::render($layout);

    }


    public function fixViewName($name)
    {
        $name = explode(".", $name);
        $last = array_pop($name);
        $last = lcfirst($last);
        $name[] = $last;
        $name = implode(".", $name);

        return $name;

    }


}
