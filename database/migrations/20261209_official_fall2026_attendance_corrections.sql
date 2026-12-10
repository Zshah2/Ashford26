-- Extend the existing faculty attendance correction queue to official Fall 2026 rows.
-- Existing requests are preserved and classified as Demo.
SET @attendance_correction_source_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'Archived_Demo_Attendance_Correction_Request'
      AND COLUMN_NAME = 'attendance_Source'
);
SET @attendance_correction_source_sql := IF(
    @attendance_correction_source_exists = 0,
    "ALTER TABLE Archived_Demo_Attendance_Correction_Request
       ADD COLUMN attendance_Source ENUM('Demo','Official') NOT NULL DEFAULT 'Demo'
       AFTER reason",
    'SELECT 1'
);
PREPARE attendance_correction_source_stmt FROM @attendance_correction_source_sql;
EXECUTE attendance_correction_source_stmt;
DEALLOCATE PREPARE attendance_correction_source_stmt;
