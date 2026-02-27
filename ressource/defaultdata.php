<?php
/**
 * Données par défaut (compatibilité installateur Zwii).
 * Le module utilise surtout /data/module via getData()/setData(),
 * mais ce fichier permet de fournir une base saine lors de l'installation.
 */

$defaultData = [
	'versionData' => '4.0.0',
	'rating' => [
		'config' => [
			'title' => 'Avis',
			'minVotes' => 3,
			'allowName' => true,
			'requireName' => false,
			'allowComment' => true,
			'requireComment' => false,
			'moderate' => true,
			'showComments' => true,
			'maxComments' => 5,
			'threshold' => 3,
			'notifyBelowThreshold' => true
		],
		'criteria' => [
			'ease' => ['label' => "Facilité d'utilisation", 'enabled' => true, 'weight' => 1],
			'look' => ['label' => 'Apparence', 'enabled' => true, 'weight' => 1],
			'value' => ['label' => 'Qualité/prix', 'enabled' => true, 'weight' => 1],
			'features' => ['label' => 'Fonctionnalité', 'enabled' => true, 'weight' => 1]
		],
		'votes' => []
	]
];
