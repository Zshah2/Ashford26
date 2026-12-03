<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_role(['Admin']);
$admin = one($pdo, 'SELECT security_Level, lock_manager FROM Admin WHERE user_ID = ?', [(int) $_SESSION['user_id']]);
$allowed = $admin && $admin['security_Level'] === 'Full-Access' && !is_read_only();
if (!$allowed) {
	http_response_code(403);
	echo json_encode(['available' => false, 'message' => 'You are not allowed to create accounts.']);
	exit;
}
$email = trim((string) ($_GET['email'] ?? ''));
if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strtolower(substr(strrchr($email, '@') ?: '', 1)) !== 'ashford.edu') {
	http_response_code(422);
	echo json_encode(['available' => false, 'message' => 'Enter a valid @ashford.edu address.']);
	exit;
}
$exists = one($pdo, 'SELECT 1 FROM Login WHERE LOWER(user_Email) = LOWER(?) LIMIT 1', [$email]);
echo json_encode(['available' => !$exists, 'message' => $exists ? 'This email address is already registered.' : 'Email address is available.']);
