<?php
Requirer::file('Core.Controller');

class LinksController extends Controller
{

    public $allowToAll = true;


    public function getLinksDoTopo()
    {
        return $this->getLinks(array("link_topo = 'Sim'"));

    }


    public function getLinksDaCapa()
    {
        return $this->getLinks(array("link_capa = 'Sim'"));

    }


    public function getLinks($conditions)
    {
        $sql = "SELECT link_nome,
                       link_destino,
                       link_alvo,
                       link_icone_peq,
                       link_icone_grd
                  FROM adm_links
                 WHERE link_status = :status
                   AND (".implode(" AND ", $conditions).")
              ORDER BY link_ordem ASC";
        $bindValues = array(":status" => 'Ativo');
        $resultado = array();

        $retorno = DB::restore($sql, $bindValues);

        return $retorno;

    }


    public function alvo($alvo)
    {
        if ($alvo === 'Mesma janela') {
            return "_self";
        } else if ($alvo === 'Nova janela') {
            return "_blank";
        } else if ($alvo === 'Pop-up') {
            return false;
        }

    }


}
