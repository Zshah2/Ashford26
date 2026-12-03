<?php

declare(strict_types=1);

/** Create a one-time password-setup token. Call inside the caller's transaction. */
function account_setup_issue_token(PDO $pdo, int $userID): string
{
	$token = bin2hex(random_bytes(32));
	$hash = hash('sha256', $token);
	$pdo->prepare('UPDATE Password_Reset SET used_At = NOW() WHERE user_ID = ? AND used_At IS NULL')->execute([$userID]);
	$pdo->prepare(
		'INSERT INTO Password_Reset (user_ID, token_Hash, expires_At, used_At, requested_At)
		 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR), NULL, NOW())'
	)->execute([$userID, $hash]);
	return $token;
}

/** Email a token only when a real transport is configured; the demo sink is not delivery. */
function account_setup_send_email(string $email, string $name, string $token): bool
{
	require_once __DIR__ . '/mail.php';
	if (mail_transport() !== 'phpmailer') {
		error_log('[demo-mail-sink] account setup email suppressed; no link was delivered');
		return false;
	}
	$base = rtrim((string) (env_value('APP_URL', '') ?? ''), '/');
	if (!preg_match('#^https?://[^/]+(?:/[^?#]*)?$#i', $base)) {
		return false;
	}
	$basePath = function_exists('app_base_path') ? app_base_path() : rtrim((string) (env_value('APP_BASE_PATH', '') ?? ''), '/');
	$link = $base . $basePath . '/setup_password.php#token=' . rawurlencode($token);
	$body = "Hello " . ($name !== '' ? $name : 'there') . ",\n\n"
		. "An Ashford University account was created for you. Use this one-time link within 24 hours to choose your password:\n\n"
		. $link . "\n\nIf you did not expect this account, contact the university administrator.\n\n-- Ashford University";
	return send_generic_email($email, $name, 'Set up your Ashford University account', $body);
}

/** Validate a raw token without exposing token hashes outside the server. */
function account_setup_token(PDO $pdo, string $token, bool $forUpdate = false): ?array
{
	if (!preg_match('/^[a-f0-9]{64}$/', $token)) return null;
	$sql = 'SELECT reset_ID, user_ID, token_Hash, expires_At, used_At FROM Password_Reset WHERE token_Hash = ? AND used_At IS NULL AND expires_At > NOW()';
	if ($forUpdate) $sql .= ' FOR UPDATE';
	$row = one($pdo, $sql, [hash('sha256', $token)]);
	if (!$row) return null;
	return $row;
}
