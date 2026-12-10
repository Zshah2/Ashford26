<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/helpers.php';

require_role(['Admin']);
require_write_access();
$adminID = (int) $_SESSION['user_id'];
$readManager = static fn(bool $lock = false) => one($pdo,
    "SELECT user_ID FROM Admin WHERE user_ID = ? AND security_Level = 'Full-Access' AND lock_manager = 1" .
    ($lock ? ' FOR UPDATE' : ''), [$adminID]);
header('Cache-Control: no-store');
if (!$readManager()) {
    http_response_code(403);
    exit('A Full-Access Lock Manager is required to reset passwords.');
}
$userID = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT) ?: 0;
$targetQuery = "SELECT l.user_ID, l.user_Email, l.user_Password, l.user_Type,
    u.first_Name, u.last_Name FROM Login l JOIN User u ON u.user_ID = l.user_ID
    WHERE l.user_ID = ? AND l.user_Type = u.user_Type
    AND l.user_Type IN ('Faculty', 'Student', 'StatStaff') AND u.is_active = 1";
$target = one($pdo, $targetQuery, [$userID]);
if (!$target) {
    http_response_code(404);
    exit('No eligible account was found.');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
    [$valid, $policyError] = password_policy_ok($password);
    if ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (!$valid || strlen($password) > 72 || str_contains($password, chr(0))) {
        $error = !$valid ? $policyError : 'Choose a password of at most 72 bytes without null characters.';
    } else {
        try {
            $pdo->beginTransaction();
            $lockedTarget = $readManager(true) ? one($pdo, $targetQuery . ' FOR UPDATE', [$userID]) : null;
            if (!$lockedTarget) throw new DomainException('Reset is no longer permitted for this account.');
            if (password_verify($password, $lockedTarget['user_Password'])) {
                throw new DomainException('Choose a password different from the current password.');
            }
            [$reused, $reuseError] = password_is_reused($pdo, $userID, $password);
            if ($reused) throw new DomainException($reuseError);

            $pdo->prepare('INSERT INTO Password_History (user_ID, password_hash) VALUES (?, ?)')
                ->execute([$userID, $lockedTarget['user_Password']]);
            $pdo->prepare('UPDATE Login SET user_Password = ?, lock_var = 0, no_Of_Tries = 0 WHERE user_ID = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $userID]);
            $pdo->prepare('DELETE FROM Password_Reset_Code WHERE user_ID = ?')->execute([$userID]);
            $pdo->prepare('INSERT INTO Audit_Log (actor_User_ID, action, entity_Type, entity_ID, details, ip_Address)
                VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$adminID, 'PasswordReset', 'Login', (string) $userID,
                    'Lock Manager reset the password and cleared the login lock.', $_SERVER['REMOTE_ADDR'] ?? null]);
            $pdo->commit();
            redirect_with_flash(url('admin/users.php?' . http_build_query(['search' => $target['user_Email']])),
                'success', 'Password reset. Account unlocked and failed attempts cleared.');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($exception instanceof DomainException) {
                $error = $exception->getMessage();
            } else {
                error_log('Lock Manager password reset failed: ' . $exception->getMessage());
                $error = 'The password reset failed. No account changes were saved.';
            }
        }
    }
}

page_start('Reset Password', 'Admin', 'users.php');
?>
<section class="card">
    <h2><?= e(trim($target['first_Name'] . ' ' . $target['last_Name'])) ?> (<?= (int) $userID ?>)</h2>
    <p><?= e($target['user_Email']) ?> · <?= e($target['user_Type']) ?></p>
    <p>Verify the account holder’s identity before resetting the password.</p>
    <?php if ($error !== ''): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <p><label>New password <input type="password" name="password" autocomplete="new-password" minlength="10" maxlength="72" required></label></p>
        <p><label>Confirm new password <input type="password" name="confirm_password" autocomplete="new-password" minlength="10" maxlength="72" required></label></p>
        <button type="submit" class="btn">Reset Password and Unlock</button>
        <a href="<?= e(url('admin/users.php')) ?>">Cancel</a>
    </form>
</section>
<?php page_end(); ?>
