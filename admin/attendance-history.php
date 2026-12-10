<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/admin_security.php';

require_role(['Admin']);

$studentID = (int)filter_input(
    INPUT_GET, 'student_id', FILTER_VALIDATE_INT
);

$semesterID = (int)filter_input(
    INPUT_GET, 'semester', FILTER_VALIDATE_INT
);

$crn = (int)filter_input(
    INPUT_GET, 'crn', FILTER_VALIDATE_INT
);

$student = one($pdo, "
    SELECT st.student_ID,
           CONCAT_WS(' ',u.first_Name,u.middle_Name,u.last_Name) AS student_Name
    FROM Student st
    JOIN User u ON u.user_ID=st.student_ID
    WHERE st.student_ID=?
", [$studentID]);

if (!$student) {
    http_response_code(404);
    page_start('Attendance History', 'Admin', 'enrollments.php');
    echo '<p>Student not found.</p>';
    page_end();
    exit;
}

$terms = semester_sort_order($pdo,
    "semester_Name IN ('Fall 2026','Spring 2027')"
);

$validTerms = array_map(
    static fn($r)=>(int)$r['semester_ID'], $terms
);

if (!in_array($semesterID,$validTerms,true)) {
    $semesterID = $validTerms[0] ?? 0;

    foreach ($terms as $term) {
        if ($term['semester_Name']==='Fall 2026') {
            $semesterID=(int)$term['semester_ID'];
        }
    }
}

$courses = all_rows($pdo, "
    SELECT DISTINCT cs.CRN,c.course_ID,c.course_Name
    FROM Course_Section cs
    JOIN Course c ON c.course_ID=cs.course_ID
    WHERE cs.semester_ID=?
    AND (
        EXISTS (
            SELECT 1 FROM Enrollment en
            WHERE en.student_ID=?
            AND en.CRN=cs.CRN
            AND en.semester_ID=cs.semester_ID
        )
        OR EXISTS (
            SELECT 1 FROM Attendance a
            WHERE a.student_ID=? AND a.CRN=cs.CRN
        )
    )
    ORDER BY c.course_ID,cs.CRN
", [$semesterID,$studentID,$studentID]);

$validCRNs = array_map(
    static fn($r)=>(int)$r['CRN'], $courses
);

if (!in_array($crn,$validCRNs,true)) {
    $crn=0;
}

$sql = "
    SELECT a.CRN,c.course_ID,c.course_Name,
           a.attendance_Date,a.Present_Absent
    FROM Attendance a
    JOIN Course_Section cs ON cs.CRN=a.CRN
    JOIN Course c ON c.course_ID=cs.course_ID
    WHERE a.student_ID=? AND cs.semester_ID=?
";

$params=[$studentID,$semesterID];

if ($crn>0) {
    $sql.=" AND a.CRN=?";
    $params[]=$crn;
}

$sql.=" ORDER BY c.course_ID,a.CRN,a.attendance_Date DESC";

$records=all_rows($pdo,$sql,$params);

$counts=[
    'Present'=>0,
    'Absent'=>0,
    'Late'=>0,
    'Excused'=>0
];

foreach ($records as $record) {
    $status=$record['Present_Absent'];

    if (isset($counts[$status])) {
        $counts[$status]++;
    }
}

page_start('Attendance History','Admin','enrollments.php');
?>

<style>
.ar-page{display:grid;gap:14px}
.ar-panel{background:#fff;border:1px solid #d5dfeb;
border-radius:9px;padding:15px}
.ar-header,.ar-nav,.ar-filters{
display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.ar-header{justify-content:space-between}
.ar-header h2{margin:0}
.ar-nav a{color:#145da5;text-decoration:none;font-weight:650}
.ar-nav .current{border-bottom:2px solid #145da5;padding-bottom:5px}
.ar-filters label{display:block;font-size:12px;font-weight:650}
.ar-filters select{height:36px;border:1px solid #cbd5e1;
border-radius:5px;padding:5px 10px;max-width:100%}
.ar-summary{display:flex;gap:24px;flex-wrap:wrap;font-size:14px}
.ar-table{width:100%;border-collapse:collapse}
.ar-table th,.ar-table td{padding:8px 10px;
border-bottom:1px solid #e2e8f0;text-align:left;font-size:13px}
.ar-table th{background:#eaf0f8;color:#17365f}
.ar-table th::before,.ar-table th::after{display:none!important}
.ar-present{color:#16703b;font-weight:650}
.ar-absent{color:#b42318;font-weight:650}
.ar-late{color:#a16207;font-weight:650}
.ar-excused{color:#145da5;font-weight:650}
</style>

<div class="ar-page">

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
</script>


<section class="ar-panel">
    <div class="ar-header">
        <div>
            <h2><?= e($student['student_Name']) ?></h2>
            <p>Student ID: <?= $studentID ?></p>
        </div>

        <a class="btn light"
           href="enrollments.php?semester=<?= $semesterID ?>&amp;student_search=<?= $studentID ?>">
            Back to Enrollment
        </a>
    </div>

    <nav class="ar-nav">
        <a href="degree-audit.php?student_id=<?= $studentID ?>&amp;semester=<?= $semesterID ?>">
            Degree Audit
        </a>

        <a class="current" aria-current="page"
           href="attendance-history.php?student_id=<?= $studentID ?>&amp;semester=<?= $semesterID ?>">
            Attendance History
        </a>
    </nav>
</section>

<section class="ar-panel">
    <form method="get" class="ar-filters">
        <input type="hidden" name="student_id"
               value="<?= $studentID ?>">

        <div>
            <label for="ar-semester">Semester</label>
            <select id="ar-semester" name="semester"
                    onchange="this.form.elements.crn.value='0';this.form.submit()">

                <?php foreach ($terms as $term): ?>
                    <option value="<?= (int)$term['semester_ID'] ?>"
                        <?= (int)$term['semester_ID']===$semesterID?'selected':'' ?>>
                        <?= e($term['semester_Name']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div>
            <label for="ar-course">Course Section</label>
            <select id="ar-course" name="crn"
                    onchange="this.form.submit()">

                <option value="0">All registered courses</option>

                <?php foreach ($courses as $course): ?>
                    <option value="<?= (int)$course['CRN'] ?>"
                        <?= (int)$course['CRN']===$crn?'selected':'' ?>>

                        <?= e($course['CRN'].' — '.$course['course_ID'].' — '.$course['course_Name']) ?>

                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <noscript>
            <button class="btn" type="submit">View</button>
        </noscript>
    </form>
</section>

<section class="ar-panel">
    <h3>Attendance Summary</h3>

    <div class="ar-summary">
        <?php foreach ($counts as $label=>$count): ?>
            <span class="ar-<?= strtolower($label) ?>">
                <?= e($label) ?>: <?= $count ?>
            </span>
        <?php endforeach; ?>

        <strong>Total Records: <?= count($records) ?></strong>
    </div>
</section>

<section class="ar-panel">
    <h3>Attendance History</h3>

    <div style="overflow-x:auto">
        <table class="ar-table"
               data-as-ui-ready="1"
               data-ashford-enhanced="1">
            <thead>
                <tr>
                    <th>CRN</th>
                    <th>Course ID</th>
                    <th>Course Name</th>
                    <th>Attendance Date</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($records as $record): ?>
                <tr>
                    <td><?= (int)$record['CRN'] ?></td>
                    <td><?= e($record['course_ID']) ?></td>
                    <td><?= e($record['course_Name']) ?></td>
                    <td>
                        <?= e(date('l, M j, Y',
                            strtotime($record['attendance_Date']))) ?>
                    </td>
                    <td class="ar-<?= e(strtolower($record['Present_Absent'])) ?>">
                        <?= e($record['Present_Absent']) ?>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$records): ?>
                <tr>
                    <td colspan="5">
                        No attendance records for this selection.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

</div>

<?php page_end(); ?>
