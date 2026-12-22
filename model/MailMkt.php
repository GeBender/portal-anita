<?php
class CentrosDeLucroModel
{

    public function getTopo1()
    {
        Cupcake::$layout = 'blank';
        return Cupcake::render('ecommerce.mailmkt.topo1');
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
