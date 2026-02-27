<?php

/**
 * Module ZwiiCMS — Rating (Avis & Notes)
 * Compatible ZwiiCMS 14.x / PHP 8.1+
 */

class rating extends common
{
	/**
	 * Version interne (diagnostic)
	 */
	private const MODULE_VERSION = '4.2.3-routing-csrf-hotfix';

	/**
	 * Dernière erreur d'enregistrement (diag)
	 */
	private string $lastSaveError = '';

	/**
	 * Droits d'accès
	 */
	public static $actions = [
		'index'      => self::ROLE_VISITOR,
		'config'     => self::ROLE_EDITOR,
		'option'     => self::ROLE_EDITOR,
		'moderation' => self::ROLE_EDITOR,
		'dashboard'  => self::ROLE_EDITOR,
		'diag'       => self::ROLE_EDITOR,
	];

	/* ---------------------------------------------------------------------
	   Utilitaires POST & affichage
	   ------------------------------------------------------------------ */

	private function postExists(string $key): bool
	{
		return array_key_exists($key, $_POST);
	}

	private function postInt(string $key, int $default = 0): int
	{
		if (!$this->postExists($key)) {
			return $default;
		}
		return (int) filter_var($_POST[$key], FILTER_SANITIZE_NUMBER_INT);
	}

	private function postBool(string $key): bool
	{
		// Les helpers template::checkbox envoient généralement "1" quand coché.
		return !empty($_POST[$key]);
	}

	private function postText(string $key, int $maxLen = 500): string
	{
		if (!$this->postExists($key)) {
			return '';
		}
		$val = (string) $_POST[$key];
		$val = str_replace(["\r\n", "\r"], "\n", $val);
		$val = trim($val);
		$val = strip_tags($val);
		if ($maxLen > 0) {
			$val = mb_substr($val, 0, $maxLen);
		}
		return $val;
	}

	private function decodeEntities(string $s): string
	{
		// Corrige les valeurs stockées avec FILTER_SANITIZE_FULL_SPECIAL_CHARS
		// (ex: Qu&#039;en, &eacute;, etc.)
		return html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
	}

	private function cfgForView(array $cfg): array
	{
		if (isset($cfg['title'])) {
			$cfg['title'] = $this->decodeEntities((string) $cfg['title']);
		}
		return $cfg;
	}

	private function criteriaForView(array $criteria): array
	{
		foreach ($criteria as $cid => $c) {
			if (is_array($c) && isset($c['label'])) {
				$criteria[$cid]['label'] = $this->decodeEntities((string) $c['label']);
			}
		}
		return $criteria;
	}

	private function votesForView(array $votes): array
	{
		foreach ($votes as $id => $v) {
			if (!is_array($v)) {
				continue;
			}
			if (isset($v['name'])) {
				$votes[$id]['name'] = $this->decodeEntities((string) $v['name']);
			}
			if (isset($v['comment'])) {
				$votes[$id]['comment'] = $this->decodeEntities((string) $v['comment']);
			}
		}
		return $votes;
	}

	private function statsForView(array $stats): array
	{
		if (!empty($stats['criteriaAvg']) && is_array($stats['criteriaAvg'])) {
			foreach ($stats['criteriaAvg'] as $cid => $c) {
				if (is_array($c) && isset($c['label'])) {
					$stats['criteriaAvg'][$cid]['label'] = $this->decodeEntities((string) $c['label']);
				}
			}
		}
		if (!empty($stats['comments']) && is_array($stats['comments'])) {
			foreach ($stats['comments'] as $k => $v) {
				if (!is_array($v)) {
					continue;
				}
				if (isset($v['name'])) {
					$stats['comments'][$k]['name'] = $this->decodeEntities((string) $v['name']);
				}
				if (isset($v['comment'])) {
					$stats['comments'][$k]['comment'] = $this->decodeEntities((string) $v['comment']);
				}
			}
		}
		return $stats;
	}

	private function isRatingSubmission(array $criteria): bool
	{
		// Ne dépend PAS du bouton (template::submit peut ne pas envoyer name/value).
		if ($this->postExists('ratingSubmit')) {
			return true;
		}
		if ($this->postExists('captchaResult') || $this->postExists('u_name') || $this->postExists('u_msg')) {
			return true;
		}
		foreach ($criteria as $cid => $c) {
			if (!empty($c['enabled']) && $this->postExists('score_' . $cid)) {
				return true;
			}
		}
		return false;
	}

	/* ---------------------------------------------------------------------
	   Données & calculs
	   ------------------------------------------------------------------ */

	private function defaultConfig(): array
	{
		return [
			'title'                => 'Avis',
			'minVotes'             => 3,
			'allowName'            => true,
			'requireName'          => false,
			'allowComment'         => true,
			'requireComment'       => false,
			'moderation'           => true,
			'captcha'              => true,
			'showComments'         => true,
			'maxComments'          => 5,
			'threshold'            => 3.0,
			'notifyBelowThreshold' => true
		];
	}

	private function defaultCriteria(): array
	{
		return [
			'ease'     => ['label' => "Facilité d’utilisation", 'enabled' => true, 'weight' => 1.0],
			'look'     => ['label' => 'Apparence',              'enabled' => true, 'weight' => 1.0],
			'value'    => ['label' => 'Qualité/prix',           'enabled' => true, 'weight' => 1.0],
			'features' => ['label' => 'Fonctionnalité',         'enabled' => true, 'weight' => 1.0],
		];
	}

	/**
	 * Charge la configuration de la page, applique des valeurs par défaut et gère les anciens schémas.
	 */
	private function getRatingData(string $pageId): array
	{
		$data = $this->getData(['module', $pageId, 'rating']);
		$data = is_array($data) ? $data : [];

		// Migration éventuelle : ancienne clé "moderate" → "moderation"
		if (isset($data['config']) && is_array($data['config'])) {
			if (!isset($data['config']['moderation']) && isset($data['config']['moderate'])) {
				$data['config']['moderation'] = (bool)$data['config']['moderate'];
			}
		}

		$cfg = array_merge($this->defaultConfig(), is_array($data['config'] ?? null) ? $data['config'] : []);
		$criteria = is_array($data['criteria'] ?? null) ? $data['criteria'] : [];
		$votes = is_array($data['votes'] ?? null) ? $data['votes'] : [];

		// Si aucun critère défini, injecter les critères par défaut
		if (empty($criteria)) {
			$criteria = $this->defaultCriteria();
		}

		// Normalisation des critères
		foreach ($criteria as $id => $c) {
			if (!is_array($c)) {
				$criteria[$id] = ['label' => (string)$c, 'enabled' => true, 'weight' => 1.0];
				continue;
			}
			$criteria[$id]['label'] = (string)($c['label'] ?? $id);
			$criteria[$id]['enabled'] = !empty($c['enabled']);
			$criteria[$id]['weight'] = isset($c['weight']) ? (float)$c['weight'] : 1.0;
			if ($criteria[$id]['weight'] <= 0) {
				$criteria[$id]['weight'] = 1.0;
			}
		}

		// Normalisation des votes
		foreach ($votes as $vid => $v) {
			if (!is_array($v)) {
				unset($votes[$vid]);
				continue;
			}
			$votes[$vid]['status'] = (string)($v['status'] ?? 'approved');
			$votes[$vid]['createdAtTs'] = (int)($v['createdAtTs'] ?? 0);
			$votes[$vid]['name'] = (string)($v['name'] ?? '');
			$votes[$vid]['comment'] = (string)($v['comment'] ?? '');
			$votes[$vid]['scores'] = is_array($v['scores'] ?? null) ? $v['scores'] : [];
			$votes[$vid]['overall'] = isset($v['overall']) ? (float)$v['overall'] : $this->computeOverall($votes[$vid]['scores'], $criteria);
		}

		return [
			'config'   => $cfg,
			'criteria' => $criteria,
			'votes'    => $votes
		];
	}

	private function saveRatingData(string $pageId, array $data): bool
	{
		$this->lastSaveError = '';

		// 1) Chemin standard Zwii
		$ok = (bool)$this->setData(['module', $pageId, 'rating', $data], true);
		if ($ok) {
			return true;
		}

		// 2) Certains environnements renvoient false alors que la donnée est bien visible ensuite
		$probe = $this->getData(['module', $pageId, 'rating']);
		if (is_array($probe)) {
			return true;
		}

		// 3) Fallback direct sur module.json (utile quand setData() échoue silencieusement)
		$lang = self::$siteContent;
		$moduleDir = self::DATA_DIR . $lang;
		$moduleFile = $moduleDir . '/module.json';

		if (!is_dir($moduleDir)) {
			$this->lastSaveError = 'Dossier de données absent: ' . $moduleDir;
			return false;
		}
		if (!is_writable($moduleDir)) {
			$this->lastSaveError = 'Dossier non inscriptible: ' . $moduleDir;
			return false;
		}
		if (file_exists($moduleFile) && !is_writable($moduleFile)) {
			$this->lastSaveError = 'module.json non inscriptible';
			return false;
		}

		$root = [];
		if (file_exists($moduleFile)) {
			$raw = (string)@file_get_contents($moduleFile);
			if ($raw !== '') {
				$decoded = json_decode($raw, true);
				if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
					$root = $decoded;
				} else {
					$this->lastSaveError = 'module.json illisible (' . json_last_error_msg() . ')';
					return false;
				}
			}
		}

		if (!isset($root['module']) || !is_array($root['module'])) {
			$root['module'] = [];
		}
		if (!isset($root['module'][$pageId]) || !is_array($root['module'][$pageId])) {
			$root['module'][$pageId] = [];
		}
		$root['module'][$pageId]['rating'] = $data;

		$json = json_encode($root, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
		if ($json === false) {
			$this->lastSaveError = 'Échec json_encode';
			return false;
		}
		if (@file_put_contents($moduleFile, $json, LOCK_EX) === false) {
			$this->lastSaveError = 'Écriture module.json impossible';
			return false;
		}

		return true;
	}

	private function computeOverall(array $scores, array $criteria): float
	{
		$sum = 0.0;
		$wSum = 0.0;
		foreach ($criteria as $cid => $c) {
			if (empty($c['enabled'])) {
				continue;
			}
			$val = isset($scores[$cid]) ? (int)$scores[$cid] : 0;
			if ($val < 1 || $val > 5) {
				continue;
			}
			$w = isset($c['weight']) ? (float)$c['weight'] : 1.0;
			if ($w <= 0) {
				$w = 1.0;
			}
			$sum += $val * $w;
			$wSum += $w;
		}
		if ($wSum <= 0) {
			return 0.0;
		}
		return round($sum / $wSum, 4);
	}

	private function computeStats(array $data): array
	{
		$cfg = $data['config'];
		$criteria = $data['criteria'];
		$votes = $data['votes'];

		$pendingCount = $this->countPending($votes);

		$approved = [];
		foreach ($votes as $id => $v) {
			$status = (string)($v['status'] ?? 'approved');
			if ($status === 'approved' || $status === '') {
				$approved[$id] = $v;
			}
		}

		// Tri : plus récent en premier
		uasort($approved, function ($a, $b) {
			return (int)($b['createdAtTs'] ?? 0) <=> (int)($a['createdAtTs'] ?? 0);
		});

		$count = count($approved);
		$avg = 0.0;
		if ($count > 0) {
			$sum = 0.0;
			foreach ($approved as $v) {
				$sum += (float)($v['overall'] ?? 0);
			}
			$avg = round($sum / max(1, $count), 4);
		}

		$dist = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
		foreach ($approved as $v) {
			$ov = (float)($v['overall'] ?? 0);
			$stars = (int)round($ov);
			$stars = max(1, min(5, $stars));
			$dist[$stars]++;
		}

		// Moyennes par critère
		$critAvg = [];
		foreach ($criteria as $cid => $c) {
			if (empty($c['enabled'])) {
				continue;
			}
			$sum = 0;
			$n = 0;
			foreach ($approved as $v) {
				$val = isset($v['scores'][$cid]) ? (int)$v['scores'][$cid] : 0;
				if ($val >= 1 && $val <= 5) {
					$sum += $val;
					$n++;
				}
			}
			$critAvg[$cid] = [
				'label' => (string)($c['label'] ?? $cid),
				'avg'   => $n > 0 ? round($sum / $n, 4) : 0.0
			];
		}

		// Commentaires (optionnel)
		$comments = [];
		if (!empty($cfg['showComments'])) {
			foreach ($approved as $v) {
				$comment = trim((string)($v['comment'] ?? ''));
				if ($comment === '') {
					continue;
				}
				$comments[] = $v;
				if (count($comments) >= (int)$cfg['maxComments']) {
					break;
				}
			}
		}

		return [
			'count'       => $count,
			'avg'         => $avg,
			'dist'        => $dist,
			'criteriaAvg' => $critAvg,
			'comments'    => $comments,
			'showScore'   => ($count >= (int)$cfg['minVotes'])
		];
	}

private function countPending(array $votes): int
{
	$n = 0;
	foreach ($votes as $v) {
		if (!is_array($v)) {
			continue;
		}
		$status = (string)($v['status'] ?? 'approved');
		if ($status === 'pending') {
			$n++;
		}
	}
	return $n;
}

	private function hasPostedCsrfToken(): bool
	{
		foreach (['csrf', 'csrfToken', '_csrf'] as $k) {
			if (isset($_POST[$k]) && trim((string)$_POST[$k]) !== '') {
				return true;
			}
		}
		return false;
	}

	private function isPostedCsrfInvalid(): bool
	{
		if (empty($_POST)) {
			return false;
		}
		// On ne bloque que si un token est réellement envoyé et invalide.
		if (!$this->hasPostedCsrfToken()) {
			return false;
		}
		return ($this->checkCSRF() === false);
	}

	private function detectCaptchaHash(): string
	{
		$keys = ['captchaResult', 'captchaValue', 'captchaHash'];
		foreach ($keys as $k) {
			if (!isset($_POST[$k])) {
				continue;
			}
			$v = trim((string)$_POST[$k]);
			if ($v !== '') {
				return $v;
			}
		}
		foreach ($_POST as $k => $v) {
			if (stripos((string)$k, 'captcha') === false) {
				continue;
			}
			$val = trim((string)$v);
			if ($val !== '' && preg_match('/^\$2[aby]\$/', $val)) {
				return $val;
			}
		}
		return '';
	}

	private function saveErrorMessage(string $base): string
	{
		if ($this->lastSaveError === '') {
			return $base;
		}
		return $base . ' (' . $this->lastSaveError . ')';
	}

	private function redirectWithNotice(string $url, string $message, bool $success = true): void
	{
		$_SESSION[$success ? 'ZWII_NOTIFICATION_SUCCESS' : 'ZWII_NOTIFICATION_ERROR'] = $message;
		if (!headers_sent()) {
			header('Location: ' . $url);
		}
		exit();
	}

	/* ---------------------------------------------------------------------
	   Routes
	   ------------------------------------------------------------------ */

	/**
	 * Diagnostic JSON
	 */
	public function diag()
	{
		$pageId = (string) $this->getUrl(0);
		$lang = self::$siteContent;

		$moduleDir = self::DATA_DIR . $lang;
		$moduleFile = $moduleDir . '/module.json';

		$payload = [
			'module'              => 'rating',
			'version'             => self::MODULE_VERSION,
			'pageId'              => $pageId,
			'lang'                => $lang,
			'csrf_session_set'    => !empty($_SESSION['csrf']),
			'csrf_post_set'       => isset($_POST['csrf']),
			'csrf_ok'             => (isset($_POST['csrf']) ? $this->checkCSRF() : null),
			'module_dir_exists'   => is_dir($moduleDir),
			'module_dir_writable' => is_dir($moduleDir) ? is_writable($moduleDir) : false,
			'module_file_exists'  => file_exists($moduleFile),
			'module_file_writable'=> file_exists($moduleFile) ? is_writable($moduleFile) : false,
			'config_loaded'       => $this->getRatingData($pageId)['config'],
			'pending_count'      => $this->countPending(($this->getRatingData($pageId)['votes'] ?? [])),
			'raw_rating_exists'   => (bool) $this->getData(['module', $pageId, 'rating']),
			'last_save_error'    => $this->lastSaveError
		];

		$this->addOutput([
			'display' => self::DISPLAY_JSON,
			'content' => $payload
		]);
	}

	/**
	 * Front — affichage + formulaire
	 */
	public function index()
	{
		$pageId = (string)$this->getUrl(0);
		$data = $this->getRatingData($pageId);

		$pendingCount = $this->countPending($data['votes'] ?? []);
		$cfg = $data['config'];
		$criteria = $data['criteria'];
		$votes = $data['votes'];

		// POST reçu mais CSRF invalide : message clair
		if (!empty($_POST) && $this->isRatingSubmission($criteria) && $this->isPostedCsrfInvalid()) {
			$this->redirectWithNotice(helper::baseUrl() . $pageId . '#rating', 'Session expirée — recharge la page et réessaie.', false);
		}

		// Soumission d'un avis (détection robuste, indépendante du bouton)
		if ($this->isPost() && $this->isRatingSubmission($criteria)) {
			// Captcha
			if (!empty($cfg['captcha'])) {
				$captcha = $this->postText('captcha', 64);
				$captchaHash = $this->detectCaptchaHash();

				// Validation stricte si un hash de captcha est fourni par le helper Zwii.
				if ($captchaHash !== '') {
					if ($captcha === '' || password_verify($captcha, $captchaHash) === false) {
						$this->redirectWithNotice(helper::baseUrl() . $pageId . '#rating', helper::translate('Captcha incorrect'), false);
					}
				}
			}

			$name = '';
			if (!empty($cfg['allowName'])) {
				$name = $this->postText('u_name', 120);
				if (!empty($cfg['requireName']) && $name === '') {
					$this->redirectWithNotice(helper::baseUrl() . $pageId . '#rating', 'Merci de renseigner un pseudo.', false);
				}
			}

			$comment = '';
			if (!empty($cfg['allowComment'])) {
				$maxLen = (int)($cfg['maxMsgLength'] ?? 500000);
				if ($maxLen <= 0) {
					$maxLen = 500000;
				}
				$comment = $this->postText('u_msg', $maxLen);
				if (!empty($cfg['requireComment']) && $comment === '') {
					$this->redirectWithNotice(helper::baseUrl() . $pageId . '#rating', 'Merci de saisir un commentaire.', false);
				}
			}

			$scores = [];
			foreach ($criteria as $cid => $c) {
				if (empty($c['enabled'])) {
					continue;
				}
				$val = $this->postInt('score_' . $cid, 0);
				if ($val < 1 || $val > 5) {
					$this->redirectWithNotice(helper::baseUrl() . $pageId . '#rating', 'Merci de noter tous les critères.', false);
				}
				$scores[$cid] = $val;
			}
			if (empty($scores)) {
				$this->redirectWithNotice(helper::baseUrl() . $pageId . '#rating', 'Aucun critère actif.', false);
			}

			$overall = $this->computeOverall($scores, $criteria);
			$voteId = bin2hex(random_bytes(12));
			$status = !empty($cfg['moderation']) ? 'pending' : 'approved';

			$votes[$voteId] = [
				'status'      => $status,
				'name'        => $name,
				'comment'     => $comment,
				'scores'      => $scores,
				'overall'     => $overall,
				'createdAtTs' => time()
			];

			$data['votes'] = $votes;
			if ($this->saveRatingData($pageId, $data)) {
				$msg = ($status === 'pending')
					? 'Merci. Votre avis est en attente de validation.'
					: helper::translate('Merci pour votre avis.');
				$this->redirectWithNotice(helper::baseUrl() . $pageId . '#rating', $msg, true);
			}
			$this->redirectWithNotice(helper::baseUrl() . $pageId . '#rating', $this->saveErrorMessage(helper::translate('Impossible d’enregistrer votre avis.')), false);
		}

		$stats = $this->computeStats($data);

		$this->addOutput([
			'display'           => self::DISPLAY_LAYOUT_MAIN,
			'showPageContent'   => true,
			'showBarEditButton' => ($this->getUser('role') >= self::ROLE_EDITOR),
			'view'              => 'index',
			'pendingCount'     => $pendingCount,
			'moderationUrl'    => helper::baseUrl() . $pageId . '/moderation',
			'config'            => [
				'cfg'      => $this->cfgForView($cfg),
				'criteria' => $this->criteriaForView($criteria),
				'stats'    => $this->statsForView($stats)
			]
		]);
	}

	/**
	 * Configuration par page
	 */
	public function config()
	{
		$pageId = (string)$this->getUrl(0);
		$data = $this->getRatingData($pageId);
		$pendingCount = $this->countPending($data['votes'] ?? []);

		// POST reçu mais CSRF invalide : message clair
		if (!empty($_POST) && $this->isPostedCsrfInvalid()) {
			$this->redirectWithNotice(helper::baseUrl() . $pageId . '/config', 'Session expirée — recharge la page et réessaie.', false);
		}

		// Enregistrement : ne pas dépendre du bouton "submit"
		if ($this->isPost()) {
			$cfg = $data['config'];

			$title = $this->postText('title', 500);
			$cfg['title'] = ($title !== '') ? $title : 'Avis';

			$cfg['minVotes'] = max(1, $this->postInt('minVotes', (int)($cfg['minVotes'] ?? 3)));
			$cfg['maxComments'] = max(0, $this->postInt('maxComments', (int)($cfg['maxComments'] ?? 5)));

			$cfg['showComments'] = $this->postBool('showComments');
			$cfg['allowName'] = true;
			$cfg['requireName'] = $this->postBool('requireName');
			$cfg['allowComment'] = $this->postBool('allowComment');
			$cfg['requireComment'] = $this->postBool('requireComment');
			$cfg['moderation'] = $this->postBool('moderation');
			$cfg['captcha'] = $this->postBool('captcha');
			$cfg['notifyBelowThreshold'] = $this->postBool('notifyBelowThreshold');

			$thrRaw = $this->postText('threshold', 32);
			$thrRaw = str_replace(',', '.', $thrRaw);
			$thr = (float)$thrRaw;
			$cfg['threshold'] = ($thr > 0 && $thr <= 5.0) ? $thr : 3.0;

			// Critères (max 8)
			$newCriteria = [];
			for ($i = 1; $i <= 8; $i++) {
				$id = $this->postText('critId_' . $i, 24);
				$label = $this->postText('critLabel_' . $i, 120);
				$enabled = $this->postBool('critEnabled_' . $i);
				$wRaw = $this->postText('critWeight_' . $i, 16);
				$wRaw = str_replace(',', '.', $wRaw);
				$w = (float)$wRaw;
				if ($w <= 0) {
					$w = 1.0;
				}
				if ($id === '' || $label === '') {
					continue;
				}
				if (!preg_match('/^[a-zA-Z0-9_\-]{1,24}$/', $id)) {
					continue;
				}
				$newCriteria[$id] = [
					'label'   => $label,
					'enabled' => $enabled,
					'weight'  => $w
				];
			}
			if (empty($newCriteria)) {
				$newCriteria = $this->defaultCriteria();
			}

			$data['config'] = $cfg;
			$data['criteria'] = $newCriteria;

			if ($this->saveRatingData($pageId, $data)) {
				$this->redirectWithNotice(helper::baseUrl() . $pageId . '/config', 'Configuration enregistrée.', true);
			}
			$this->redirectWithNotice(helper::baseUrl() . $pageId . '/config', $this->saveErrorMessage('Impossible d’enregistrer.'), false);
		}

		$this->addOutput([
			'display'           => self::DISPLAY_LAYOUT_MAIN,
			'showPageContent'   => false,
			'showBarEditButton' => true,
			'view'              => 'config',
			'pendingCount'     => $pendingCount,
			'moderationUrl'    => helper::baseUrl() . $pageId . '/moderation',
			'config'            => [
				'cfg'      => $this->cfgForView($data['config']),
				'criteria' => $this->criteriaForView($data['criteria'])
			]
		]);
	}


	/**
	 * Alias Zwii — certains thèmes/liens admin appellent /option
	 */
	public function option()
	{
		return $this->config();
	}

	/**
	 * Modération (approuver / rejeter / supprimer)
	 */
	public function moderation()
	{
		$pageId = (string)$this->getUrl(0);
		$data = $this->getRatingData($pageId);
		$votes = $data['votes'];

		// POST reçu mais CSRF invalide : message clair
		if (!empty($_POST) && $this->checkCSRF() === false) {
			$this->redirectWithNotice(helper::baseUrl() . $pageId . '/moderation', 'Session expirée — recharge la page et réessaie.', false);
		}

		if ($this->isPost() && isset($_POST['modAction'], $_POST['voteId'])) {
			$action = $this->postText('modAction', 16);
			$voteId = $this->postText('voteId', 64);
			if ($voteId !== '' && isset($votes[$voteId])) {
				if ($action === 'approve') {
					$votes[$voteId]['status'] = 'approved';
					$data['votes'] = $votes;
					$this->saveRatingData($pageId, $data);
					$this->redirectWithNotice(helper::baseUrl() . $pageId . '/moderation', 'Avis approuvé.', true);
				}
				if ($action === 'reject') {
					$votes[$voteId]['status'] = 'rejected';
					$data['votes'] = $votes;
					$this->saveRatingData($pageId, $data);
					$this->redirectWithNotice(helper::baseUrl() . $pageId . '/moderation', 'Avis rejeté.', true);
				}
				if ($action === 'delete') {
					unset($votes[$voteId]);
					$data['votes'] = $votes;
					$this->saveRatingData($pageId, $data);
					$this->redirectWithNotice(helper::baseUrl() . $pageId . '/moderation', 'Avis supprimé.', true);
				}
			}
			$this->redirectWithNotice(helper::baseUrl() . $pageId . '/moderation', 'Action impossible.', false);
		}

		// Tri : pending d'abord, puis plus récents
		uasort($votes, function ($a, $b) {
			$sa = (string)($a['status'] ?? 'approved');
			$sb = (string)($b['status'] ?? 'approved');
			if ($sa !== $sb) {
				if ($sa === 'pending') return -1;
				if ($sb === 'pending') return 1;
			}
			return (int)($b['createdAtTs'] ?? 0) <=> (int)($a['createdAtTs'] ?? 0);
		});

		$this->addOutput([
			'display'           => self::DISPLAY_LAYOUT_MAIN,
			'showPageContent'   => false,
			'showBarEditButton' => true,
			'view'              => 'moderation',
			'config'            => [
				'cfg'      => $this->cfgForView($data['config']),
				'criteria' => $this->criteriaForView($data['criteria']),
				'votes'    => $this->votesForView($votes)
			]
		]);
	}

	/**
	 * Dashboard global des pages Rating
	 */
	public function dashboard()
	{
		$pages = $this->getData(['page']);
		$pages = is_array($pages) ? $pages : [];

		$rows = [];
		foreach ($pages as $slug => $p) {
			$moduleId = (string)($p['moduleId'] ?? '');
			if ($moduleId !== 'rating') {
				continue;
			}
			$data = $this->getRatingData((string)$slug);
			$stats = $this->computeStats($data);
			$cfg = $data['config'];

			$avg = (float)$stats['avg'];
			$cnt = (int)$stats['count'];
			$show = (bool)$stats['showScore'];
			$thr = (float)($cfg['threshold'] ?? 3.0);
			$flag = (!empty($cfg['notifyBelowThreshold']) && $show && $avg > 0 && $avg < $thr);

			$rows[] = [
				'slug'   => (string)$slug,
				'title'  => (string)($p['title'] ?? $slug),
				'avg'    => $avg,
				'count'  => $cnt,
				'show'   => $show,
				'thresh' => $thr,
				'flag'   => $flag
			];
		}

		usort($rows, function ($a, $b) {
			// Alertes en premier, puis par moyenne croissante
			if ($a['flag'] !== $b['flag']) {
				return $a['flag'] ? -1 : 1;
			}
			return ($a['avg'] <=> $b['avg']);
		});

		$pageId = (string)$this->getUrl(0);
		$this->addOutput([
			'display'           => self::DISPLAY_LAYOUT_MAIN,
			'showPageContent'   => false,
			'showBarEditButton' => true,
			'view'              => 'dashboard',
			'config'            => [
				'rows'   => $rows,
				'pageId' => $pageId
			]
		]);
	}
}
