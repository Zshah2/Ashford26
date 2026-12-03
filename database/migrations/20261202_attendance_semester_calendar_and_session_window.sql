-- Prerequisite: take and verify a full database backup before applying this
-- migration in each environment. It adds calendar structure only; it does not
-- alter Semester dates or existing Attendance / Attendance_Submission rows.
-- Calendar values remain NULL/unconfirmed until sourced from the approved
-- academic calendar. Attendance writes fail closed while unconfirmed.

ALTER TABLE Semester
    ADD COLUMN semester_End DATE NULL AFTER semester_Start,
    ADD COLUMN attendance_calendar_confirmed TINYINT(1) NOT NULL DEFAULT 0 AFTER semester_End;

CREATE TABLE Semester_No_Class_Period (
    no_Class_Period_ID INT NOT NULL AUTO_INCREMENT,
    semester_ID INT NOT NULL,
    period_Start DATE NOT NULL,
    period_End DATE NOT NULL,
    reason VARCHAR(255) NOT NULL,
    created_At TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (no_Class_Period_ID),
    KEY idx_no_class_period_semester_dates (semester_ID, period_Start, period_End),
    CONSTRAINT fk_no_class_period_semester FOREIGN KEY (semester_ID)
        REFERENCES Semester (semester_ID) ON DELETE CASCADE,
    CONSTRAINT chk_no_class_period_dates CHECK (period_End >= period_Start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Replace the old CURDATE()-based trigger, which depended on the DB host's
-- timezone and did not enforce the scheduled session or semester calendar.
DROP TRIGGER IF EXISTS trg_attendance_current_day;
DROP TRIGGER IF EXISTS trg_attendance_update_current_session;

DELIMITER $$
CREATE TRIGGER trg_attendance_current_day
BEFORE INSERT ON Attendance
FOR EACH ROW
BEGIN
    DECLARE local_now DATETIME;
    DECLARE semester_start DATE;
    DECLARE semester_end DATE;
    DECLARE calendar_confirmed TINYINT;
    DECLARE section_cancelled TINYINT;
    DECLARE slot_one INT;
    DECLARE slot_two INT;
    DECLARE class_start TIME;
    DECLARE class_end TIME;
    DECLARE closure_count INT DEFAULT 0;
    DECLARE utc_now DATETIME;
    DECLARE dst_start_utc DATETIME;
    DECLARE dst_end_utc DATETIME;

    -- New York DST boundaries (current US rule): second Sunday in March at
    -- 07:00 UTC through first Sunday in November at 06:00 UTC. This avoids
    -- dependence on MySQL timezone tables, which may be absent on AWS.
    SET utc_now = UTC_TIMESTAMP();
    SET dst_start_utc = TIMESTAMPADD(HOUR, 7, TIMESTAMPADD(DAY,
        MOD(8 - DAYOFWEEK(DATE(CONCAT(YEAR(utc_now), '-03-01'))), 7) + 7,
        DATE(CONCAT(YEAR(utc_now), '-03-01'))));
    SET dst_end_utc = TIMESTAMPADD(HOUR, 6, TIMESTAMPADD(DAY,
        MOD(8 - DAYOFWEEK(DATE(CONCAT(YEAR(utc_now), '-11-01'))), 7),
        DATE(CONCAT(YEAR(utc_now), '-11-01'))));
    SET local_now = TIMESTAMPADD(HOUR, IF(utc_now >= dst_start_utc AND utc_now < dst_end_utc, -4, -5), utc_now);
    IF NEW.attendance_Date <> DATE(local_now) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance can only be recorded today.';
    END IF;
    IF NEW.Present_Absent NOT IN ('Present', 'Absent', 'Late') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'New attendance must be Present, Absent, or Late.';
    END IF;

    SELECT s.semester_Start, s.semester_End, s.attendance_calendar_confirmed,
           cs.is_Cancelled, cs.time_Slot_ID, cs.time_Slot_ID_2
      INTO semester_start, semester_end, calendar_confirmed,
           section_cancelled, slot_one, slot_two
      FROM Course_Section cs
      JOIN Semester s ON s.semester_ID = cs.semester_ID
     WHERE cs.CRN = NEW.CRN;

    IF section_cancelled <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance cannot be recorded for a cancelled section.';
    END IF;
    IF semester_start IS NULL OR semester_end IS NULL OR calendar_confirmed <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance calendar is not verified.';
    END IF;
    IF NEW.attendance_Date < semester_start OR NEW.attendance_Date > semester_end THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance date is outside semester dates.';
    END IF;

    SELECT COUNT(*) INTO closure_count
      FROM Semester_No_Class_Period n
      JOIN Course_Section cs ON cs.semester_ID = n.semester_ID
     WHERE cs.CRN = NEW.CRN
       AND NEW.attendance_Date BETWEEN n.period_Start AND n.period_End;
    IF closure_count > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance is unavailable during a no-class period.';
    END IF;

    SELECT MIN(p.start_Time), MAX(p.end_Time)
      INTO class_start, class_end
      FROM Time_Slot_Day tsd
      JOIN Day d ON d.day_ID = tsd.day_ID
      JOIN Time_Slot_Period tsp ON tsp.time_Slot_ID = tsd.time_Slot_ID
      JOIN Period p ON p.period_ID = tsp.period_ID
     WHERE tsd.time_Slot_ID IN (slot_one, slot_two)
       AND d.day_Of_Week = DAYNAME(NEW.attendance_Date);
    IF class_start IS NULL OR class_end IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Section has no scheduled meeting on this date.';
    END IF;
    IF TIME(local_now) < class_start OR TIME(local_now) >= class_end THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance is only available during scheduled class time.';
    END IF;
END$$

CREATE TRIGGER trg_attendance_update_current_session
BEFORE UPDATE ON Attendance
FOR EACH ROW
BEGIN
    DECLARE local_now DATETIME;
    DECLARE semester_start DATE;
    DECLARE semester_end DATE;
    DECLARE calendar_confirmed TINYINT;
    DECLARE section_cancelled TINYINT;
    DECLARE slot_one INT;
    DECLARE slot_two INT;
    DECLARE class_start TIME;
    DECLARE class_end TIME;
    DECLARE closure_count INT DEFAULT 0;
    DECLARE utc_now DATETIME;
    DECLARE dst_start_utc DATETIME;
    DECLARE dst_end_utc DATETIME;

    IF NEW.attendance_Date <> OLD.attendance_Date OR NEW.CRN <> OLD.CRN
       OR NEW.student_ID <> OLD.student_ID THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance identity fields cannot be changed.';
    END IF;
    IF NEW.Present_Absent NOT IN ('Present', 'Absent', 'Late') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance updates must be Present, Absent, or Late.';
    END IF;
    SET utc_now = UTC_TIMESTAMP();
    SET dst_start_utc = TIMESTAMPADD(HOUR, 7, TIMESTAMPADD(DAY,
        MOD(8 - DAYOFWEEK(DATE(CONCAT(YEAR(utc_now), '-03-01'))), 7) + 7,
        DATE(CONCAT(YEAR(utc_now), '-03-01'))));
    SET dst_end_utc = TIMESTAMPADD(HOUR, 6, TIMESTAMPADD(DAY,
        MOD(8 - DAYOFWEEK(DATE(CONCAT(YEAR(utc_now), '-11-01'))), 7),
        DATE(CONCAT(YEAR(utc_now), '-11-01'))));
    SET local_now = TIMESTAMPADD(HOUR, IF(utc_now >= dst_start_utc AND utc_now < dst_end_utc, -4, -5), utc_now);
    IF NEW.attendance_Date <> DATE(local_now) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Past attendance is read-only.';
    END IF;
    SELECT s.semester_Start, s.semester_End, s.attendance_calendar_confirmed,
           cs.is_Cancelled, cs.time_Slot_ID, cs.time_Slot_ID_2
      INTO semester_start, semester_end, calendar_confirmed,
           section_cancelled, slot_one, slot_two
      FROM Course_Section cs
      JOIN Semester s ON s.semester_ID = cs.semester_ID
     WHERE cs.CRN = NEW.CRN;
    IF section_cancelled <> 0 OR semester_start IS NULL OR semester_end IS NULL OR calendar_confirmed <> 1
       OR NEW.attendance_Date < semester_start OR NEW.attendance_Date > semester_end THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance calendar or section is not eligible.';
    END IF;
    SELECT COUNT(*) INTO closure_count
      FROM Semester_No_Class_Period n
      JOIN Course_Section cs ON cs.semester_ID = n.semester_ID
     WHERE cs.CRN = NEW.CRN
       AND NEW.attendance_Date BETWEEN n.period_Start AND n.period_End;
    IF closure_count > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance is unavailable during a no-class period.';
    END IF;
    SELECT MIN(p.start_Time), MAX(p.end_Time)
      INTO class_start, class_end
      FROM Time_Slot_Day tsd
      JOIN Day d ON d.day_ID = tsd.day_ID
      JOIN Time_Slot_Period tsp ON tsp.time_Slot_ID = tsd.time_Slot_ID
      JOIN Period p ON p.period_ID = tsp.period_ID
     WHERE tsd.time_Slot_ID IN (slot_one, slot_two)
       AND d.day_Of_Week = DAYNAME(NEW.attendance_Date);
    IF class_start IS NULL OR class_end IS NULL
       OR TIME(local_now) < class_start OR TIME(local_now) >= class_end THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance updates are only available during scheduled class time.';
    END IF;
END$$
DELIMITER ;
