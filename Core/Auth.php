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

class Auth
{

    private static $_permissions = array();

    private static $_allowedUrls = array();

    private static $_allowedProfiles = array();

    private static $_allowExceptions = array();


    public static function allowAllProfiles($permissions)
    {
        $permissions = self::toArray($permissions);
        foreach ($permissions as $permission) {
            self::$_permissions[$permission] = array();
        }
    }


    public static function denyAllProfiles($permissions)
    {
        $permissions = self::toArray($permissions);
        foreach ($permissions as $permission) {
            if (isset(self::$_permissions[$permission]) === true) {
                unset(self::$_permissions[$permission]);
            }
        }
    }


    public static function allowAllPermissions($profiles)
    {
        $profiles = self::toArray($profiles);
        foreach ($profiles as $profile) {
            self::$_allowedProfiles[$profile] = true;
        }
    }


    public static function denyAllPermissions($profiles)
    {
        $profiles = self::toArray($profiles);
        foreach ($profiles as $profile) {
            if (isset(self::$_allowedProfiles[$profile]) === true) {
                unset(self::$_allowedProfiles[$profile]);
            }
        }
    }


    public static function allowUrl($url, $profiles = array())
    {
        $profiles = self::toArray($profiles);

        if (isset(self::$_allowedUrls[$url]) === true) {
            $urls = self::$_allowedUrls[$url];
        } else {
            $urls = array();
        }

        self::$_allowedUrls[$url] = array_merge($urls, $profiles);
    }


    public static function allow($permission, $profiles)
    {
        $profiles = self::toArray($profiles);
        self::setPermission($permission, $profiles);
    }


    public static function deny($permission, $profiles)
    {
        self::addAllowException($permission, $profiles);

        $profiles = self::toArray($profiles);
        foreach ($profiles as $profile) {
            if (isset(self::$_permissions[$permission][$profile]) === true) {
                self::unsetPermission(self::$_permissions[$permission][$profile]);
            }
        }
    }


    public static function addAllowException($permission, $profiles)
    {
        $profiles = self::toArray($profiles);
        foreach ($profiles as $profile) {
            if (isset(self::$_allowExceptions[$profile]) === true) {
                $exceptions = self::$_allowExceptions[$profile];
            } else {
                $exceptions = array();
            }

            self::$_allowExceptions[$permission] = array_merge($exceptions, array(
                $profile
            ));
        }
    }

    public static function isInternal()
    {
        return (in_array($_SERVER['REMOTE_ADDR'], CupcakeConfig::getIntranetIPs()));
    }

    public static function isSuperUser()
    {
        return (in_array(Cupcake::$userSession['cont_usr_login'], CupcakeConfig::getSuperUsers()));
    }

    public static function checkAuth($permission)
    {
        $permissionOk = self::hasPermission($permission);
        $deDentro = self::isInternal();
        $superUser = self::isSuperUser();
        if (
            $permissionOk === true &&
            (
                $deDentro === true ||
                $superUser === true
            )
        ) {
            return true;
        }

        return false;
    }

    public static function check($permission, $scape = false, $msg = false)
    {
        if (self::checkAuth($permission)) {
            return true;
        } else if ($scape === true && self::checkUrlPermission() === false) {
            self::getOut($scape, $msg);
        }

        return false;
    }

    public static function getOut($scape, $msg)
    {
        if ($msg === true) {
            Flash::setAlert($msg);
        }

        header("location:" . $scape);
        exit();
    }


    public static function hasPermission($permission)
    {
        $singlePermission = self::checkSinglePermission($permission);
        $profilePermission = self::checkProfilePermission($permission);
        $fullPermission = self::checkFullPermission($permission);

        if ($singlePermission === true || $profilePermission === true || $fullPermission === true) {
            return true;
        }

        return false;
    }


    public static function checkSinglePermission($permission)
    {
        if (isset(self::$_permissions[$permission]) === true) {
            if (in_array(Cupcake::$userSession["tp_usr_nome"], self::$_permissions[$permission]) === true) {
                return true;
            }
        }

        return false;
    }


    public function checkUrlPermission()
    {
        if (isset(self::$_allowedUrls[Cupcake::$here]) === true && (self::isInternal() || self::isSuperUser())) {
            if (in_array(Cupcake::$userSession["tp_usr_nome"], self::$_allowedUrls[Cupcake::$here]) === true || count(self::$_allowedUrls[Cupcake::$here]) === false) {
                return true;
            }
        }

        return false;
    }


    public static function checkProfilePermission($permission)
    {
        if (isset(self::$_permissions[$permission]) === true) {
            if (count(self::$_permissions[$permission]) === false) {
                return true;
            }
        }

        return false;
    }


    public static function checkFullPermission($permission)
    {
        if (isset(self::$_allowExceptions[$permission]) === true) {
            $allowException = self::$_allowExceptions[$permission];
        } else {
            $allowException = array();
        }

        if (array_key_exists(Cupcake::$userSession["tp_usr_nome"], self::$_allowedProfiles) === true && in_array(Cupcake::$userSession["tp_usr_nome"], $allowException) === false) {
            return true;
        }

        return false;
    }


    public static function setPermission($permission, $profiles)
    {
        if (isset(self::$_permissions[$permission]) === true) {
            $permissions = self::$_permissions[$permission];
        } else {
            $permissions = array();
        }

        self::$_permissions[$permission] = array_merge($permissions, $profiles);
    }


    public function unsetPermission($permission)
    {
        if (isset(self::$_permissions[$permission]) === true) {
            unset(self::$_permissions[$permission]);
        }
    }


    public static function toArray($data)
    {
        if (is_array($data) === false) {
            return array(
                $data
            );
        }

        return $data;
    }
}
