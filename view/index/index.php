<?php
	$cfg      = $output['config']['cfg'] ?? [];
	$criteria = $output['config']['criteria'] ?? [];
	$stats    = $output['config']['stats'] ?? [];

	$title    = (string)($cfg['title'] ?? 'Avis');
	$count    = (int)($stats['count'] ?? 0);
	$avg      = (float)($stats['avg'] ?? 0);
	$dist     = (array)($stats['dist'] ?? []);
	$critAvg  = (array)($stats['criteriaAvg'] ?? []);
	$comments = (array)($stats['comments'] ?? []);
	$showScore= !empty($stats['showScore']);

	function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
	function fmt($n){ return number_format((float)$n, 2, ',', ''); }

	// Critères actifs
	$enabledCriteria = [];
	foreach ($criteria as $cid => $c) {
		if (!empty($c['enabled'])) {
			$enabledCriteria[$cid] = $c;
		}
	}
?>

<div id="rating" class="ratingWrap">
	<div class="ratingCard">
		<div class="ratingHead">
			<div>
				<div class="ratingTitle"><?php echo h($title); ?> <span class="ratingTitleStar">★</span></div>
				<div class="ratingStars" style="--rating: <?php echo $showScore ? number_format($avg, 2, '.', '') : '0'; ?>"></div>
			</div>
			<div class="ratingScore">
				<span class="ratingScoreValue"><?php echo $showScore ? fmt($avg) : '—'; ?></span>
				<span class="ratingScoreMax">/5</span>
				<a class="ratingCount" href="#ratingComments"><?php echo $count; ?> avis</a>
			</div>
		</div>

		<div class="ratingGrid">
			<div>
				<div class="ratingDist">
					<?php for ($s = 5; $s >= 1; $s--):
						$c = (int)($dist[$s] ?? 0);
						$pc = ($count > 0) ? round(($c / $count) * 100, 1) : 0;
					?>
						<div class="ratingDistRow">
							<div class="ratingDistLabel"><?php echo $s; ?></div>
							<div class="ratingDistBar"><span style="width: <?php echo $pc; ?>%"></span></div>
							<div class="ratingDistCount"><?php echo $c; ?></div>
						</div>
					<?php endfor; ?>
				</div>
			</div>

			<div class="ratingRight">
				<?php if (empty($critAvg)): ?>
					<div style="opacity:.75">Aucun critère actif.</div>
				<?php else: ?>
					<?php foreach ($critAvg as $cid => $c):
						$lab = (string)($c['label'] ?? $cid);
						$val = (float)($c['avg'] ?? 0);
					?>
						<div class="ratingCritRow">
							<div class="ratingCritLabel"><?php echo h($lab); ?></div>
							<div class="ratingStarsSmall" style="--rating: <?php echo $showScore ? number_format($val, 2, '.', '') : '0'; ?>"></div>
						</div>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</div>

		<div class="ratingFormBlock" id="ratingFormBlock">
			<h3 class="ratingFormTitle">Donnez votre avis</h3>
			<p class="ratingFormHint">
				<?php if (!empty($cfg['moderation'])): ?>
					Votre avis sera publié après validation.
				<?php else: ?>
					Votre avis est publié immédiatement.
				<?php endif; ?>
			</p>

			<?php echo template::formOpen('index'); ?>
				<?php if (!empty($cfg['allowName'])): ?>
					<div class="ratingName">
						<?php echo template::text('u_name', [
							'label' => 'Pseudo',
							'required' => !empty($cfg['requireName']),
							'placeholder' => 'Votre pseudo'
						]); ?>
					</div>
				<?php endif; ?>

				<?php foreach ($enabledCriteria as $cid => $c):
					$lab = (string)($c['label'] ?? $cid);
					$w = isset($c['weight']) ? (float)$c['weight'] : 1.0;
					if ($w <= 0) { $w = 1.0; }
				?>
					<div class="ratingField" data-rating-group data-weight="<?php echo number_format($w, 4, '.', ''); ?>">
						<div class="ratingFieldLabel"><?php echo h($lab); ?></div>
						<div class="starInput">
							<?php for ($i = 5; $i >= 1; $i--):
								$id = 'score_' . $cid . '_' . $i;
							?>
								<input type="radio" id="<?php echo h($id); ?>" name="<?php echo h('score_' . $cid); ?>" value="<?php echo $i; ?>" required>
								<label for="<?php echo h($id); ?>">★</label>
							<?php endfor; ?>
						</div>
					</div>
				<?php endforeach; ?>

				<div class="ratingLive">
					<div class="ratingLiveLabel">Votre note globale</div>
					<div style="display:flex;align-items:center;gap:10px">
						<div id="ratingLiveStars" class="ratingStarsSmall" style="--rating:0"></div>
						<strong id="ratingLiveScore">—</strong>
					</div>
				</div>

				<?php if (!empty($cfg['allowComment'])): ?>
					<div class="ratingComment">
						<?php echo template::textarea('u_msg', [
							'label' => 'Commentaire',
							'required' => !empty($cfg['requireComment']),
							'placeholder' => 'Votre message',
							'height' => '120px'
						]); ?>
					</div>
				<?php endif; ?>

				<?php if (!empty($cfg['captcha'])): ?>
					<div class="ratingCaptcha">
						<?php echo template::captcha('captcha', ['type' => 'num', 'limit' => true]); ?>
					</div>
				<?php endif; ?>

				<div class="ratingSubmit">
					<?php echo template::submit('ratingSubmit', [
						'value' => 'Envoyer mon avis',
						'class' => 'buttonGreen'
					]); ?>
				</div>
			<?php echo template::formClose(); ?>
		</div>

		<div class="ratingComments" id="ratingComments">
			<h3 class="ratingFormTitle">Commentaires</h3>
			<?php if (empty($cfg['showComments'])): ?>
				<div style="opacity:.75">Les commentaires sont masqués.</div>
			<?php elseif (empty($comments)): ?>
				<div style="opacity:.75">Aucun commentaire pour l’instant.</div>
			<?php else: ?>
				<?php foreach ($comments as $v):
					$name = trim((string)($v['name'] ?? ''));
					$comment = trim((string)($v['comment'] ?? ''));
					$ts = (int)($v['createdAtTs'] ?? 0);
					$dt = $ts ? date('d/m/Y', $ts) : '';
					$ov = (float)($v['overall'] ?? 0);
				?>
					<div class="ratingCommentItem">
						<div class="ratingCommentMeta">
							<div>
								<strong><?php echo $name !== '' ? h($name) : 'Anonyme'; ?></strong>
								<div class="ratingCommentDate"><?php echo h($dt); ?></div>
							</div>
							<div class="ratingStarsSmall" style="--rating: <?php echo number_format($ov, 2, '.', ''); ?>"></div>
						</div>
						<div class="ratingCommentText"><?php echo nl2br(h($comment)); ?></div>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>

	</div>
</div>
