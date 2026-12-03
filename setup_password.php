<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/account_activation.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

$token = trim((string) ($_POST['token'] ?? ''));
$error = '';
$success = false;
$tokenRecord = $token !== '' ? account_setup_token($pdo, $token) : null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_verify();
	if (post_str('action', 30) === 'validate_token') {
		header('Content-Type: application/json; charset=utf-8');
		header('Cache-Control: no-store');
		echo json_encode(['valid' => $tokenRecord !== null]);
		exit;
	}
	$password = (string) ($_POST['password'] ?? '');
	$confirm = (string) ($_POST['confirm_password'] ?? '');
	if (!$tokenRecord) $error = 'This setup link is invalid, expired, or already used. Ask an administrator to resend it.';
	elseif ($password !== $confirm) $error = 'Passwords do not match.';
	else {
		[$ok, $message] = password_policy_ok($password);
		if (!$ok) $error = $message;
		else {
			try {
				$pdo->beginTransaction();
				$locked = account_setup_token($pdo, $token, true);
				if (!$locked) throw new RuntimeException('Setup link invalidated.');
				$userID = (int) $locked['user_ID'];
				[$reused, $reuseMessage] = password_is_reused($pdo, $userID, $password);
				[$same, $sameMessage] = password_is_same_as_current($pdo, $userID, $password);
				if ($reused || $same) throw new DomainException($reused ? $reuseMessage : $sameMessage);
				$current = one($pdo, 'SELECT user_Password FROM Login WHERE user_ID=? FOR UPDATE', [$userID]);
				if (!$current) throw new RuntimeException('Account is unavailable.');
				$pdo->prepare('INSERT INTO Password_History (user_ID, password_hash) VALUES (?, ?)')->execute([$userID, $current['user_Password']]);
				$pdo->prepare('UPDATE Login SET user_Password=? WHERE user_ID=?')->execute([password_hash($password, PASSWORD_DEFAULT), $userID]);
				$consume = $pdo->prepare('UPDATE Password_Reset SET used_At=NOW() WHERE reset_ID=? AND used_At IS NULL');
				$consume->execute([(int) $locked['reset_ID']]);
				if ($consume->rowCount() !== 1) throw new RuntimeException('Setup link already used.');
				$pdo->commit();
				$success = true;
			} catch (DomainException $e) {
				if ($pdo->inTransaction()) $pdo->rollBack();
				$error = $e->getMessage();
			} catch (Throwable $e) {
				if ($pdo->inTransaction()) $pdo->rollBack();
				$error = 'Password setup could not be completed. Request a new setup link.';
			}
		}
	}
}
$valid = $success || $tokenRecord !== null || $_SERVER['REQUEST_METHOD'] === 'GET';
$needsClientToken = $_SERVER['REQUEST_METHOD'] === 'GET' && !$success;
$title = 'Set up your Ashford University password';
?><!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= e($title) ?></title>
	<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
	<link rel="stylesheet" href="<?= e(url('assets/css/account-setup.css')) ?>">
</head>
<body class="account-setup-page">
	<main class="account-setup-wrap">
		<section class="account-setup-card" aria-labelledby="setup-title">
			<h1 id="setup-title"><?= e($title) ?></h1>
			<?php if ($success): ?>
				<p class="account-setup-success" role="status">Your password is set. You can now sign in.</p>
				<a href="<?= e(url('index.php')) ?>">Go to sign in</a>
			<?php elseif (!$valid): ?>
				<p class="account-setup-error" role="alert">This setup link is invalid, expired, or already used. Ask an administrator to resend it.</p>
			<?php else: ?>
				<p>Choose a password for your new account.</p>
				<?php if ($needsClientToken): ?><p class="account-setup-hint" id="account-setup-link-status" role="status">Verifying your secure setup link…</p><?php endif; ?>
				<?php if ($error !== ''): ?><p class="account-setup-error" role="alert"><?= e($error) ?></p><?php endif; ?>
				<form method="post" id="account-setup-form" <?= $needsClientToken ? 'hidden' : '' ?>>
					<?= csrf_field() ?>
					<input type="hidden" name="token" value="<?= e($token) ?>">
					<input type="hidden" name="action" value="set_password">
					<label for="password">New password</label>
					<input id="password" name="password" type="password" autocomplete="new-password" minlength="10" required>
					<p class="account-setup-hint">Use at least 10 characters with uppercase, lowercase, a number, and a symbol.</p>
					<label for="confirm_password">Confirm password</label>
					<input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required>
					<button type="submit">Set password</button>
				</form>
			<?php endif; ?>
		</section>
	</main>
	<script src="<?= e(url('assets/js/account-setup.js')) ?>" defer></script>
</body>
</html>
