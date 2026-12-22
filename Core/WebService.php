<?php
class WebService
{

    public static $con;

    public static $intermitente;


    public static function connect($url)
    {
        try {
            self::$con = new SoapClient($url);
        } catch (SoapFault $E) {
            if ((bool) self::$intermitente === true) {
                self::tentaConnectarDeVovo($url);
            } else {
                dbg("Erro ao conectar aos correios: ".$E->faultstring, true);
            }
        }

    }


    public static function getResponse($method, $params)
    {
        try {
            return @self::$con->$method($params);
        } catch (SoapFault $E) {
            if ((bool) self::$intermitente === true) {
                return self::tentaMetodoDeVovo($method, $params);
            } else {
                dbg("Erro executar método do webservice: ".$E->faultstring, true);
            }
        }

    }


    public static function tentaConnectarDeVovo($url)
    {
        sleep(self::$intermitente);
        self::connect($url);

    }


    public static function tentaMetodoDeVovo($method, $params)
    {
        sleep(self::$intermitente);
        return self::getResponse($method, $params);

    }


    public static function intermitente($tempo=3)
    {
        self::$intermitente = $tempo;

    }


}
