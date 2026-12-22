<?php

class NoInjection
{


    public static function sql($sql)
    {
        $sql = preg_replace(self::mbSqlRegcase("/(distinct |having |truncate |replace |handler |like | as |or |procedure |limit |order by |group by | asc| desc|from |update |select |insert |delete |where |drop table |show tables |#|\*|\\\\)/"), "", $sql);

        $sql = trim($sql);
        $sql = strip_tags($sql);
        $sql = addslashes($sql);

        return $sql;

    }


    public static function xss($str)
    {
        $str = strip_tags($str);
        $str = utf8_decode($str);
        $str = htmlspecialchars($str);

        $str = strtr($str, array(
                '\\' => '',
                '\'' => '',
                '|' => '',
                '>' => '',
                '<' => '',
                '"' => '',
                '--' => '',
                '%' => '',
                '(' => '',
                ')' => '',
                '[' => '',
                ']' => '',
                ':' => '',
                ';' => ''
        ));
        $str = trim($str);

        return $str;

    }


    public static function mbSqlRegcase($string, $encoding="auto")
    {
        $max = mb_strlen($string);
        $ret = '';
        for ($i = 0; $i < $max; $i++) {
            $char = mb_substr($string, $i, 1);
            $up = mb_strtoupper($char);
            $low = mb_strtolower($char);
            ($up !== $low) ? $ret .= '[' . $up . $low . ']' : $ret .= $char;
        }

        return $ret;

    }


}
