<?php
ini_set('display_errors', true);

include('config.php');
$con = new PDO("mysql:host=" . $dbHost . ";port=" . $dbPort . ";dbname=" . $dbDatabase, $dbUser, $dbPasswd, []);

// $sql = "SELECT SUM(cupom_compra + cupom_patrocinado) AS cupons
// 					FROM vendas_promo_natal_2019 
// 				 WHERE cpf = '{$_POST['cpf']}'";
$sql = "SELECT cupom FROM vendas_cupons_natal_2019 where cpf = '{$_POST['cpf']}'";
$stmt = $con->prepare($sql);
$stmt->execute();

$resultSet = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($resultSet) > 0) {
	$cupons = [];
	foreach ($resultSet as $set) {
	 	$cupons[] = $set['cupom'];
	}
	echo implode(",", $cupons);
} else {
	echo "0";
}