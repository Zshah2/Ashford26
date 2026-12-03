-- Preserve enrollment and grade snapshots when a section is cancelled.
-- Deliberately has no foreign keys: these records outlive the active roster.
CREATE TABLE IF NOT EXISTS Cancelled_Enrollment_Archive (
    student_ID INT NOT NULL,
    CRN INT NOT NULL,
    semester_ID INT NOT NULL,
    course_ID VARCHAR(10) NOT NULL,
    course_Credits INT NOT NULL,
    enrollment_Grade VARCHAR(5) NULL,
    enrollment_Midterm_Grade VARCHAR(5) NULL,
    midterm_Submitted_At DATETIME NULL,
    midterm_Grade VARCHAR(2) NULL,
    midterm_is_Published TINYINT(1) NULL,
    midterm_graded_By INT NULL,
    final_Grade VARCHAR(2) NULL,
    final_is_Published TINYINT(1) NULL,
    final_graded_By INT NULL,
    overall_Grade VARCHAR(2) NULL,
    overall_is_Published TINYINT(1) NULL,
    overall_graded_By INT NULL,
    archived_At TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cancellation_Reason VARCHAR(255) NOT NULL,
    cancelled_By_User_ID INT NULL,
    PRIMARY KEY (student_ID, CRN),
    KEY idx_cancelled_enrollment_crn (CRN),
    KEY idx_cancelled_enrollment_term (semester_ID, student_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
