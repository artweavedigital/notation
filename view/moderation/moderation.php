<?php
	$cfg      = $output['config']['cfg'] ?? [];
	$criteria = $output['config']['criteria'] ?? [];
	$votes    = $output['config']['votes'] ?? [];
	$csrf     = htmlspecialchars((string)($_SESSION['csrf'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
	function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
	function badge($status){
		$status = (string)$status;
		if ($status === 'pending') return '<span class="ratingBadge ratingBadge--pending">En attente</span>';
		if ($status === 'rejected') return '<span class="ratingBadge ratingBadge--rejected">Rejeté</span>';
		return '<span class="ratingBadge ratingBadge--approved">Publié</span>';
	}
?>

<div class="ratingAdminBox">
	<h2 class="ratingAdminTitle">Modération</h2>
	<p style="margin:0 0 12px;opacity:.8">
		<?php echo !empty($cfg['moderation']) ? 'La modération est activée.' : 'La modération est désactivée.'; ?>
	</p>

	<table class="ratingTable">
		<thead>
			<tr>
				<th>Date</th>
				<th>Statut</th>
				<th>Note</th>
				<th>Pseudo</th>
				<th>Commentaire</th>
				<th>Actions</th>
			</tr>
		</thead>
		<tbody>
			<?php if (empty($votes)): ?>
				<tr><td colspan="6" style="opacity:.75">Aucun avis.</td></tr>
			<?php else: ?>
				<?php foreach ($votes as $id => $v):
					$status = (string)($v['status'] ?? 'approved');
					$ts = (int)($v['createdAtTs'] ?? 0);
					$dt = $ts ? date('d/m/Y H:i', $ts) : '';
					$name = trim((string)($v['name'] ?? ''));
					$comment = trim((string)($v['comment'] ?? ''));
					$ov = (float)($v['overall'] ?? 0);
				?>
					<tr>
						<td><?php echo h($dt); ?></td>
						<td><?php echo badge($status); ?></td>
						<td>
							<div class="ratingStarsSmall" style="--rating: <?php echo number_format($ov, 2, '.', ''); ?>"></div>
						</td>
						<td><?php echo $name !== '' ? h($name) : '<span style="opacity:.7">Anonyme</span>'; ?></td>
						<td><?php echo $comment !== '' ? nl2br(h($comment)) : '<span style="opacity:.7">—</span>'; ?></td>
						<td>
							<div class="ratingActions">
								<?php if ($status !== 'approved'): ?>
									<form method="post">
										<input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
										<input type="hidden" name="voteId" value="<?php echo h($id); ?>">
										<input type="hidden" name="modAction" value="approve">
										<button type="submit" class="buttonGreen">Approuver</button>
									</form>
								<?php endif; ?>
								<?php if ($status === 'pending'): ?>
									<form method="post">
										<input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
										<input type="hidden" name="voteId" value="<?php echo h($id); ?>">
										<input type="hidden" name="modAction" value="reject">
										<button type="submit" class="buttonRed">Rejeter</button>
									</form>
								<?php endif; ?>
								<form method="post" onsubmit="return confirm('Supprimer cet avis ?');">
									<input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
									<input type="hidden" name="voteId" value="<?php echo h($id); ?>">
									<input type="hidden" name="modAction" value="delete">
									<button type="submit" class="buttonRed">Supprimer</button>
								</form>
							</div>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>
</div>
