<?php
Requirer::file('Core.Model');

class CentrosDeLucroModel extends Model
{

    public $db = "2";

    public $table = "cl";

    public $PK = 'no';

    public $order = "name";

    public $fields = array(
            'no AS cod_grupo',
            'CONCAT(SUBSTRING(no, 1, (LENGTH(no)-2)), \'00\') AS cod_departamento',
            'CONCAT(SUBSTRING(no, 1, (LENGTH(no)-3)), \'000\') AS cod_centro_de_lucro',
            'name AS nome',
            'sname AS nome_curto',
    );

    public $direction = "ASC";

    public $pageSize = 100;


    public function identificaGrupos($ids, $grupos)
    {
        $gruposIds = explode(",", $ids);
        $gruposIdentificados = array();
        $achou = false;
        foreach ($gruposIds as $grupoId) {
            foreach ($grupos as $grupo => $subgrupos) {
                if (isset($subgrupos[$grupoId]) === true) {
                    $gruposIdentificados[] = $grupo . " - " . $subgrupos[$grupoId];
                    $achou = true;
                }
            }

            if ($achou === false) {
                $gruposIdentificados[] = "# Não identificado";
            }

            $achou = false;
        }

        return $gruposIdentificados;

    }


    public function identificaGrupo($id, $grupos)
    {
        $achou = false;
        foreach ($grupos as $grupo => $subgrupos) {
            if (isset($subgrupos[$id]) === true) {
                $grupoNome = $grupo . " - " . $subgrupos[$id];
                $achou = true;
            }
        }

        if ($achou === false) {
            $gruposNome = "# Não identificado";
        }

        return $grupoNome;

    }


}
