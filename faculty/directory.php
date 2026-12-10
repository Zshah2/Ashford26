<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/helpers.php';

require_role(['Faculty']);

$search = trim((string) filter_input(INPUT_GET, 'q'));
$department = filter_input(INPUT_GET, 'dept', FILTER_VALIDATE_INT) ?: 0;
$selectedFacultyID = filter_input(INPUT_GET, 'faculty_id', FILTER_VALIDATE_INT) ?: 0;
$departments = all_rows($pdo, 'SELECT dept_ID, dept_Name FROM Department ORDER BY dept_Name');
$faculty = all_rows($pdo, "
    SELECT CONCAT_WS(' ', u.first_Name, u.last_Name) AS full_name, l.user_Email,
        (SELECT GROUP_CONCAT(DISTINCT d.dept_Name ORDER BY d.dept_Name SEPARATOR ', ')
         FROM Faculty_Department fd JOIN Department d ON d.dept_ID = fd.dept_ID
         WHERE fd.faculty_ID = f.faculty_ID) AS departments
    FROM Faculty f
    JOIN User u ON u.user_ID = f.faculty_ID AND u.user_Type = 'Faculty'
    JOIN Login l ON l.user_ID = f.faculty_ID AND l.user_Type = 'Faculty'
    WHERE (? = 0 OR f.faculty_ID = ?)
      AND (? = '' OR LOCATE(LOWER(?), LOWER(CONCAT_WS(' ', u.first_Name, u.last_Name))) > 0)
      AND (? = 0 OR EXISTS (
          SELECT 1 FROM Faculty_Department fd WHERE fd.faculty_ID = f.faculty_ID AND fd.dept_ID = ?
      ))
    ORDER BY u.last_Name, u.first_Name, f.faculty_ID
", [$selectedFacultyID, $selectedFacultyID, $search, $search, $department, $department]);

page_start('Faculty Directory', 'Faculty', 'directory.php');
?>
<style>
.faculty-directory form { display:flex; flex-wrap:wrap; align-items:end; gap:1rem; margin-bottom:1rem; }
.faculty-directory label { display:grid; gap:.35rem; }
.faculty-directory .directory-table { overflow-x:auto; }
.faculty-directory table { width:100%; border-collapse:collapse; text-align:left; }
.faculty-directory th, .faculty-directory td { padding:.75rem; border-bottom:1px solid #dbe3ef; }
</style>
<section class="card faculty-directory" aria-label="Faculty Directory">
    <form method="get">
        <label>Faculty name
            <input type="search" name="q" value="<?= e($search) ?>">
        </label>
        <label>Department
            <select name="dept">
                <option value="0">All departments</option>
                <?php foreach ($departments as $option): ?>
                    <option value="<?= (int) $option['dept_ID'] ?>"
                        <?= $department === (int) $option['dept_ID'] ? 'selected' : '' ?>>
                        <?= e($option['dept_Name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="btn" type="submit">Search</button>
        <a href="directory.php">Clear</a>
    </form>

    <?php if (!$faculty): ?>
        <p>No faculty match your search.</p>
    <?php else: ?>
        <div class="directory-table">
            <table>
                <thead><tr>
                    <th scope="col">Faculty name</th>
                    <th scope="col">Department</th>
                    <th scope="col">University email</th>
                </tr></thead>
                <tbody>
                    <?php foreach ($faculty as $member): ?>
                        <?php $email = trim((string) $member['user_Email']); ?>
                        <tr>
                            <td><?= e($member['full_name']) ?></td>
                            <td><?= e($member['departments'] ?? 'Unassigned') ?></td>
                            <td>
                                <?php if (filter_var($email, FILTER_VALIDATE_EMAIL) &&
                                    str_ends_with(strtolower($email), '@ashford.edu')): ?>
                                    <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a>
                                <?php else: ?>
                                    Unavailable
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php page_end(); ?>