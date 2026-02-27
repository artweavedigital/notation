<?php
	$cfg = $output['config']['cfg'] ?? [];
	$criteria = $output['config']['criteria'] ?? [];
	function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }

	// Préparer 8 lignes de critères
	$rows = [];
	foreach ($criteria as $id => $c) {
		$rows[] = [
			'id' => (string)$id,
			'label' => (string)($c['label'] ?? $id),
			'enabled' => !empty($c['enabled']),
			'weight' => isset($c['weight']) ? (float)$c['weight'] : 1.0
		];
	}
	for ($i = count($rows); $i < 8; $i++) {
		$rows[] = ['id' => '', 'label' => '', 'enabled' => false, 'weight' => 1.0];
	}
?>

<div class="ratingAdminBox">
	<h2 class="ratingAdminTitle">Configuration du module</h2>

	<?php echo template::formOpen('option'); ?>
		<div class="block">
			<?php echo template::text('title', [
				'label' => 'Titre du bloc',
				'value' => $cfg['title'] ?? 'Avis',
				'placeholder' => 'Avis'
			]); ?>
		</div>

		<div class="block">
			<?php echo template::number('minVotes', [
				'label' => 'Nombre minimum d’avis pour afficher la note',
				'value' => (int)($cfg['minVotes'] ?? 3),
				'min' => 1
			]); ?>
		</div>

		<div class="block">
			<?php echo template::number('maxComments', [
				'label' => 'Nombre max de commentaires affichés',
				'value' => (int)($cfg['maxComments'] ?? 5),
				'min' => 0
			]); ?>
		</div>

		<div class="block">
			<?php echo template::text('threshold', [
				'label' => 'Seuil d’alerte (sur 5)',
				'value' => str_replace('.', ',', (string)($cfg['threshold'] ?? 3.0)),
				'placeholder' => '3,0'
			]); ?>
		</div>

		<div class="block">
			<?php echo template::checkbox('moderation', true, 'Modération (validation avant publication)', [
				'checked' => !empty($cfg['moderation'])
			]); ?>
			<?php echo template::checkbox('captcha', true, 'Activer le captcha (anti‑spam)', [
				'checked' => !empty($cfg['captcha'])
			]); ?>
			<?php echo template::checkbox('showComments', true, 'Afficher les commentaires', [
				'checked' => !empty($cfg['showComments'])
			]); ?>
			<?php echo template::checkbox('allowComment', true, 'Autoriser les commentaires', [
				'checked' => !empty($cfg['allowComment'])
			]); ?>
			<?php echo template::checkbox('requireComment', true, 'Commentaire obligatoire', [
				'checked' => !empty($cfg['requireComment'])
			]); ?>
			<?php echo template::checkbox('requireName', true, 'Pseudo obligatoire', [
				'checked' => !empty($cfg['requireName'])
			]); ?>
			<?php echo template::checkbox('notifyBelowThreshold', true, 'Alerter si la moyenne passe sous le seuil', [
				'checked' => !empty($cfg['notifyBelowThreshold'])
			]); ?>
		</div>

		<h3 style="margin:18px 0 10px">Critères (max 8)</h3>
		<table class="ratingTable">
			<thead>
				<tr>
					<th style="width:160px">ID</th>
					<th>Libellé</th>
					<th style="width:110px">Poids</th>
					<th style="width:110px">Actif</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($rows as $i => $r):
					$n = $i + 1;
				?>
					<tr>
						<td><?php echo template::text('critId_' . $n, ['value' => $r['id'], 'placeholder' => 'ex. ease']); ?></td>
						<td><?php echo template::text('critLabel_' . $n, ['value' => $r['label'], 'placeholder' => 'Libellé']); ?></td>
						<td><?php echo template::text('critWeight_' . $n, ['value' => str_replace('.', ',', (string)$r['weight']), 'placeholder' => '1']); ?></td>
						<td><?php echo template::checkbox('critEnabled_' . $n, true, '', ['checked' => !empty($r['enabled'])]); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<div style="margin-top:14px">
			<?php echo template::submit('submit', [
				'value' => 'Enregistrer',
				'class' => 'buttonGreen'
			]); ?>
		</div>
	<?php echo template::formClose(); ?>
</div>
