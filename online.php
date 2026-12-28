<!DOCTYPE html>
<html lang="pt-BR">
<head>
	<meta http-equiv="Content-Type" content="text/html;charset=UTF-8">
	<title>Jogadores Online - MU Dravaryn</title>
	<link rel="stylesheet" href="css/paginas.css" type="text/css" media="screen" />
	<script type="text/javascript" src="js/jquery-1.3.2.min.js"></script>
	<script type="text/javascript">
		function tamanho(){
			if (window.parent && window.parent !== window) {
				$("#main2", window.parent.document).height($("#tamanho").height() + 40);
			}
		}
	</script>
</head>
<body leftmargin="0" topmargin="0" onload="tamanho()">
<div id="tamanho">
<center>
<?php
include("inclu/config_simples.php");
require_once("inclu/openmu_status.php");

if (!function_exists('online_class_name')) {
	function online_class_name($class_id) {
		switch ((int)$class_id) {
			case 0: return 'Dark Wizard';
			case 1: case 2: return 'Soul Master';
			case 3: return 'Grand Master';
			case 4: case 16: return 'Dark Knight';
			case 6: case 17: return 'Blade Knight';
			case 7: case 18: return 'Blade Master';
			case 8: case 32: return 'Fairy Elf';
			case 10: case 33: return 'Muse Elf';
			case 11: case 34: return 'High Elf';
			case 12: case 48: return 'Magic Gladiator';
			case 13: case 50: return 'Duel Master';
			case 64: return 'Dark Lord';
			case 66: return 'Lord Emperor';
			case 20: case 80: return 'Summoner';
			case 22: case 81: return 'Bloody Summoner';
			case 23: case 82: return 'Dimension Master';
			case 24: case 96: return 'Rage Fighter';
			case 25: case 98: return 'Fist Master';
			default: return 'Guerreiro';
		}
	}
}

$status  = openmu_get_status();
$count   = isset($status['players']) ? (int)$status['players'] : 0;
$players = isset($status['players_list']) ? openmu_fetch_online_characters_details($status['players_list']) : [];

echo "<br><font size=4><b>ONLINE AGORA (" . $count . ")</b></font><br><br>";

echo "<table border=0 cellspacing=0 width=800>
<thead>
<tr>
<th>Personagem</th>
<th class='bgtr'>Classe</th>
<th class='bgtr'>Level</th>
<th class='bgtr'>Resets</th>
<th class='bgtr'>M.Resets</th>
<th>Status</th>
</tr></thead>";

if (empty($players)) {
	echo "<tr><td colspan='6' style='text-align:center;padding:15px;'>Nenhum jogador conectado no momento.</td></tr>";
} else {
	foreach ($players as $p) {
		$name = htmlspecialchars($p['Name'], ENT_QUOTES, 'UTF-8');
		$cls  = htmlspecialchars(online_class_name($p['Class']), ENT_QUOTES, 'UTF-8');
		echo "<tr>";
		echo "<td><b>{$name}</b></td>";
		echo "<td>{$cls}</td>";
		echo "<td>" . (int)$p['cLevel'] . "</td>";
		echo "<td>" . (int)$p['ResetCount'] . "</td>";
		echo "<td>" . (int)$p['mresets'] . "</td>";
		echo "<td><font color=green><b>ONLINE</b></font></td>";
		echo "</tr>";
	}
}
echo "</table>";
?>
</center>
</div>
</body>
</html>
