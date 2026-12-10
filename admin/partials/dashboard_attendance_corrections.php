<?php
$attendanceCorrectionRows = [];
$attendanceCorrectionError = false;
try {
	$attendanceCorrectionRows = all_rows($pdo,
		"SELECT r.*,CONCAT_WS(' ',fu.first_Name,fu.last_Name) faculty_name,
		       fl.user_Email faculty_email,CONCAT_WS(' ',su.first_Name,su.last_Name) student_name,
		       sl.user_Email student_email,cs.course_ID,c.course_Name,s.semester_Name
		 FROM Archived_Demo_Attendance_Correction_Request r
		 JOIN User fu ON fu.user_ID=r.faculty_ID
		 JOIN Login fl ON fl.user_ID=r.faculty_ID
		 JOIN User su ON su.user_ID=r.student_ID
		 JOIN Login sl ON sl.user_ID=r.student_ID
		 JOIN Course_Section cs ON cs.CRN=r.CRN AND cs.semester_ID=r.semester_ID
		 JOIN Course c ON c.course_ID=cs.course_ID
		 JOIN Semester s ON s.semester_ID=r.semester_ID
		 ORDER BY CASE WHEN r.status='Pending' THEN 0 ELSE 1 END,r.created_At DESC,r.request_ID DESC
		 LIMIT 100");
} catch (Throwable $error) {
	$attendanceCorrectionError = true;
	error_log('Attendance correction dashboard list failed: ' . $error->getMessage());
}
$attendanceCorrectionCounts = ['Pending' => 0, 'Approved' => 0, 'Rejected' => 0];
foreach ($attendanceCorrectionRows as $row) {
	if (isset($attendanceCorrectionCounts[$row['status']])) $attendanceCorrectionCounts[$row['status']]++;
}
?>
<section class="ao-card" aria-labelledby="attendance-correction-requests-title">
	<div class="ao-term">
		<h3 id="attendance-correction-requests-title">Attendance Change Requests</h3>
		<span class="ao-tag"><?= (int) $attendanceCorrectionCounts['Pending'] ?> pending</span>
	</div>
	<?php if ($attendanceCorrectionError): ?>
		<p>Attendance request data is unavailable. Apply the attendance correction migrations to enable this panel.</p>
	<?php elseif (!$attendanceCorrectionRows): ?>
		<p>No attendance change requests yet.</p>
	<?php else: ?>
		<div class="table-wrap" style="overflow-x:auto">
			<table data-as-ui-ready="1" data-ashford-enhanced="1">
				<thead><tr><th>Request</th><th>Faculty</th><th>Student</th><th>Course / CRN</th><th>Date</th><th>Change</th><th>Reason</th><th>Status</th><th>Decision</th></tr></thead>
				<tbody>
				<?php foreach ($attendanceCorrectionRows as $request): ?>
				<tr>
					<td>#<?= (int) $request['request_ID'] ?><br><small><?= e((string) $request['created_At']) ?></small></td>
					<td><?= e((string) $request['faculty_name']) ?><br><small><?= e((string) $request['faculty_email']) ?></small></td>
					<td><?= e((string) $request['student_name']) ?> (#<?= (int) $request['student_ID'] ?>)<br><small><?= e((string) $request['student_email']) ?></small></td>
					<td><?= e((string) $request['course_ID']) ?> — <?= e((string) $request['course_Name']) ?><br><small>CRN <?= (int) $request['CRN'] ?> · <?= e((string) $request['semester_Name']) ?> · <?= e((string)($request['attendance_Source'] ?? 'Demo')) ?></small></td>
					<td><?= e((string) $request['attendance_Date']) ?></td>
					<td><?= e((string) $request['original_status']) ?> → <?= e((string) $request['requested_status']) ?></td>
					<td><?= e((string) $request['reason']) ?><?php if ($request['review_notes']): ?><br><small>Admin note: <?= e((string) $request['review_notes']) ?></small><?php endif; ?></td>
					<td><?= e((string) $request['status']) ?></td>
					<td>
						<?php if ($request['status'] === 'Pending' && (int) ($ashfordAdminLevel ?? 0) >= 1): ?>
							<form method="post" action="<?= e(url('admin/actions/attendance_correction_request_review.php')) ?>" style="display:grid;gap:6px;min-width:180px">
								<?= csrf_field() ?>
								<input type="hidden" name="request_id" value="<?= (int) $request['request_ID'] ?>">
								<input type="text" name="review_notes" maxlength="500" placeholder="Admin note (required to reject)">
								<div style="display:flex;gap:6px">
									<button class="btn small" name="decision" value="approve" type="submit">Approve</button>
									<button class="btn small secondary" name="decision" value="reject" type="submit">Reject</button>
								</div>
							</form>
						<?php else: ?>
							<?= $request['reviewed_By'] ? 'Reviewed by #' . (int) $request['reviewed_By'] : 'View only' ?>
						<?php endif; ?>
					</td>
				</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
