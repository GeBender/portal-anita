<?php

Requirer::file('Core.DAO');

Class VendasPromoNatalDAO extends DAO
{

	public function __construct($model=false) {
		$model = (!$model) ? 'VendasPromoNatal' : $model;
		
		Cupcake::usesModel($model);
		parent::__construct($model);
	}

    public function temVenda($storeno, $pdvno, $xano) {
        $sql = "SELECT id, storeno, pdvno, xano, date, client, cpf, valor_compra, cupom_compra, valor_patrocinado, cupom_patrocinado, (cupom_compra+cupom_patrocinado) AS total, (sum(cupom_compra)+sum(cupom_patrocinado)) AS soma, doc
        FROM vendas_promo_natal VendasPromoNatal
        WHERE 1=1 AND (storeno = {$storeno}) AND (pdvno = {$pdvno}) AND (xano = {$xano}) ORDER BY VendasPromoNatal.id ASC";
        
        $query = DB::restore($sql, [], 1);
        if (!$query[0]["id"]) {
            $query = [];
        }
        return ((bool) count($query));
    }

    public function countCupons($cpf) {
        $qttyCupoms = $this->newSelect([
            'fields' => [
                'SUM(cupom_compra + cupom_patrocinado) AS cupons'
            ],
            'conditions' => [
                "cpf = '{$cpf}'"
            ]
        ])->listAll();
        var_dump($qttyCupoms); die;
        return (bool) $venda->total;
    }

    public function getAll($apartir=false) {
        $conditions = [];
        if ($apartir !== false) {
            $conditions[] = "id > {$apartir}";
        }
        $all = $this->newSelect([
            'conditions' => $conditions
        ])->listAll();

        return $all->result;
    }

    public function getByCPF($cpf=false) {
        $where = ($cpf) ? " WHERE cpf = '{$cpf}' " : "";
        $sql = "SELECT (sum(cupom_compra)+sum(cupom_patrocinado)) as cupons, cpf, count(*) compras, estado from vendas_promo_natal {$where} group by cpf order by 1 desc";
        return DB::restore($sql);
    }

    public function salva($venda) {
        $this->newCreate(array(
            'fields' => array(
                'storeno',
                'pdvno',
                'xano',
                'date',
                'client',
                'cpf',
                'valor_compra',
                'cupom_compra',
                'valor_patrocinado',
                'cupom_patrocinado',
                'doc',
                'estado'
            ),
            'values' => array(
                $venda['storeno'],
                $venda['pdvno'],
                $venda['xano'],
                $venda['date'],
                $venda['client'],
                $venda['cpf'],
                $venda['valor_compra'],
                $venda['cupom_compra'],
                $venda['valor_patrocinado'],
                $venda['cupom_patrocinado'],
                $venda['doc'],
                $venda['estado']
            )
        ))->run(1);
    }

}
