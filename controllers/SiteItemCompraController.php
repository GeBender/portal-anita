<?php
Requirer::file('Core.Controller');

class SiteItemCompraController extends Controller
{
    public $allowToAll = true;
    
    public function getReservedByInternalCode($internalCode) {
        $reservados = $this->newSelect([
            'conditions' => [
                'itc_codigo_interno = ' . $internalCode,
                "itc_status = '".utf8_decode('Aguardando separação')."'"
            ]
        ])->listAll();

        return $reservados;
    }
}
