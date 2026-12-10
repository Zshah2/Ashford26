<?php
require_once __DIR__ . '/../internal_access_guard.php';
admin_block_direct_include(__FILE__);

$dashboardHolds = all_rows($pdo, "
    SELECT sh.student_ID, sh.hold_ID, sh.hold_Date,
           h.hold_Type,
           CONCAT_WS(' ', u.first_Name, u.last_Name) AS student_Name
    FROM Student_Hold sh
    JOIN Hold h ON h.hold_ID = sh.hold_ID
    JOIN User u ON u.user_ID = sh.student_ID
    ORDER BY sh.hold_Date DESC, sh.student_ID, sh.hold_ID
") ?? [];

$dashboardHoldAdmin = one(
    $pdo,
    'SELECT security_Level FROM Admin WHERE user_ID = ?',
    [(int)$_SESSION['user_id']]
);

$canRemoveDashboardHold =
    ($dashboardHoldAdmin['security_Level'] ?? '') === 'Full-Access'
    && !is_read_only();
?>

<section class="ao-card">

    <div class="ao-term">
        <h3>Active Student Holds</h3>
        <span class="ao-tag">
            <?= count($dashboardHolds) ?> Active
        </span>
    </div>

    <?php if (!$dashboardHolds): ?>

        <p style="color:#16703b;margin:8px 0">
            No Active Student Holds
        </p>

    <?php else: ?>

    <div class="table-wrap" style="overflow-x:auto">
        <table data-as-ui-ready="1"
               data-ashford-enhanced="1">

            <thead>
                <tr>
                    <th>Student ID</th>
                    <th>Student Name</th>
                    <th>Hold Type</th>
                    <th>Hold Date</th>
                    <?php if ($canRemoveDashboardHold): ?>
                        <th>Action</th>
                    <?php endif; ?>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($dashboardHolds as $hold): ?>

                <?php
                $auditURL = url(
                    'admin/degree-audit.php?student_id='
                    . (int)$hold['student_ID']
                    . '&semester=' . $dashboardSemesterID
                );
                ?>

                <tr>
                    <td>
                        <a href="<?= e($auditURL) ?>">
                            <?= (int)$hold['student_ID'] ?>
                        </a>
                    </td>

                    <td>
                        <a href="<?= e($auditURL) ?>">
                            <?= e($hold['student_Name']) ?>
                        </a>
                    </td>

                    <td><?= e($hold['hold_Type']) ?></td>

                    <td><?= e($hold['hold_Date']) ?></td>

                    <?php if ($canRemoveDashboardHold): ?>
                    <td>
                        <form method="post"
                              action="<?= e(url('admin/users.php')) ?>"
                              class="ao-hold-remove">

                            <?= csrf_field() ?>

                            <input type="hidden" name="action"
                                   value="remove_hold">

                            <input type="hidden" name="return_to"
                                   value="dashboard">

                            <input type="hidden" name="semester"
                                   value="<?= (int)$dashboardSemesterID ?>">

                            <input type="hidden" name="student_id"
                                   value="<?= (int)$hold['student_ID'] ?>">

                            <input type="hidden" name="hold_id"
                                   value="<?= (int)$hold['hold_ID'] ?>">

                            <button type="button"
                                    class="btn small light"
                                    style="color:#b42318"
                                    data-student="<?= e($hold['student_Name']) ?>"
                                    data-hold="<?= e($hold['hold_Type']) ?>"
                                    onclick="openOverviewHoldModal(this)">
                                Remove Hold
                            </button>

                        </form>
                    </td>
                    <?php endif; ?>

                </tr>

            <?php endforeach; ?>
            </tbody>

        </table>
    </div>

    <?php endif; ?>

</section>

<dialog id="overviewHoldModal"
        aria-labelledby="overviewHoldTitle"
        style="width:min(440px,90vw);padding:0;
               border:1px solid #cbd5e1;border-radius:10px">

    <div id="overviewHoldTitle"
         style="background:#173456;color:white;
                padding:16px;font-weight:700">
        Confirm Hold Removal
    </div>

    <div style="padding:20px">
        <p>Remove the following hold?</p>

        <div style="background:#edf4fc;padding:12px;
                    border-radius:6px">
            <strong id="overviewHoldStudent"></strong>
            <p id="overviewHoldType"></p>
        </div>

        <div style="display:flex;justify-content:flex-end;
                    gap:10px;margin-top:18px">

            <button type="button" class="btn light"
                    onclick="document.getElementById('overviewHoldModal').close()">
                Cancel
            </button>

            <button type="button" class="btn"
                    style="background:#b42318;color:white"
                    onclick="confirmOverviewHoldRemoval()">
                Remove Hold
            </button>

        </div>
    </div>
</dialog>

<style>
#overviewHoldModal::backdrop {
    background:rgba(15,30,50,.48);
}
</style>

<script>
let overviewPendingHoldForm = null;

function openOverviewHoldModal(button) {
    overviewPendingHoldForm = button.closest('form');

    document.getElementById('overviewHoldStudent').textContent =
        button.dataset.student;

    document.getElementById('overviewHoldType').textContent =
        button.dataset.hold;

    document.getElementById('overviewHoldModal').showModal();
}

function confirmOverviewHoldRemoval() {
    if (!overviewPendingHoldForm) return;

    const form = overviewPendingHoldForm;
    overviewPendingHoldForm = null;

    document.getElementById('overviewHoldModal').close();

    form.requestSubmit();
}

document.getElementById('overviewHoldModal')
    .addEventListener('close', function () {
        overviewPendingHoldForm = null;
    });
</script>
