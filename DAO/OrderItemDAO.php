<?php

Requirer::file('Core.DAO');

Class OrderItemDAO extends DAO
{

	public function __construct($model=false) {
		$model = (!$model) ? 'OrderItem' : $model;
		
		Cupcake::usesModel($model);
		parent::__construct($model);
	}

    public function jaIntegrado($com_id, $sku) {
        $reserved = $this->newSelect([
            'conditions' => [
                'com_id = "' . $com_id . '"',
                "itc_codigo_barras = '".$sku."'"
            ]
        ])->listAll();
        return (bool) count($reserved->result);
    }

	public function getReservedByInternalCode($internalCode) {
		$reserved = $this->newSelect([
            'conditions' => [
                'itc_codigo_interno = ' . $internalCode,
                "itc_status = '".utf8_decode('Aguardando separação')."'"
            ]
        ])->listAll();

        return $this->hydrateResultSet($reserved);
    }

    public function getReservedByCodeBar($codeBar) {
		$reserved = $this->newSelect([
            'conditions' => [
                'itc_codigo_barras = ' . $codeBar,
                "itc_status = '".utf8_decode('Aguardando separação')."'"
            ]
        ])->listAll();

        return $this->hydrateResultSet($reserved);
    }

    public function getLastOrder() {
        $lastOrder = $this->newSelect([
            'options' => [
                "LIMIT" => '1',
                "ORDER BY" =>  "com_id",
                "DIRECTION" => "DESC"
            ]
        ])->paginate();

        return $lastOrder->result[0];
    }

    public function getLastOrderId() {
        $lastOrder = $this->getLastOrder();
        return $lastOrder['com_id'];
    }

    public function create(OrderItemModel $OrderItem) {
        $this->newCreate(array(
            'fields' => array(
                'com_id',
                'itc_valor',
                'itc_desconto',
                'itc_nome',
                'itc_tamanho',
                'itc_qtde',
                'itc_disponivel',
                'itc_cor_saci',
                'itc_cor_site',
                'itc_codigo_interno',
                'itc_codigo_barras',
                'itc_status',
                'itc_pendencia_lojas',
                'itc_qtde_encontrado',
                'itc_qtde_recebido',
                'itc_reservado',
                'itc_data',
                'itc_loja',
                'itc_data_edicao',
                'itc_usr_edicao',
                'itc_trocado',
                'itc_ref_fabricante',
                'itc_foto'
            ),
            'values' => array(
                $OrderItem->com_id,
                $OrderItem->itc_valor,
                $OrderItem->itc_desconto,
                $OrderItem->itc_nome,
                $OrderItem->itc_tamanho,
                $OrderItem->itc_qtde,
                $OrderItem->itc_disponivel,
                $OrderItem->itc_cor_saci,
                $OrderItem->itc_cor_site,
                $OrderItem->itc_codigo_interno,
                $OrderItem->itc_codigo_barras,
                $OrderItem->itc_status,
                $OrderItem->itc_pendencia_lojas,
                $OrderItem->itc_qtde_encontrado,
                $OrderItem->itc_qtde_recebido,
                $OrderItem->itc_reservado,
                $OrderItem->itc_data,
                $OrderItem->itc_loja,
                $OrderItem->itc_data_edicao,
                $OrderItem->itc_usr_edicao,
                $OrderItem->itc_trocado,
                $OrderItem->itc_ref_fabricante,
                $OrderItem->itc_foto
            )
        ))->run('4');
    }

}
