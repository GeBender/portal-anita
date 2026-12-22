<?php
Requirer::file('Core.Controller');

class ComprasCotaController extends Controller
{
    public $allowToAll = true;
    
    public function getCotasDoAno($ano, $grupo) {
    	$Select = $this->newSelect(array(
                'cache' => true,
                // 'debug' => true
        ));
    	
        $Select->addCondition('ano = :ano', [':ano' => $ano]);
    	
        if ((bool) $grupo === true) {
            $Select->addCondition('grupo = :grupo', [':grupo' => $grupo]);
        }
    	return $Select->run();
    	
    }

    public function editar() {
        if (Cupcake::$userSession['tp_usr_id'] != '1' && Cupcake::$userSession['tp_usr_id'] != '61') {
            header('location:'. Cupcake::url());
            die;
        }
        
    	if(isset($this->request['ano']) === false) {
    		$this->request['ano'] = (date('Y') + 1);
    	}
    	$this->set('ano', $this->request['ano']);
    	
    	$CentrosDeLucroController = $this->uses('CentrosDeLucro');
    	$centrosDeLucro1 = Cupcake::$models['CentrosDeLucroModel']->keyUp($CentrosDeLucroController->getCentrosDeLucro(), 'cod_centro_de_lucro');
    	foreach ($centrosDeLucro1 as $k => $v) {
    		if (in_array ( $k, [
    				90000,
    				130000,
                    // 140000,
                    150000,
                    160000,
    				170000,
    				890000,
    				900000,
    				910000,
    				990000
    		] )) {
    			unset($centrosDeLucro1[$k]);
    		}
    	}
    	ksort($centrosDeLucro1);
    	$this->set('centrosDeLucro1', $centrosDeLucro1);

        $centrosDeLucro2 = Cupcake::$models['CentrosDeLucroModel']->keyUp($CentrosDeLucroController->getCentrosDeLucro(), 'cod_centro_de_lucro');
        foreach ($centrosDeLucro2 as $k => $v) {
            if (in_array ( $k, [
                    90000,
                    130000,
                    // 140000,
                    150000,
                    160000,
                    170000,
                    890000,
                    900000,
                    910000,
                    990000
            ] )) {
                unset($centrosDeLucro2[$k]);
            }
        }
        ksort($centrosDeLucro2);
        $this->set('centrosDeLucro2', $centrosDeLucro2);

        $centrosDeLucro3 = Cupcake::$models['CentrosDeLucroModel']->keyUp($CentrosDeLucroController->getCentrosDeLucro(), 'cod_centro_de_lucro');
        foreach ($centrosDeLucro3 as $k => $v) {
            if (in_array ( $k, [
                    10000,
                    30000,
                    50000,
                    80000,
                    90000,
                    100000,
                    110000,
                    120000,
                    // 140000,
                    160000,
                    130000,
                    // 140000,
                    150000,
                    160000,
                    170000,
                    190000,
                    890000,
                    900000,
                    910000,
                    990000
            ] )) {
                unset($centrosDeLucro3[$k]);
            }
        }
        ksort($centrosDeLucro3);
        $this->set('centrosDeLucro3', $centrosDeLucro3);

        $centrosDeLucro4 = $centrosDeLucro1;
        $this->set('centrosDeLucro4', $centrosDeLucro4);
    	
    	$cotasAnita = $this->getCotasDoAno($this->request['ano'], 1);
    	$cotasMesAnita = [];
    	$totalCotasAnita = [];
    	foreach ($cotasAnita->result as $cota) {
    		$cotasMesAnita[$cota['mes']][$cota['centro_de_lucro']] = $cota['valor'];
    		@$totalCotasAnita[$cota['mes']] += $cota['valor'];
    	}
    	$this->set('totalCotasAnita', $totalCotasAnita);
    	$this->set('cotasMesAnita', $cotasMesAnita);
    	
        $cotasStiloA = $this->getCotasDoAno($this->request['ano'], 2);
        $cotasMesStiloA = [];
        $totalCotasStiloA = [];
        foreach ($cotasStiloA->result as $cota) {
            $cotasMesStiloA[$cota['mes']][$cota['centro_de_lucro']] = $cota['valor'];
            @$totalCotasStiloA[$cota['mes']] += $cota['valor'];
        }
        $this->set('totalCotasStiloA', $totalCotasStiloA);
        $this->set('cotasMesStiloA', $cotasMesStiloA);

        $cotasSchuts = $this->getCotasDoAno($this->request['ano'], 7);
        $cotasMesSchuts = [];
        $totalCotasSchuts = [];
        foreach ($cotasSchuts->result as $cota) {
            $cotasMesSchuts[$cota['mes']][$cota['centro_de_lucro']] = $cota['valor'];
            @$totalCotasSchuts[$cota['mes']] += $cota['valor'];
        }
        $this->set('totalCotasSchuts', $totalCotasSchuts);
        $this->set('cotasMesSchuts', $cotasMesSchuts);

        $cotasCD = $this->getCotasDoAno($this->request['ano'], 4);
        $cotasMesCD = [];
        $totalCotasCD = [];
        foreach ($cotasCD->result as $cota) {
            $cotasMesCD[$cota['mes']][$cota['centro_de_lucro']] = $cota['valor'];
            @$totalCotasCD[$cota['mes']] += $cota['valor'];
        }
        $this->set('totalCotasCD', $totalCotasCD);
        $this->set('cotasMesCD', $cotasMesCD);

    	return $this->render('compras.editarCotas');
    }
    
    public function salvarCotas() {
    	$sql = "DELETE FROM compra_cota WHERE ano = '{$_POST['ano']}' AND grupo = '{$_POST['grupo']}'";
   		$datas = DB::delete($sql);
    	foreach ($_POST['cotas'] as $mes => $CLs) {
    		foreach ($CLs as $cl => $valor) {
    			$sql = "INSERT INTO compra_cota VALUES (null, '{$cl}', '{$mes}', '{$_POST['ano']}', '{$valor}', '{$_POST['grupo']}')";
   				$datas = DB::insert($sql);
    		}
    	}
    	return '0;Cotas de compra atualizadas com sucesso.';
    }
}
