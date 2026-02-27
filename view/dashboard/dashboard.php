<?php
	$rows = $output['config']['rows'] ?? [];
	function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
	function fmt($n){ return number_format((float)$n, 2, ',', ''); }
?>

<div class="ratingAdminBox">
	<h2 class="ratingAdminTitle">Dashboard — Avis</h2>
	<p style="margin:0 0 12px;opacity:.8">Synthèse des pages utilisant le module.</p>

	<table class="ratingTable">
		<thead>
			<tr>
				<th>Page</th>
				<th>Moyenne</th>
				<th>Avis</th>
				<th>Seuil</th>
				<th>État</th>
				<th>Accès</th>
			</tr>
		</thead>
		<tbody>
			<?php if (empty($rows)): ?>
				<tr><td colspan="6" style="opacity:.75">Aucune page « rating » trouvée.</td></tr>
			<?php else: ?>
				<?php foreach ($rows as $r):
					$slug = (string)($r['slug'] ?? '');
					$title = (string)($r['title'] ?? $slug);
					$avg = (float)($r['avg'] ?? 0);
					$cnt = (int)($r['count'] ?? 0);
					$show = !empty($r['show']);
					$thr = (float)($r['thresh'] ?? 3.0);
					$flag = !empty($r['flag']);
				?>
					<tr>
						<td>
							<strong><?php echo h($title); ?></strong>
							<div style="font-size:12px;opacity:.75">/<?php echo h($slug); ?></div>
						</td>
						<td>
							<?php echo $show ? fmt($avg) : '<span style="opacity:.7">—</span>'; ?>
						</td>
						<td><?php echo $cnt; ?></td>
						<td><?php echo fmt($thr); ?></td>
						<td>
							<?php if ($flag): ?>
								<span class="ratingBadge ratingBadge--rejected">Sous le seuil</span>
							<?php elseif ($show): ?>
								<span class="ratingBadge ratingBadge--approved">OK</span>
							<?php else: ?>
								<span class="ratingBadge ratingBadge--pending">Pas assez d’avis</span>
							<?php endif; ?>
						</td>
						<td>
							<a class="button" href="<?php echo helper::baseUrl() . h($slug); ?>">Voir</a>
							<a class="button" href="<?php echo helper::baseUrl() . h($slug) . '/config'; ?>">Config</a>
							<a class="button" href="<?php echo helper::baseUrl() . h($slug) . '/moderation'; ?>">Modération</a>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>
</div>
