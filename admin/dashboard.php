<?php
declare(strict_types=1);
require_once '../config/database.php';
require_once '../includes/layout.php';
require_once '../includes/functions.php';
require_once '../includes/helpers.php';
require_once __DIR__ . '/dashboard_semester_stats_helper.php';
require_role(['Admin']);
require_once __DIR__ . '/../includes/admin_security.php';
$ashfordAdminLevel = ashford_admin_level($pdo, (int) $_SESSION['user_id']);

$dashboardTerms = semester_sort_order(
	$pdo,
	"semester_Name IN ('Fall 2026', 'Spring 2027')"
);
$dashboardSemesterID = filter_input(INPUT_GET, 'semester', FILTER_VALIDATE_INT);
$validDashboardSemesterIDs = array_map(static fn(array $row): int => (int)$row['semester_ID'], $dashboardTerms);
if ($dashboardSemesterID === null || $dashboardSemesterID === false || !in_array($dashboardSemesterID, $validDashboardSemesterIDs, true)) {
	$dashboardSemesterID = 0;
	foreach ($dashboardTerms as $dashboardTerm) {
		if ($dashboardTerm['semester_Name'] === 'Fall 2026') {
			$dashboardSemesterID = (int)$dashboardTerm['semester_ID'];
			break;
		}
	}
	if ($dashboardSemesterID === 0) $dashboardSemesterID = $validDashboardSemesterIDs[0] ?? 0;
}
$term = $dashboardSemesterID > 0
	? one($pdo, 'SELECT semester_ID, semester_Name FROM Semester WHERE semester_ID = ?', [$dashboardSemesterID])
	: null;
$semesterOverviewStats = $term
	? dashboard_semester_overview_stats($pdo, (int) $term['semester_ID'])
	: [
		'sections' => ['active' => 0, 'cancelled' => 0],
		'students' => ['full_time' => 0, 'part_time' => 0],
		'faculty' => ['full_time' => 0, 'part_time' => 0],
	];
$recentSections = $term ? all_rows($pdo, '
    SELECT cs.CRN, c.course_ID, c.course_Name, cs.section_No, cs.is_Cancelled, s.semester_Name,
           cs.available_Seats, COALESCE((
               SELECT COUNT(*) FROM Enrollment en WHERE en.CRN = cs.CRN
               AND en.semester_ID = cs.semester_ID
           ), 0) AS display_enrolled
    FROM Course_Section cs
    JOIN Course c ON c.course_ID = cs.course_ID
    JOIN Semester s ON s.semester_ID = cs.semester_ID
    WHERE cs.semester_ID = ?
    ORDER BY cs.CRN DESC LIMIT 5
', [(int) $term['semester_ID']]) ?? [] : [];
page_start('University Overview', 'Admin', 'dashboard.php');
?>
<style>
.ao-wrap{display:grid;gap:16px;max-width:1200px}
.ao-header{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:-14px}
.ao-muted{color:#536783;margin:4px 0}
.ao-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.ao-stat{display:flex;align-items:center;gap:15px;min-width:0;min-height:108px;padding:17px 18px;border:1px solid #dce5f0;border-radius:13px;background:#fff;box-shadow:0 2px 8px rgba(21,42,71,.04);box-sizing:border-box}
.ao-stat-icon{display:flex;flex:0 0 54px;align-items:center;justify-content:center;width:54px;height:54px;border-radius:12px;background:#e8f1fc;color:#0758a5}
.ao-stat-icon svg{display:block;width:28px;height:28px}
.ao-stat-copy{display:flex;flex-direction:column;min-width:0;gap:3px}
.ao-stat-label{color:#3e5879;font-size:14px;font-weight:600;line-height:1.3}
.ao-stat strong{color:#112f60;font-size:30px;line-height:1.1;font-weight:750;font-variant-numeric:tabular-nums}
.ao-card{background:#fff;border:1px solid #e0e4e9;border-radius:10px;padding:18px}
.ao-card h3{margin:0 0 12px}.ao-card table{width:100%;border-collapse:collapse}
.ao-card th,.ao-card td{padding:10px;border-bottom:1px solid #edf0f3;text-align:left}
.ao-card th{color:#475467;font-size:13px}.ao-card tr:last-child td{border-bottom:0}
.ao-term{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
.ao-tag{display:inline-block;padding:4px 9px;border:1px solid #d0d5dd;border-radius:20px;font-size:12px}
.ao-link{font-size:14px;text-decoration:underline}
.ao-overview-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0 18px;margin:12px 0 0;padding:0}
.ao-overview-metric{display:flex;align-items:baseline;justify-content:space-between;gap:12px;min-width:0;padding:9px 2px;border-top:1px solid #edf0f3}
.ao-overview-metric dt{color:#536783;font-size:13px;line-height:1.35}
.ao-overview-metric dd{margin:0;color:#112f60;font-size:18px;font-weight:750;line-height:1.2;font-variant-numeric:tabular-nums}
.ao-overview-state{min-height:1em;color:#536783;font-size:12px}
.ao-overview-state[data-state="error"]{color:#a12b2b}
.ao-overview-stats[aria-busy="true"] .ao-overview-metric dd{opacity:.65}
@media(max-width:1050px){.ao-summary{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:760px){.ao-overview-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.ao-summary{grid-template-columns:1fr}.ao-stat{min-height:88px;padding:14px}.ao-stat-icon{width:48px;height:48px;flex-basis:48px}.ao-card{padding:12px}.ao-overview-metrics{grid-template-columns:1fr}}
</style>

<style id="ashford-compact-admin-overview">
.ao-wrap {
    max-width:none;
    gap:14px;
}
.ao-header {
    margin-top:0;
    padding:4px 0;
}
.ao-semester-filter {
    display:flex;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
}
.ao-semester-filter label {
    font-size:14px;
    font-weight:650;
    color:#112f60;
}
.ao-semester-filter select {
    min-width:170px;
    height:36px;
    padding:5px 10px;
    border:1px solid #cbd5e1;
    border-radius:6px;
    background:white;
    font-size:14px;
}
.ao-card {
    padding:15px;
}
.ao-card th,
.ao-card td {
    padding:7px 9px;
    font-size:13px;
}
.ao-card h3 {
    margin:0 0 10px;
}
.ao-card th::before,
.ao-card th::after {
    display:none!important;
}
.ao-card td:first-child {
    white-space:nowrap;
}
</style>

<div class="ao-wrap">

<header class="ao-header">
    <form method="get" action="dashboard.php"
          class="ao-semester-filter">

        <label for="dashboard-semester">
            Semester
        </label>

        <select id="dashboard-semester"
                name="semester"
                onchange="this.form.submit()">

            <?php foreach ($dashboardTerms as $dashboardTerm): ?>
                <option
                    value="<?= (int)$dashboardTerm['semester_ID'] ?>"
                    <?= $dashboardSemesterID === (int)$dashboardTerm['semester_ID'] ? 'selected' : '' ?>>
                    <?= e($dashboardTerm['semester_Name']) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <noscript>
            <button type="submit" class="btn small">View</button>
        </noscript>

        <a class="ao-link"
           href="<?= e(app_base_path() . '/admin/master-schedule.php?semester=' . $dashboardSemesterID) ?>">
            View Master Schedule
        </a>
    </form>

    <span class="ao-tag">
        <?= e('Security Level ' . $ashfordAdminLevel . ' — ' . ashford_admin_level_name($ashfordAdminLevel)) ?>
    </span>
</header>


  <?php require __DIR__ . '/partials/dashboard_approvals.php'; ?>
  <?php require __DIR__ . '/partials/dashboard_attendance_corrections.php'; ?>
  <?php require __DIR__ . '/partials/dashboard_holds.php'; ?>


  <section class="ao-card">
    <div class="ao-term"><h3>Course Sections — <?= e((string) ($term['semester_Name'] ?? 'No semester selected')) ?></h3>
      <a class="ao-link" href="<?= e(app_base_path() . '/admin/sections.php?semester=' . $dashboardSemesterID) ?>">View All Sections</a></div>
    <div class="table-wrap" style="overflow-x:auto"><table data-as-ui-ready="1" data-ashford-enhanced="1">
      <thead><tr><th>CRN</th><th>Course ID</th><th>Course Name</th><th>Section</th><th>Semester</th><th>Actual Enrollment</th><th>Seats Remaining</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (!$recentSections): ?><tr><td colspan="8">No sections available.</td></tr>
      <?php else: foreach ($recentSections as $section): ?>
        <tr><td>
        <a href="<?= e(url('admin/sections.php?semester='
            . $dashboardSemesterID
            . '&search=' . (int)$section['CRN'])) ?>">
            <?= (int)$section['CRN'] ?>
        </a>
    </td>
        <td>
        <button type="button"
                class="ao-course-link"
                data-course-prereq="<?= e($section['course_ID']) ?>">
            <?= e($section['course_ID']) ?>
        </button>
    </td>
    <td>
        <button type="button"
                class="ao-course-link"
                data-course-prereq="<?= e($section['course_ID']) ?>">
            <?= e($section['course_Name']) ?>
        </button>
    </td>
        <td><?= e(str_pad((string)$section['section_No'], 2, '0', STR_PAD_LEFT)) ?></td>
        <td><?= e((string)$section['semester_Name']) ?></td>
        <td>
        <a href="<?= e(url('admin/sections.php?semester='
            . $dashboardSemesterID
            . '&search=' . (int)$section['CRN'])) ?>">
            <?= (int)$section['display_enrolled'] ?>
        </a>
    </td>
        <td><?= e((int)$section['available_Seats']) ?></td>
        <td><?= e((int)$section['is_Cancelled'] === 1 ? 'Cancelled' : 'Active') ?></td></tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table></div>
  </section>
</div>


<!-- ASHFORD_OVERVIEW_COURSE_LINKS -->

<style>
.ao-course-link {
    border:0;
    background:none;
    padding:0;
    color:#20568c;
    font:inherit;
    text-align:left;
    text-decoration:underline;
    cursor:pointer;
}

#ashford-course-prereq-dialog {
    width:min(680px,90vw);
    max-height:80vh;
    overflow:auto;
    padding:24px;
    border:1px solid #cbd5e1;
    border-radius:10px;
    color:#173456;
    background:white;
}

#ashford-course-prereq-dialog::backdrop {
    background:rgba(15,30,50,.48);
}

.ash-prereq-close {
    float:right;
    padding:8px 14px;
    border:1px solid #cbd5e1;
    border-radius:6px;
    background:#edf4fc;
    cursor:pointer;
}

.ash-prereq-meta {
    color:#536783;
    font-size:13px;
}
</style>
<dialog id="ashford-course-prereq-dialog" class="ash-prereq-dialog" aria-labelledby="ashford-prereq-heading">
  <button type="button" class="ash-prereq-close" data-close-prereq>Close</button>
  <h2 id="ashford-prereq-heading">Course information</h2>
  <div id="ashford-prereq-body" role="status">Loading...</div>
</dialog>
<script>
(function () {
  const dialog = document.getElementById('ashford-course-prereq-dialog');
  const heading = document.getElementById('ashford-prereq-heading');
  const body = document.getElementById('ashford-prereq-body');
  const close = dialog.querySelector('[data-close-prereq]');
  let activeRequest = null;
  function add(tag, parent, content, className) {
    const el = document.createElement(tag);
    if (content !== undefined) el.textContent = String(content);
    if (className) el.className = className;
    parent.appendChild(el);
    return el;
  }
  document.addEventListener('click', async function (event) {
    const button = event.target.closest('button[data-course-prereq]');
    if (!button) return;
    const courseId = button.getAttribute('data-course-prereq');
    if (activeRequest) activeRequest.abort();
    activeRequest = new AbortController();
    heading.textContent = courseId;
    body.replaceChildren();
    add('p', body, 'Loading course details...');
    if (!dialog.open) dialog.showModal();
    try {
      const response = await fetch('course-prerequisites.php?course_ID=' + encodeURIComponent(courseId), {
        credentials: 'same-origin',
        headers: {'Accept': 'application/json'},
        signal: activeRequest.signal
      });
      const data = await response.json();

      if (response.status === 404) {
        if (!dialog.open || heading.textContent !== courseId) return;
        body.replaceChildren();
        heading.textContent = courseId + ' — Course information unavailable';
        add('p', body, 'This historical course ID is not in the current course catalog. Prerequisites cannot be verified.');
        return;
      }

      if (!response.ok) {
        throw new Error(data.error || 'Unable to load course details');
      }

      if (!data.course) {
        throw new Error('Course information unavailable');
      }
      if (!dialog.open || heading.textContent !== courseId) return;
      body.replaceChildren();
      heading.textContent = data.course.course_ID + ' — ' + data.course.course_Name;
      add('p', body, data.course.course_Type + ' · ' + data.course.course_Credits + ' credits', 'ash-prereq-meta');
      if (data.course.course_DSC) add('p', body, data.course.course_DSC);
      add('h3', body, 'Prerequisites (' + data.prerequisites.length + ')');
      if (!data.prerequisites.length) {
        add('p', body, 'No prerequisites required.');
      } else {
        const list = add('ol', body);
        data.prerequisites.forEach(function (p) {
          const li = add('li', list);
          add('strong', li, p.course_ID + ' — ' + p.course_Name);
          add('div', li, p.course_Type + ' · Minimum grade: ' + p.min_Grade_Req + ' or higher');
        });
        add('p', body, 'See Course Management for prerequisite group rules.', 'ash-prereq-meta');
      }
    } catch (error) {
      if (error.name !== 'AbortError') {
        body.replaceChildren();
        add('p', body, error.message || 'Could not load prerequisites.');
      }
    }
  });
  close.addEventListener('click', function () { dialog.close(); });
  dialog.addEventListener('close', function () { if (activeRequest) activeRequest.abort(); });
})();
</script>
<?php page_end(); ?>
