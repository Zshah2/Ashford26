-- Requires a verified full database backup before application.
-- Configures only the approved Fall 2026 attendance calendar. Spring 2027 is
-- intentionally left unchanged and unverified.

ALTER TABLE Semester
    ADD COLUMN last_instructional_day DATE NULL AFTER semester_End;

ALTER TABLE Semester_No_Class_Period
    ADD COLUMN allows_makeup TINYINT(1) NOT NULL DEFAULT 0 AFTER reason;

CREATE TABLE Course_Section_Makeup_Session (
    CRN INT NOT NULL,
    session_Date DATE NOT NULL,
    start_Time TIME NOT NULL,
    end_Time TIME NOT NULL,
    reason VARCHAR(255) NOT NULL,
    created_By_User_ID INT NULL,
    created_At TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (CRN, session_Date),
    CONSTRAINT fk_makeup_session_section FOREIGN KEY (CRN)
        REFERENCES Course_Section (CRN) ON DELETE CASCADE,
    CONSTRAINT fk_makeup_session_creator FOREIGN KEY (created_By_User_ID)
        REFERENCES User (user_ID) ON DELETE SET NULL,
    CONSTRAINT chk_makeup_session_time CHECK (end_Time > start_Time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE Semester
   SET semester_Start = '2026-08-24',
       semester_End = '2026-12-16',
       last_instructional_day = '2026-12-07',
       attendance_calendar_confirmed = 0
 WHERE semester_Name = 'Fall 2026';

INSERT INTO Semester_No_Class_Period (semester_ID, period_Start, period_End, reason, allows_makeup)
SELECT s.semester_ID, x.period_Start, x.period_End, x.reason, x.allows_makeup
  FROM Semester s
  JOIN (
      SELECT DATE('2026-09-07') period_Start, DATE('2026-09-07') period_End, 'Labor Day' reason, 0 allows_makeup
      UNION ALL SELECT DATE('2026-10-12'), DATE('2026-10-13'), 'Fall Break', 0
      UNION ALL SELECT DATE('2026-11-25'), DATE('2026-11-28'), 'Thanksgiving Recess', 0
      UNION ALL SELECT DATE('2026-12-08'), DATE('2026-12-09'), 'Study/make-up days; regular attendance closed', 1
      UNION ALL SELECT DATE('2026-12-10'), DATE('2026-12-16'), 'Final examination period; regular attendance closed', 0
  ) x
 WHERE s.semester_Name = 'Fall 2026'
   AND NOT EXISTS (
       SELECT 1 FROM Semester_No_Class_Period n
        WHERE n.semester_ID = s.semester_ID
          AND n.period_Start = x.period_Start AND n.period_End = x.period_End
   );

UPDATE Semester_No_Class_Period n
JOIN Semester s ON s.semester_ID = n.semester_ID
   SET n.reason = CASE
       WHEN n.period_Start = '2026-09-07' AND n.period_End = '2026-09-07' THEN 'Labor Day'
       WHEN n.period_Start = '2026-10-12' AND n.period_End = '2026-10-13' THEN 'Fall Break'
       WHEN n.period_Start = '2026-11-25' AND n.period_End = '2026-11-28' THEN 'Thanksgiving Recess'
       WHEN n.period_Start = '2026-12-08' AND n.period_End = '2026-12-09' THEN 'Study/make-up days; regular attendance closed'
       WHEN n.period_Start = '2026-12-10' AND n.period_End = '2026-12-16' THEN 'Final examination period; regular attendance closed'
       ELSE n.reason END,
       n.allows_makeup = IF(n.period_Start = '2026-12-08' AND n.period_End = '2026-12-09', 1, 0)
 WHERE s.semester_Name = 'Fall 2026'
   AND ((n.period_Start = '2026-09-07' AND n.period_End = '2026-09-07')
     OR (n.period_Start = '2026-10-12' AND n.period_End = '2026-10-13')
     OR (n.period_Start = '2026-11-25' AND n.period_End = '2026-11-28')
     OR (n.period_Start = '2026-12-08' AND n.period_End = '2026-12-09')
     OR (n.period_Start = '2026-12-10' AND n.period_End = '2026-12-16'));

-- Confirm the calendar only if the approved bounds and all five exclusions
-- are present, with Dec 3 explicitly remaining an instructional date.
UPDATE Semester s
   SET s.attendance_calendar_confirmed = 1
 WHERE s.semester_Name = 'Fall 2026'
   AND s.semester_Start = '2026-08-24'
   AND s.semester_End = '2026-12-16'
   AND s.last_instructional_day = '2026-12-07'
   AND (SELECT COUNT(*) FROM Semester_No_Class_Period n WHERE n.semester_ID = s.semester_ID
         AND ((n.period_Start = '2026-09-07' AND n.period_End = '2026-09-07')
           OR (n.period_Start = '2026-10-12' AND n.period_End = '2026-10-13')
           OR (n.period_Start = '2026-11-25' AND n.period_End = '2026-11-28')
           OR (n.period_Start = '2026-12-08' AND n.period_End = '2026-12-09' AND n.allows_makeup = 1)
           OR (n.period_Start = '2026-12-10' AND n.period_End = '2026-12-16'))) = 5
   AND NOT EXISTS (SELECT 1 FROM Semester_No_Class_Period n
                    WHERE n.semester_ID = s.semester_ID
                      AND '2026-12-03' BETWEEN n.period_Start AND n.period_End);

DROP TRIGGER IF EXISTS trg_attendance_current_day;
DROP TRIGGER IF EXISTS trg_attendance_update_current_session;

DELIMITER $$
CREATE TRIGGER trg_attendance_current_day
BEFORE INSERT ON Attendance
FOR EACH ROW
BEGIN
    DECLARE local_now DATETIME;
    DECLARE utc_now DATETIME;
    DECLARE dst_start_utc DATETIME;
    DECLARE dst_end_utc DATETIME;
    DECLARE semester_start DATE;
    DECLARE semester_end DATE;
    DECLARE last_instructional_day DATE;
    DECLARE calendar_confirmed TINYINT;
    DECLARE section_cancelled TINYINT;
    DECLARE slot_one INT;
    DECLARE slot_two INT;
    DECLARE class_start TIME;
    DECLARE class_end TIME;
    DECLARE closure_count INT DEFAULT 0;
    DECLARE closure_allows_makeup TINYINT DEFAULT 0;
    DECLARE makeup_start TIME;
    DECLARE makeup_end TIME;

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

    SELECT s.semester_Start, s.semester_End, s.last_instructional_day,
           s.attendance_calendar_confirmed, cs.is_Cancelled, cs.time_Slot_ID, cs.time_Slot_ID_2
      INTO semester_start, semester_end, last_instructional_day,
           calendar_confirmed, section_cancelled, slot_one, slot_two
      FROM Course_Section cs JOIN Semester s ON s.semester_ID = cs.semester_ID
     WHERE cs.CRN = NEW.CRN;

    IF section_cancelled <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance cannot be recorded for a cancelled section.';
    END IF;
    IF semester_start IS NULL OR semester_end IS NULL OR last_instructional_day IS NULL OR calendar_confirmed <> 1
       OR NEW.attendance_Date < semester_start OR NEW.attendance_Date > semester_end THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance calendar is not verified or date is outside the semester.';
    END IF;

    SELECT COUNT(*), COALESCE(MAX(n.allows_makeup), 0)
      INTO closure_count, closure_allows_makeup
      FROM Semester_No_Class_Period n JOIN Course_Section cs ON cs.semester_ID = n.semester_ID
     WHERE cs.CRN = NEW.CRN AND NEW.attendance_Date BETWEEN n.period_Start AND n.period_End;
    SELECT ms.start_Time, ms.end_Time INTO makeup_start, makeup_end
      FROM Course_Section_Makeup_Session ms WHERE ms.CRN = NEW.CRN AND ms.session_Date = NEW.attendance_Date;
    IF closure_count > 0 AND (closure_allows_makeup <> 1 OR makeup_start IS NULL OR makeup_end IS NULL) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance is unavailable during this academic closure.';
    END IF;
    IF NEW.attendance_Date > last_instructional_day AND makeup_start IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Regular attendance has ended for this semester.';
    END IF;

    IF makeup_start IS NOT NULL THEN
        SET class_start = makeup_start;
        SET class_end = makeup_end;
    ELSE
        SELECT MIN(p.start_Time), MAX(p.end_Time) INTO class_start, class_end
          FROM Time_Slot_Day tsd JOIN Day d ON d.day_ID = tsd.day_ID
          JOIN Time_Slot_Period tsp ON tsp.time_Slot_ID = tsd.time_Slot_ID
          JOIN Period p ON p.period_ID = tsp.period_ID
         WHERE tsd.time_Slot_ID IN (slot_one, slot_two)
           AND d.day_Of_Week = DAYNAME(NEW.attendance_Date);
    END IF;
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
    DECLARE utc_now DATETIME;
    DECLARE dst_start_utc DATETIME;
    DECLARE dst_end_utc DATETIME;
    DECLARE semester_start DATE;
    DECLARE semester_end DATE;
    DECLARE last_instructional_day DATE;
    DECLARE calendar_confirmed TINYINT;
    DECLARE section_cancelled TINYINT;
    DECLARE slot_one INT;
    DECLARE slot_two INT;
    DECLARE class_start TIME;
    DECLARE class_end TIME;
    DECLARE closure_count INT DEFAULT 0;
    DECLARE closure_allows_makeup TINYINT DEFAULT 0;
    DECLARE makeup_start TIME;
    DECLARE makeup_end TIME;

    IF NEW.attendance_Date <> OLD.attendance_Date OR NEW.CRN <> OLD.CRN OR NEW.student_ID <> OLD.student_ID THEN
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

    SELECT s.semester_Start, s.semester_End, s.last_instructional_day,
           s.attendance_calendar_confirmed, cs.is_Cancelled, cs.time_Slot_ID, cs.time_Slot_ID_2
      INTO semester_start, semester_end, last_instructional_day,
           calendar_confirmed, section_cancelled, slot_one, slot_two
      FROM Course_Section cs JOIN Semester s ON s.semester_ID = cs.semester_ID
     WHERE cs.CRN = NEW.CRN;
    IF section_cancelled <> 0 OR semester_start IS NULL OR semester_end IS NULL OR last_instructional_day IS NULL
       OR calendar_confirmed <> 1 OR NEW.attendance_Date < semester_start OR NEW.attendance_Date > semester_end THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance calendar or section is not eligible.';
    END IF;
    SELECT COUNT(*), COALESCE(MAX(n.allows_makeup), 0)
      INTO closure_count, closure_allows_makeup
      FROM Semester_No_Class_Period n JOIN Course_Section cs ON cs.semester_ID = n.semester_ID
     WHERE cs.CRN = NEW.CRN AND NEW.attendance_Date BETWEEN n.period_Start AND n.period_End;
    SELECT ms.start_Time, ms.end_Time INTO makeup_start, makeup_end
      FROM Course_Section_Makeup_Session ms WHERE ms.CRN = NEW.CRN AND ms.session_Date = NEW.attendance_Date;
    IF closure_count > 0 AND (closure_allows_makeup <> 1 OR makeup_start IS NULL OR makeup_end IS NULL) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance is unavailable during this academic closure.';
    END IF;
    IF NEW.attendance_Date > last_instructional_day AND makeup_start IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Regular attendance has ended for this semester.';
    END IF;

    IF makeup_start IS NOT NULL THEN
        SET class_start = makeup_start;
        SET class_end = makeup_end;
    ELSE
        SELECT MIN(p.start_Time), MAX(p.end_Time) INTO class_start, class_end
          FROM Time_Slot_Day tsd JOIN Day d ON d.day_ID = tsd.day_ID
          JOIN Time_Slot_Period tsp ON tsp.time_Slot_ID = tsd.time_Slot_ID
          JOIN Period p ON p.period_ID = tsp.period_ID
         WHERE tsd.time_Slot_ID IN (slot_one, slot_two)
           AND d.day_Of_Week = DAYNAME(NEW.attendance_Date);
    END IF;
    IF class_start IS NULL OR class_end IS NULL OR TIME(local_now) < class_start OR TIME(local_now) >= class_end THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance updates are only available during scheduled class time.';
    END IF;
END$$
DELIMITER ;
