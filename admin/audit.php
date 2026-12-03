<?php

declare(strict_types=1);

require_once '../config/database.php';
require_once '../includes/layout.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';

require_role(['Admin']);

$adminID = (int) ($_SESSION['user_id'] ?? 0);
$securityLevel = (string) (one(
	$pdo,
	'SELECT security_Level FROM Admin WHERE user_ID = ?',
	[$adminID]
)['security_Level'] ?? 'Read-Only');
$isFullAccess = ($_SESSION['user_type'] ?? '') === 'Admin'
	&& !is_read_only()
	&& $securityLevel === 'Full-Access';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_verify();
	require_write_access();
	if (!$isFullAccess) {
		http_response_code(403);
		exit('403 - Full-Access administrator permission is required.');
	}

	if (post_str('action', 30) === 'archive') {
		$logID = post_int('log_id') ?? 0;
		$redirectUrl = url('admin/audit.php') . '?' . http_build_query([
			'action' => post_str('filter_action', 30),
			'entity' => post_str('filter_entity', 50),
			'page' => max(1, post_int('page') ?? 1),
			'include_archived' => post_int('include_archived') === 1 ? 1 : null,
		]);

		try {
			$pdo->beginTransaction();
			$entry = one($pdo, 'SELECT log_ID, action, archived_At FROM Audit_Log WHERE log_ID = ? FOR UPDATE', [$logID]);
			if (!$entry || $entry['archived_At'] !== null || (string) $entry['action'] === 'Archive') {
				throw new RuntimeException('This audit entry is unavailable for archiving.');
			}

			$archive = $pdo->prepare(
				'UPDATE Audit_Log SET archived_At = NOW(), archived_By_User_ID = ? WHERE log_ID = ? AND archived_At IS NULL'
			);
			$archive->execute([$adminID, $logID]);
			if ($archive->rowCount() !== 1) {
				throw new RuntimeException('The audit entry was already archived.');
			}

			$audit = $pdo->prepare(
				"INSERT INTO Audit_Log (actor_User_ID, action, entity_Type, entity_ID, details, ip_Address)
				 VALUES (?, 'Archive', 'Audit_Log', ?, ?, ?)"
			);
			$audit->execute([$adminID, (string) $logID, 'Archived audit entry #' . $logID, (string) ($_SERVER['REMOTE_ADDR'] ?? '')]);
			$pdo->commit();
			redirect_with_flash($redirectUrl, 'success', 'Audit entry archived. It remains available in archived records.');
		} catch (Throwable $e) {
			if ($pdo->inTransaction()) $pdo->rollBack();
			error_log('Audit entry archive failed: ' . $e->getMessage());
			redirect_with_flash($redirectUrl, 'error', $e instanceof RuntimeException ? $e->getMessage() : 'The audit entry could not be archived.');
		}
	}
}

$action = get_str('action', 30);
$entityType = get_str('entity', 50);
$includeArchived = get_int('include_archived') === 1;
$page = max(1, get_int('page') ?? 1);
$perPage = 50;

// Listing query
$sql = "SELECT
			a.log_ID,
			a.action,
			a.entity_Type,
			a.entity_ID,
			a.details,
			a.ip_Address,
			a.created_At,
			CONCAT(u.first_Name, ' ', u.last_Name) AS actor_Name,
			a.actor_User_ID,
			a.archived_At,
			a.archived_By_User_ID,
			CONCAT(archiver.first_Name, ' ', archiver.last_Name) AS archived_By_Name
		FROM Audit_Log a
		LEFT JOIN User u ON u.user_ID = a.actor_User_ID
		LEFT JOIN User archiver ON archiver.user_ID = a.archived_By_User_ID
		WHERE 1 = 1";

if (!$includeArchived) {
	$sql .= ' AND a.archived_At IS NULL';
}

$params = [];
$countParams = [];

if ($action !== '') {
	$sql .= ' AND a.action = ?';
	$params[] = $action;
	$countParams[] = $action;
}

if ($entityType !== '') {
	$sql .= ' AND a.entity_Type = ?';
	$params[] = $entityType;
	$countParams[] = $entityType;
}

// Totals query, kept separate from the listing query
$totalSql = 'SELECT COUNT(*) AS total FROM Audit_Log a WHERE 1 = 1';

if (!$includeArchived) {
	$totalSql .= ' AND a.archived_At IS NULL';
}

if ($action !== '') {
	$totalSql .= ' AND a.action = ?';
}

if ($entityType !== '') {
	$totalSql .= ' AND a.entity_Type = ?';
}

$total = (int) (one($pdo, $totalSql, $countParams)['total'] ?? 0);

$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql .= ' ORDER BY a.created_At DESC, a.log_ID DESC LIMIT ' . $perPage . ' OFFSET ' . $offset;

$entries = all_rows($pdo, $sql, $params);

$actionFilters = all_rows(
	$pdo,
	'SELECT DISTINCT action FROM Audit_Log ORDER BY action'
);

$entityFilters = all_rows(
	$pdo,
	'SELECT DISTINCT entity_Type FROM Audit_Log ORDER BY entity_Type'
);

page_start(
	'Audit Log',
	'Admin',
	'audit.php'
);

flash();
require_once __DIR__ . '/partials/audit_view.php';

page_end();
