<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/helpers.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$mode = $_GET['mode'] ?? 'change';
if (!in_array($mode, ['change', 'recover', 'setup'], true)) {
    http_response_code(404);
    exit;
}
$setup = $mode === 'setup';
$recover = $mode === 'recover';
if ($setup) require_role(['Student', 'Faculty', 'Admin', 'StatStaff']);

$title = $setup ? 'Set up recovery code' : ($recover ? 'Recover account' : 'Change password');
$error = '';
$result = '';
$email = '';
$sessionUser = $setup ? (int) $_SESSION['user_id'] : 0;
$accountQuery = 'SELECT l.user_ID, l.user_Password, l.lock_var
    FROM Login l JOIN User u ON u.user_ID = l.user_ID
    WHERE u.is_active = 1 AND l.user_Type = u.user_Type AND ';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $read = static fn(string $key): string => is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
    $email = trim($read('email'));
    $proof = $recover ? strtolower(trim($read('recovery_code'))) : $read('current_password');
    $password = $read('password');
    $confirm = $read('confirm_password');
    $invalid = $recover ? 'Invalid email or recovery code.' : 'Unable to verify your current password or account.';

    try {
        if ((!$setup && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255))
            || ($recover && !preg_match('/^[0-9a-f]{32}$/', $proof))
            || (!$recover && ($proof === '' || str_contains($proof, chr(0))))) {
            throw new DomainException($invalid);
        }
        $pdo->beginTransaction();
        $account = $setup
            ? one($pdo, $accountQuery . 'l.user_ID = ? FOR UPDATE', [$sessionUser])
            : one($pdo, $accountQuery . 'l.user_Email = ? FOR UPDATE', [$email]);
        if (!$account || (!$recover && (bool) $account['lock_var'])) {
            throw new DomainException($invalid);
        }
        $userID = (int) $account['user_ID'];
        $purpose = $recover ? 'recover' : 'current';
        $limit = one($pdo, 'SELECT failures, expires_at FROM Login_Security_Attempts
            WHERE user_ID = ? AND purpose = ? FOR UPDATE', [$userID, $purpose]);
        $now = time();
        $failures = $limit && (int) $limit['expires_at'] > $now ? (int) $limit['failures'] : 0;
        if ($failures >= 5) throw new DomainException('Too many attempts. Try again in 15 minutes.');

        $oldHash = $account['user_Password'];
        $storedCode = $recover ? one($pdo, 'SELECT code_hash FROM Login_Recovery_Code
            WHERE user_ID = ? FOR UPDATE', [$userID]) : null;
        $verified = $recover
            ? ($storedCode && hash_equals($storedCode['code_hash'], hash_hmac('sha256', $proof, $oldHash)))
            : password_verify($proof, $oldHash);
        if (!$verified) {
            $pdo->prepare('INSERT INTO Login_Security_Attempts (user_ID, purpose, failures, expires_at)
                VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE failures = ?, expires_at = ?')
                ->execute([$userID, $purpose, $failures + 1, $now + 900, $failures + 1, $now + 900]);
            $pdo->commit();
            throw new DomainException($invalid);
        }

        if ($setup) {
            $result = bin2hex(random_bytes(16));
            $digest = hash_hmac('sha256', $result, $oldHash);
            $pdo->prepare('INSERT INTO Login_Recovery_Code (user_ID, code_hash) VALUES (?, ?)
                ON DUPLICATE KEY UPDATE code_hash = ?')->execute([$userID, $digest, $digest]);
            $auditAction = 'RecoveryCodeIssued';
        } else {
            if ($password !== $confirm) throw new DomainException('New passwords do not match.');
            [$valid, $policyError] = password_policy_ok($password);
            if (!$valid) throw new DomainException($policyError);
            if (strlen($password) > 72 || str_contains($password, chr(0))) {
                throw new DomainException('Choose a password of at most 72 bytes without null characters.');
            }
            if (password_verify($password, $oldHash)) {
                throw new DomainException('Choose a password different from your current password.');
            }
            [$reused, $reuseError] = password_is_reused($pdo, $userID, $password);
            if ($reused) throw new DomainException($reuseError);
            $pdo->prepare('INSERT INTO Password_History (user_ID, password_hash) VALUES (?, ?)')
                ->execute([$userID, $oldHash]);
            $pdo->prepare('DELETE ph FROM Password_History ph LEFT JOIN
                (SELECT history_ID FROM Password_History WHERE user_ID = ?
                 ORDER BY changed_At DESC, history_ID DESC LIMIT 5) keep ON keep.history_ID = ph.history_ID
                WHERE ph.user_ID = ? AND keep.history_ID IS NULL')->execute([$userID, $userID]);
            $update = $recover
                ? 'UPDATE Login SET user_Password = ?, lock_var = 0, no_Of_Tries = 0 WHERE user_ID = ?'
                : 'UPDATE Login SET user_Password = ? WHERE user_ID = ?';
            $pdo->prepare($update)->execute([password_hash($password, PASSWORD_DEFAULT), $userID]);
            $pdo->prepare('DELETE FROM Login_Recovery_Code WHERE user_ID = ?')->execute([$userID]);
            $pdo->prepare('DELETE FROM Password_Reset_Code WHERE user_ID = ?')->execute([$userID]);
            $auditAction = $recover ? 'AccountRecovered' : 'PasswordChanged';
            $result = $recover ? 'Password updated and account unlocked.' : 'Password updated.';
        }
        $pdo->prepare('DELETE FROM Login_Security_Attempts WHERE user_ID = ? AND purpose = ?')
            ->execute([$userID, $purpose]);
        $pdo->prepare('INSERT INTO Audit_Log (actor_User_ID, action, entity_Type, entity_ID, ip_Address)
            VALUES (?, ?, ?, ?, ?)')->execute([$userID, $auditAction, 'Login', (string) $userID, $_SERVER['REMOTE_ADDR'] ?? null]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $result = '';
        if ($exception instanceof DomainException) {
            $error = $exception->getMessage();
        } else {
            error_log('Account security action failed: ' . $exception->getMessage());
            $error = 'Unable to complete this request. Please try again.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> | Ashford University</title>
<link rel="stylesheet" href="<?= e(url('assets/css/login.css')) ?>">
</head>
<body class="login-page">
<main class="login-card">
    <h1><?= e($title) ?></h1>
    <?php if ($error !== ''): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
    <?php if ($result !== ''): ?>
        <?php if ($setup): ?>
            <p>Save this one-time code somewhere private. It is shown only now.</p>
            <p><code style="overflow-wrap:anywhere"><?= e($result) ?></code></p>
        <?php else: ?>
            <p role="status"><?= e($result) ?> After signing in, set up a fresh recovery code.</p>
        <?php endif; ?>
    <?php else: ?>
        <?php if ($setup): ?>
            <p>Generate a recovery code to use if you lose access to your account. Generating a code replaces any previous code.</p>
        <?php elseif ($recover): ?>
            <p>Enter the one-time recovery code you saved earlier. Contact your Lock Manager if you don’t have a code.</p>
        <?php endif; ?>
        <form method="post" class="login-form">
            <?= csrf_field() ?>
            <?php if (!$setup): ?>
                <label for="email">University email</label>
                <input id="email" type="email" name="email" autocomplete="username" value="<?= e($email) ?>" maxlength="255" required>
            <?php endif; ?>
            <?php if ($recover): ?>
                <label for="recovery_code">Recovery code</label>
                <input id="recovery_code" type="password" name="recovery_code" autocomplete="off" minlength="32" maxlength="32" required>
            <?php else: ?>
                <label for="current_password">Current password</label>
                <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
            <?php endif; ?>
            <?php if (!$setup): ?>
                <label for="password">New password</label>
                <input id="password" type="password" name="password" autocomplete="new-password" minlength="10" maxlength="72" required>
                <label for="confirm_password">Retype new password</label>
                <input id="confirm_password" type="password" name="confirm_password" autocomplete="new-password" minlength="10" maxlength="72" required>
            <?php endif; ?>
            <button class="login-button" type="submit"><?= e($setup ? 'Generate recovery code' : $title) ?></button>
        </form>
    <?php endif; ?>
    <?php if ($setup): ?>
        <p><a href="<?= e(role_home($_SESSION['user_type'])) ?>">Back to dashboard</a></p>
    <?php else: ?>
        <p><a href="<?= e(url('forgot_password.php?mode=' . ($recover ? 'change' : 'recover'))) ?>"><?= $recover ? 'Change password' : 'Recover account' ?></a></p>
        <p><a href="<?= e(url('index.php')) ?>" target="_top">Back to sign in</a></p>
    <?php endif; ?>
</main>
</body>
</html>
