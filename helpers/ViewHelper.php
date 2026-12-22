<?php
Requirer::file('Core.Helper');

class ViewHelper extends Helper
{


    public function inteiro($v)
    {
        return str_replace("_", "", NoInjection::sql($v));

    }


    public function dateToData($v, $formato)
    {
        $v = explode("-", $v);
        $v = mktime(null, null, null, $v[1], $v[2], $v[0]);
        return date($formato, $v);

    }


    public function dateTimeToDataHora($v, $formato)
    {
        $v = explode(" ", $v);
        $d = explode("-", $v[0]);
        $h = explode(":", $v[1]);

        $v = mktime($h[0], $h[1], $h[2], $d[1], $d[2], $d[0]);

        return date($formato, $v);

    }


    public function labelDistinct($dados, $sep, $label="default", $extra=false)
    {
        $dados = explode($sep, $dados);
        $return = array();

        if ((bool) $label === true) {
            foreach ($dados as $dado) {
                $return[$dado] = $this->label($dado, $label, $extra)."\n";
            }

            return implode("&nbsp;", $return);
        } else {
            foreach ($dados as $dado) {
                $return[$dado] = $dado;
            }

            return implode($sep." ", $return);
        }

    }


    public function labelList($dados, $sep, $label="default", $extra=false)
    {
        $dados = explode($sep, $dados);
        $labels = '';
        foreach ($dados as $dado) {
            $labels .= $this->label($dado, $label, $extra)."\n";
        }

        return $labels;

    }


    public function label($txt, $label="default", $extra=false)
    {
        if ((bool) $txt === true) {
            return "<span class='label label-{$label}' {$extra}>{$txt}</span>";
        }

        return false;

    }


    public function thumb($url)
    {
        return str_replace("/files/", "/files/thumbnail/", $url);

    }


    public function monetario($v, $moeda="R$")
    {
        $return = array();
        if ((bool) $moeda === true) {
            $return[] = $moeda;
        }

        $return[] = number_format($v, 2, ",", ".");
        return implode(" ", $return);

    }


    public function porcentagem($v)
    {
        return str_replace(",00", "", $v)."%";

    }


    public function normalCase($str)
    {
        return ucfirst(strtolower($str));

    }


    public function cep($cep)
    {
        if (strchr($cep, '-') === true) {
            return $cep;
        }

        $cep1 = str_pad(substr($cep, 0, (strlen($cep) - 3)), 5, '0', STR_PAD_LEFT);
        $cep2 = substr($cep, (strlen($cep) - 3));

        return $cep1."-".$cep2;

    }


}
