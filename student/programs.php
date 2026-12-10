<?php

declare(strict_types=1);

require_once '../config/database.php';
require_once '../includes/layout.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';

require_role(['Student']);

// Get the logged-in student's ID
$studentID = (int) $_SESSION['user_id'];

$programProfile = one(
	$pdo,
	"SELECT s.student_Type, g.Program AS graduate_program, d.dept_Name,
	        p.degree_level, p.minimum_credits
	 FROM Student s
	 LEFT JOIN Graduate_Student g ON g.student_ID = s.student_ID
	 LEFT JOIN Department d ON d.dept_ID = g.dept_ID
	 LEFT JOIN Academic_Graduate_Program p
	   ON BINARY p.program_name = BINARY g.Program AND p.dept_ID = g.dept_ID
	 WHERE s.student_ID = ?",
	[$studentID]
);
$isUndergraduate = ($programProfile['student_Type'] ?? null) === 'Undergraduate';

/*
 * Major and minor selections.
 *
 * Business rules (specification):
 *   - A student may have one or two majors.
 *   - A student may have zero or one minor.
 * Student.major_ID keeps the primary major; Student_Major records every
 * declared major with its choice date.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

	csrf_verify();
	if (!$isUndergraduate) {
		redirect_with_flash(
			url('student/programs.php'),
			'error',
			'Major and minor declarations are available to undergraduate students.'
		);
	}

	require_once __DIR__ . '/programs_actions.php';
}

if ($isUndergraduate) {
	require_once __DIR__ . '/programs_data.php';
}

page_start(
	'Majors & Minors',
	'Student',
	'programs.php'
);

flash();

if ($isUndergraduate) {
	require_once __DIR__ . '/partials/programs_view.php';
} elseif (($programProfile['student_Type'] ?? null) === 'Graduate') {
	$programName = trim((string) ($programProfile['graduate_program'] ?? ''));
	$programTitle = preg_replace('/^(?:Master\x27s|PhD)\s+-\s+/', '', $programName);
	$degreeLevel = match ($programProfile['degree_level'] ?? null) {
		'Masters' => 'Master’s',
		'PhD' => 'PhD',
		default => '',
	};
	$programDetails = array_filter([
		$degreeLevel,
		isset($programProfile['minimum_credits'])
			? (int) $programProfile['minimum_credits'] . ' required credits'
			: '',
	]);
	?>
	<section class="card" aria-labelledby="graduate-program-title">
		<h2 id="graduate-program-title">My graduate program</h2>
		<?php if ($programName !== ''): ?>
			<p><strong><?= e($degreeLevel !== '' ? $programTitle : $programName) ?></strong></p>
			<?php if ($programDetails): ?>
				<p class="muted"><?= e(implode(' · ', $programDetails)) ?></p>
			<?php endif; ?>
			<?php if (!empty($programProfile['dept_Name'])): ?>
				<p class="muted"><?= e($programProfile['dept_Name']) ?></p>
			<?php endif; ?>
			<a class="btn" href="<?= e(url('student/degree-audit.php')) ?>">View Degree Audit</a>
		<?php else: ?>
			<p>No graduate program is assigned.</p>
		<?php endif; ?>
	</section>
	<?php
}

page_end();
