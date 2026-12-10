<?php
declare(strict_types=1);
require_once __DIR__ . '/../internal_access_guard.php';
admin_block_direct_include(__FILE__);

?>

<style>
.admin-audit-page { display:grid; gap:18px; }
.admin-audit-page .card { margin:0; }
.admin-audit-heading {
    display:flex; justify-content:space-between;
    align-items:center; gap:16px; flex-wrap:wrap;
}
.admin-audit-grid {
    display:grid; grid-template-columns:repeat(3,minmax(0,1fr));
    gap:14px;
}
.admin-audit-stat {
    padding:18px; border:1px solid var(--border,#dce3ed);
    border-radius:12px;
}
.admin-audit-stat small { display:block; opacity:.75; margin-bottom:8px; }
.admin-audit-stat strong { font-size:26px; }
.admin-audit-info {
	 display:grid; grid-template-columns:repeat(4,minmax(0,1fr));
	 gap:12px 18px;
}
.admin-audit-info small { display:block; opacity:.7; margin-bottom:5px; }
.admin-audit-info strong { display:block; }
.admin-audit-info > div { min-width:0; }
.admin-audit-semester-form { display:flex; align-items:end; gap:8px; }
.admin-audit-semester-form label { display:block; font-size:12px; margin-bottom:4px; color:#536780; }
.admin-audit-semester-form select { min-height:36px; }
.admin-audit-semester-form button { min-height:36px; padding:6px 12px; }
.admin-audit-term-heading {
    display:flex; justify-content:space-between;
    align-items:center; flex-wrap:wrap; gap:14px;
    margin-bottom:16px;
}
.admin-audit-term-heading h2 { margin:0 0 5px; }
.admin-audit-gpa {
    text-align:right;
}
.admin-audit-gpa small { display:block; opacity:.7; }
.admin-audit-gpa strong { font-size:23px; }
.admin-audit-page table { width:100%; }
.admin-audit-page th, .admin-audit-page td { padding:12px; }
.admin-audit-page th:nth-child(4),
.admin-audit-page td:nth-child(4) { text-align:right; }
.admin-audit-progress {
    height:9px; background:#e3e9f1;
    border-radius:999px; overflow:hidden; margin:12px 0;
}
.admin-audit-progress > div {
    height:100%; background:#2563eb;
    border-radius:999px;
}
.admin-audit-requirement { margin-top:18px; }
.admin-audit-review { border:1px solid #d9a441; border-left:4px solid #c78b13; border-radius:9px; padding:10px 14px; background:#fffaf0; color:#513d16; }
.admin-audit-review summary { cursor:pointer; font-weight:700; color:#513d16; }
.admin-audit-diagnostic { padding-top:10px; }
.admin-audit-diagnostic h3 { margin:0 0 8px; font-size:16px; }
.admin-audit-diagnostic p { margin:6px 0; }
.admin-audit-diagnostic ul { margin:8px 0 0; padding-left:22px; }
@media(max-width:700px) {
    .admin-audit-grid { grid-template-columns:1fr; }
    .admin-audit-info { grid-template-columns:1fr; }
    .admin-audit-semester-form { align-items:stretch; flex-wrap:wrap; }
    .admin-audit-gpa { text-align:left; }
}
@media(min-width:701px) and (max-width:1050px) {
    .admin-audit-info { grid-template-columns:repeat(2,minmax(0,1fr)); }
}
</style>

<div class="admin-audit-page">

<section class="card">
    <div class="admin-audit-heading">
        <div>
            <p class="dashboard-eyebrow">Administration</p>
            <h2>Degree Audit</h2>
            <p class="muted">Student academic progress and degree requirements</p>
        </div>
        <span class="badge">Admin View</span>
    </div>

    <form method="get" action="degree-audit.php" class="filters">
        <div>
            <label for="student-search">Student ID or Name</label>
            <input id="student-search" name="q"
                   value="<?= e($query) ?>"
                   placeholder="Search students">
        </div>
        <div style="align-self:end">
            <button class="btn" type="submit">Search</button>
        </div>
    </form>

    <?php if ($query !== ''): ?>
    <div class="table-wrap" style="margin-top:18px">
        <table data-as-ui-ready="true" data-ashford-enhanced="true">
            <thead>
                <tr><th>Student ID</th><th>Student Name</th><th>Action</th></tr>
            </thead>
            <tbody>
            <?php foreach ($students as $student): ?>
                <tr>
                    <td><?= e((string)$student['user_ID']) ?></td>
                    <td><?= e($student['first_Name'].' '.$student['last_Name']) ?></td>
                    <td>
                        <a href="degree-audit.php?student_id=<?= (int)$student['user_ID'] ?>">
                            View Degree Audit
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$students): ?>
                <tr><td colspan="3">No students found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<?php if ($selectedStudent): ?>
<section style="margin:16px 0;padding:18px;border:1px solid #d5dfeb;border-radius:10px;background:#fff">
    <!-- ASHFORD_DIRECT_HOLD_CONTROLS -->
<style>
.admin-audit-page form:has(input[value="degree_audit"]) select,
.admin-audit-page form:has(input[value="degree_audit"]) input[type="date"],
.admin-audit-page form:has(input[value="degree_audit"]) button {
    height: 40px;
    min-height: 40px;
    box-sizing: border-box;
    border-radius: 7px;
}

.admin-audit-page form:has(input[value="degree_audit"]) select {
    min-width: 220px;
    padding: 0 12px;
    background: #fff;
    border: 1px solid #a9bdd4;
}

.admin-audit-page form:has(input[value="degree_audit"]) label {
    display: block;
    margin-bottom: 6px;
    font-size: 13px;
    font-weight: 600;
}
</style>


<?php
$holdAdminProfile = one(
    $pdo,
    'SELECT security_Level FROM Admin WHERE user_ID = ?',
    [(int)$_SESSION['user_id']]
);

$canManageAuditHolds =
    ($holdAdminProfile['security_Level'] ?? '') === 'Full-Access'
    && !is_read_only();

$availableAuditHolds = $pdo->query(
    'SELECT hold_ID, hold_Type FROM Hold ORDER BY hold_Type'
)->fetchAll(PDO::FETCH_ASSOC);

$activeAuditHoldIDs = array_map(
    'intval',
    array_column($adminDegreeAuditHolds, 'hold_ID')
);
?>

<?php if ($adminDegreeAuditHolds): ?>
        <h3 style="margin:0 0 8px;color:#a32626">🔒 Account Restricted — Active Holds</h3>
        <p>This student has <?= count($adminDegreeAuditHolds) ?> active hold(s).</p>
        <?php foreach ($adminDegreeAuditHolds as $hold): ?>
            <div style="padding:9px 0;border-top:1px solid #e5e7eb">
                <strong><?= e(match ((int)$hold['hold_ID']) {
                    1 => 'Financial Hold',
                    2 => 'Academic Hold',
                    3 => 'Health Hold',
                    4 => 'Administrative Hold',
                    default => $hold['hold_Type']
                }) ?></strong>
                <?php if (!empty($hold['hold_Reason'])): ?>
                    <p><?= e($hold['hold_Reason']) ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <p style="margin-top:12px">Registration is restricted while applicable holds remain active. Degree Audit remains viewable by Admins.</p>


    <?php else: ?>
        <h3 style="margin:0;color:#16703b">✓ Account Clear — No Active Holds</h3>
    <?php endif; ?>

<?php if ($canManageAuditHolds): ?>

<div style="margin-top:14px;padding:14px;
            background:#edf4fc;border-radius:8px">

    <form method="post"
          action="<?= e(url('admin/users.php')) ?>"
          style="display:flex;gap:12px;align-items:end;flex-wrap:wrap"
          >

        <?= csrf_field() ?>

        <input type="hidden" name="action" value="add_hold">
        <input type="hidden" name="return_to" value="degree_audit">
        <input type="hidden" name="student_id"
               value="<?= (int)$selectedStudent['user_ID'] ?>">
        <input type="hidden" name="semester"
               value="<?= (int)$studentAuditSemesterID ?>">

        <div>
            <label>Hold Type</label>
            <select name="hold_id" required>
                <option value="">Select hold type</option>

                <?php foreach ($availableAuditHolds as $holdOption): ?>
                    <?php if (in_array(
                        (int)$holdOption['hold_ID'],
                        $activeAuditHoldIDs,
                        true
                    )) continue; ?>

                    <option value="<?= (int)$holdOption['hold_ID'] ?>">
                        <?= e($holdOption['hold_Type']) ?>
                    </option>

                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>Hold Date</label>
            <input type="date" name="hold_date"
                   value="<?= e(date('Y-m-d')) ?>" required>
        </div>

        <button class="btn" type="submit">Place Hold</button>

    </form>

    <?php foreach ($adminDegreeAuditHolds as $activeHold): ?>

        <form method="post"
              action="<?= e(url('admin/users.php')) ?>"
              style="display:flex;align-items:center;
                     justify-content:space-between;
                     gap:12px;margin-top:12px"
              >

            <?= csrf_field() ?>

            <input type="hidden" name="action" value="remove_hold">
            <input type="hidden" name="return_to" value="degree_audit">
            <input type="hidden" name="student_id"
                   value="<?= (int)$selectedStudent['user_ID'] ?>">
            <input type="hidden" name="semester"
                   value="<?= (int)$studentAuditSemesterID ?>">
            <input type="hidden" name="hold_id"
                   value="<?= (int)$activeHold['hold_ID'] ?>">

            <strong><?= e($activeHold['hold_Type']) ?></strong>

            <button class="btn danger small" type="submit">
                Remove Hold
            </button>

        </form>

    <?php endforeach; ?>

</div>

<?php endif; ?>

</section>
<?php endif; ?>

<?php if ($selectedStudent): ?>


<!-- ASHFORD_SHARED_ADMIN_AUDIT -->

<div style="display:flex;justify-content:space-between;
            align-items:center;gap:12px;flex-wrap:wrap">
<div style="margin-bottom:12px">
    <a class="btn small light"
       href="enrollments.php"
       onclick="return ashfordAdminBack()">
        &larr; Back
    </a>
</div>

<script>
function ashfordAdminBack() {
    if (!document.referrer) return true;

    try {
        const previous = new URL(document.referrer);
        const current = new URL(window.location.href);

        if (
            previous.origin === current.origin &&
            previous.pathname.includes('/admin/') &&
            previous.href !== current.href &&
            !previous.pathname.includes('/actions/') &&
            window.history.length > 1
        ) {
            window.location.assign(previous.href);
            return false;
        }
    } catch (error) {}

    return true;
}
</script><div style="display:flex;gap:8px;flex-wrap:wrap">
    <a class="btn small light"
       href="enrollments.php?student_search=<?= (int)$selectedStudent['user_ID'] ?>&amp;semester=<?= (int)$studentAuditSemesterID ?>">
        Enrollment
    </a>

    <a class="btn small light"
       href="attendance-history.php?student_id=<?= (int)$selectedStudent['user_ID'] ?>&amp;semester=<?= (int)$studentAuditSemesterID ?>">
        Attendance History
    </a>
</div>
</div>

<?php
// Render the same Degree Audit used by Student and Faculty.
// Preserve the selected student when changing semesters.

ob_start();

require __DIR__ . '/../../student/partials/degree_audit_view.php';

$adminSharedAuditHTML = ob_get_clean();

$adminSharedAuditHTML = str_replace(
    '<form class="da-picker" method="get" action="degree-audit.php">',
    '<form class="da-picker" method="get" action="degree-audit.php">'
    . '<input type="hidden" name="student_id" value="'
    . (int)$selectedStudent['user_ID']
    . '">',
    $adminSharedAuditHTML
);

$adminSharedAuditHTML = str_replace(
    'Track your program requirements and completed coursework.',
    'Student program requirements and completed coursework.',
    $adminSharedAuditHTML
);

echo $adminSharedAuditHTML;
?>


<?php if (!empty($studentAcademicProgram['needs_review']) || ($adminAdvisorDiagnostic && !$adminAdvisorDiagnostic['matches_student_department']) || !empty($adminAcademicProgramSources['missing_undergraduate_subtype'])): ?>
<details class="admin-audit-review">
    <summary>Academic Record Review</summary>
    <div class="admin-audit-diagnostic" aria-labelledby="program-data-review-title">
    <h3 id="program-data-review-title">Academic Data Diagnostic Details</h3>
    <?php if (!empty($studentAcademicProgram['needs_review'])): ?>
    <p><strong>Program review status:</strong> <?= e((string) $studentAcademicProgram['resolution_status']) ?></p>
    <p><?= e((string) ($studentAcademicProgram['review_message'] ?? 'Program data needs review.')) ?></p>
    <p><strong>Stored Student.major_ID:</strong>
        <?= e((string) ($adminAcademicProgramSources['stored_major_ID'] ?? 'Not recorded')) ?>
        — <?= e((string) ($adminAcademicProgramSources['stored_major_Name'] ?? 'No valid Major record')) ?>
    </p>
    <p><strong>Graduate_Student.Program:</strong> <?= e((string) ($adminAcademicProgramSources['graduate_Program'] ?? 'Not applicable')) ?></p>
    <?php if ($studentAcademicProgram['audit_major_rows']): ?>
        <p><strong>Major records considered by the audit:</strong></p>
        <ul><?php foreach ($studentAcademicProgram['audit_major_rows'] as $major): ?>
            <li><?= e((string) $major['major_ID']) ?> — <?= e((string) $major['major_Name']) ?><?= !empty($major['primary']) ? ' (primary field)' : '' ?></li>
        <?php endforeach; ?></ul>
    <?php endif; ?>
    <p><strong>Minor records:</strong> <?= e($minorName) ?></p>
    <?php endif; ?>
    <?php if (!empty($adminAcademicProgramSources['missing_undergraduate_subtype'])): ?>
        <p><strong>Undergraduate subtype:</strong> No Undergraduate row is recorded. Department and Full-Time/Part-Time subtype were not inferred or changed.</p>
    <?php endif; ?>
    <?php if ($adminAdvisorDiagnostic): ?>
        <p><strong>Advisor:</strong> <?= e($adminAdvisorName) ?> (<?= e($adminAdvisorDiagnostic['faculty_Type']) ?>)</p>
        <p><strong>Advisor department affiliations:</strong> <?= e($adminAdvisorDiagnostic['departments'] ? implode(', ', $adminAdvisorDiagnostic['departments']) : 'None recorded') ?></p>
        <?php if (!$adminAdvisorDiagnostic['matches_student_department']): ?><p><strong>Advisor department review:</strong> No affiliation matches the student’s recorded program department.</p><?php endif; ?>
    <?php endif; ?>
    <p>No records are changed by this diagnostic.</p>
    </div>
</details>
<?php endif; ?>



<?php foreach ($semesterRecords as $semester): ?>
    <?php
        $sid = (int)$semester['id'];
        $totals = $semesterTotals[$sid] ?? ['points'=>0,'credits'=>0];
        $semesterGpa = $totals['credits'] > 0
            ? number_format($totals['points'] / $totals['credits'], 2)
            : 'N/A';
    ?>

    <section class="card">
        <div class="admin-audit-term-heading">
            <div>
                <h2><?= e($semester['name']) ?></h2>
                <?php $enrollmentStatus = $semesterEnrollmentStatuses[$sid] ?? null; ?>
                <p class="muted">Semester ID: <?= $sid ?> · Enrollment: <?= e($enrollmentStatus['status'] ?? 'Not Enrolled') ?> · <?= number_format((int) ($enrollmentStatus['registered_credits'] ?? 0)) ?> credits</p>
            </div>
        </div>

        <div class="table-wrap">
            <table data-as-ui-ready="true" data-ashford-enhanced="true">
                <thead>
                    <tr>
                        <th>CRN</th>
                        <th>Course Section</th>
                        <th>Course Name</th>
                        <th>Credits</th>
                        <th>Grade</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($semester['courses'] as $course): ?>
                    <tr>
                        <td><?= e((string)$course['CRN']) ?></td>
                        <td>
                            <?= e(($course['course_Code'] ?: $course['course_Name'])
                                .'-'.str_pad((string)$course['section_No'], 2, '0', STR_PAD_LEFT)) ?>
                        </td>
                        <td><?= e($course['course_Name']) ?></td>
                        <td><?= e((string)$course['course_Credits']) ?></td>
                        <td><?= e($course['Grade'] ?? 'Not Graded') ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$semester['courses']): ?>
                    <tr>
                        <td colspan="5">No course sections recorded for this semester.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4">Semester GPA</th>
                        <th><?= e($semesterGpa) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

<?php endforeach; ?>

<?php elseif ($studentID > 0): ?>
<section class="card"><p>Student not found.</p></section>
<?php endif; ?>

</div>
\n
<!-- ASHFORD_HOLD_MODAL -->

<style>
#ashfordHoldModal {
    width: min(480px, 90vw);
    padding: 0;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: white;
    color: #172b45;
    box-shadow: 0 18px 60px #0003;
}

#ashfordHoldModal::backdrop {
    background: rgba(15, 30, 50, .48);
}

.ahm-header {
    background: #173456;
    color: white;
    padding: 16px 20px;
    font-size: 18px;
    font-weight: 700;
}

.ahm-body {
    padding: 20px;
    line-height: 1.6;
}

.ahm-details {
    background: #edf4fc;
    padding: 14px;
    border-radius: 6px;
    margin: 14px 0;
}

.ahm-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    padding: 14px 20px;
    border-top: 1px solid #dbe3ed;
}

#ahmConfirm {
    background: #20568c;
    color: white;
}

#ahmConfirm.ahm-remove {
    background: #b42318;
}
</style>

<dialog id="ashfordHoldModal"
        aria-labelledby="ahmTitle">

    <div class="ahm-header" id="ahmTitle">
        Confirm Hold Placement
    </div>

    <div class="ahm-body">
        <strong id="ahmMessage"></strong>

        <div class="ahm-details">
            <div><strong>Student ID:</strong>
                <span id="ahmStudent"></span>
            </div>

            <div><strong>Hold Type:</strong>
                <span id="ahmType"></span>
            </div>

            <div id="ahmDateRow">
                <strong>Effective Date:</strong>
                <span id="ahmDate"></span>
            </div>
        </div>

        <p id="ahmNotice"></p>
    </div>

    <div class="ahm-footer">
        <button type="button" class="btn light"
                id="ahmCancel" autofocus>Cancel</button>

        <button type="button" class="btn"
                id="ahmConfirm">Confirm Hold</button>
    </div>

</dialog>

<script>
(function () {
    const modal = document.getElementById('ashfordHoldModal');
    const confirmBtn = document.getElementById('ahmConfirm');

    let pendingForm = null;
    let approvedForm = null;

    document.addEventListener('submit', function (event) {
        const form = event.target;

        if (!form.matches(
            'form:has(input[name="return_to"][value="degree_audit"])'
        )) return;

        const action = form.querySelector('[name="action"]')?.value;

        if (!['add_hold', 'remove_hold'].includes(action)) return;

        if (approvedForm === form) {
            approvedForm = null;
            return;
        }

        event.preventDefault();

        pendingForm = form;

        const removing = action === 'remove_hold';
        const select = form.querySelector('select[name="hold_id"]');

        const holdType = select
            ? select.options[select.selectedIndex].text
            : form.querySelector('strong')?.textContent || 'Selected hold';

        document.getElementById('ahmTitle').textContent =
            removing ? 'Confirm Hold Removal' : 'Confirm Hold Placement';

        document.getElementById('ahmMessage').textContent =
            removing
                ? 'Remove this hold from the student account?'
                : 'Place this hold on the student account?';

        document.getElementById('ahmStudent').textContent =
            form.querySelector('[name="student_id"]').value;

        document.getElementById('ahmType').textContent = holdType;

        document.getElementById('ahmDateRow').hidden = removing;

        document.getElementById('ahmDate').textContent =
            form.querySelector('[name="hold_date"]')?.value || '';

        document.getElementById('ahmNotice').textContent =
            removing
                ? 'Restrictions associated with this hold will be lifted.'
                : 'Applicable restrictions will take effect on the student account.';

        confirmBtn.textContent =
            removing ? 'Remove Hold' : 'Confirm Hold';

        confirmBtn.classList.toggle('ahm-remove', removing);

        modal.showModal();
    });

    document.getElementById('ahmCancel').addEventListener('click', () => {
        modal.close();
    });

    modal.addEventListener('close', () => {
        pendingForm = null;
    });

    confirmBtn.addEventListener('click', () => {
        if (!pendingForm) return;

        const form = pendingForm;
        approvedForm = form;

        modal.close();

        form.requestSubmit();

        approvedForm = null;
    });
})();
</script>
