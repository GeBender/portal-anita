<?php
Requirer::file('Core.Model');

class DocumentosDoClienteModel extends Model
{

    public $table = "documentos_do_cliente";

    public $PK = "id";

    public $order = "data";

    public $direction = "DESC";

    public $pageSize = 100;

    public $docDir = "server/php/cli_docs";

    public $tipos = array(
            "foto" => "Foto do cliente",
            "rg_frente" => "RG ou similares - frente",
            "rg_verso" => "RG ou similares - verso",
            "cpf" => "CPF",
            "conprovante_residencia" => "Comprovante de residência",
            "comprovante_renda" => "Comprovante de renda",
            "certidao_casamento" => "Certidão de casamento",
            "otros" => "Outros"
    );


    public function getTipo($tipo)
    {
        return $this->tipos[$tipo];

    }


}
