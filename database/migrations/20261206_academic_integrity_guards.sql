USE ashford_university_v2;

CREATE TABLE IF NOT EXISTS Academic_Advisor_Department_Alias (
    major_ID INT NOT NULL,
    dept_ID INT NOT NULL,
    source_File VARCHAR(255) NOT NULL,
    source_Row INT NOT NULL,
    authorization_Basis VARCHAR(255) NOT NULL,
    PRIMARY KEY (major_ID, dept_ID),
    CONSTRAINT fk_advisor_program_department_major
        FOREIGN KEY (major_ID) REFERENCES Major(major_ID),
    CONSTRAINT fk_advisor_program_department_department
        FOREIGN KEY (dept_ID) REFERENCES Department(dept_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO Academic_Advisor_Department_Alias
    (major_ID, dept_ID, source_File, source_Row, authorization_Basis)
VALUES
    (28, 7, 'integration/Phase3A_Preparation/department_major_mapping_review.csv',
     13, 'User-authorized Social Sciences program mapping to Sociology, B.A.; advisor department remains Social Sciences')
ON DUPLICATE KEY UPDATE
    source_File = VALUES(source_File),
    source_Row = VALUES(source_Row),
    authorization_Basis = VALUES(authorization_Basis);

DROP TRIGGER IF EXISTS trg_advisor_full_time_capacity_insert;
DROP TRIGGER IF EXISTS trg_advisor_full_time_capacity_update;
DROP TRIGGER IF EXISTS trg_course_section_operational_assignment_insert;
DROP TRIGGER IF EXISTS trg_course_section_operational_assignment_update;
DROP TRIGGER IF EXISTS trg_student_year_course_level;
DROP TRIGGER IF EXISTS trg_enrollment_eligibility_insert;
DROP TRIGGER IF EXISTS trg_enrollment_eligibility_update;
DROP PROCEDURE IF EXISTS validate_fall_course_section_assignment;
DROP PROCEDURE IF EXISTS validate_enrollment_eligibility;
DROP VIEW IF EXISTS v_student_official_grade_points;
DROP FUNCTION IF EXISTS academic_grade_points;

DELIMITER $$

CREATE FUNCTION academic_grade_points(p_grade VARCHAR(5))
RETURNS DECIMAL(3,1)
DETERMINISTIC
NO SQL
BEGIN
    RETURN CASE UPPER(TRIM(COALESCE(p_grade, '')))
        WHEN 'A' THEN 4.0
        WHEN 'A-' THEN 3.7
        WHEN 'B+' THEN 3.3
        WHEN 'B' THEN 3.0
        WHEN 'B-' THEN 2.7
        WHEN 'C+' THEN 2.3
        WHEN 'C' THEN 2.0
        WHEN 'C-' THEN 1.7
        WHEN 'D+' THEN 1.3
        WHEN 'D' THEN 1.0
        WHEN 'F' THEN 0.0
        ELSE NULL
    END;
END$$

CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY INVOKER VIEW v_student_official_grade_points AS
    SELECT sh.student_ID, sh.course_ID, sh.CRN, sh.Grade, sh.semester_ID,
           s.semester_Name, s.semester_Start,
           academic_grade_points(sh.Grade) AS grade_points
    FROM Student_History sh
    JOIN Semester s ON s.semester_ID = sh.semester_ID
    WHERE NOT EXISTS (
        SELECT 1
        FROM Overall_Grade og
        WHERE og.student_ID = sh.student_ID
          AND og.CRN = sh.CRN
          AND og.is_Published = 1
    )
    UNION ALL
    SELECT og.student_ID, cs.course_ID, og.CRN, og.overall_Grade AS Grade,
           cs.semester_ID, s.semester_Name, s.semester_Start,
           academic_grade_points(og.overall_Grade) AS grade_points
    FROM Overall_Grade og
    JOIN Course_Section cs ON cs.CRN = og.CRN
    JOIN Semester s ON s.semester_ID = cs.semester_ID
    WHERE og.is_Published = 1
      AND og.overall_Grade IS NOT NULL
    UNION ALL
    SELECT tc.student_ID, tc.course_ID, NULL AS CRN, tc.transfer_Grade AS Grade,
           s.semester_ID, s.semester_Name, s.semester_Start,
           academic_grade_points(tc.transfer_Grade) AS grade_points
    FROM Student_Transfer_Credit tc
    JOIN Semester s ON s.semester_Name = tc.source_Term
    WHERE tc.is_Approved = 1$$

CREATE PROCEDURE validate_enrollment_eligibility(
    IN p_student_ID INT,
    IN p_CRN INT,
    IN p_semester_ID INT,
    IN p_excluded_CRN INT
)
check_fall_2026: BEGIN
    DECLARE v_student_type VARCHAR(20);
    DECLARE v_student_year INT;
    DECLARE v_undergraduate_type VARCHAR(20);
    DECLARE v_course_ID VARCHAR(10);
    DECLARE v_course_type VARCHAR(20);
    DECLARE v_course_level TINYINT;
    DECLARE v_course_credits INT;
    DECLARE v_section_semester INT;
    DECLARE v_section_cancelled TINYINT;
    DECLARE v_max_credits INT;
    DECLARE v_existing_credits INT;
    DECLARE v_semester_name VARCHAR(50);
    DECLARE v_locked_student_ID INT;
    DECLARE v_prerequisite_failure TINYINT DEFAULT 0;

    SET v_semester_name = (
        SELECT semester_Name FROM Semester WHERE semester_ID = p_semester_ID LIMIT 1
    );
    IF v_semester_name <> 'Fall 2026' THEN
        LEAVE check_fall_2026;
    END IF;

    SELECT student_ID INTO v_locked_student_ID
    FROM Student WHERE student_ID = p_student_ID
    FOR UPDATE;
    SET v_student_type = (
        SELECT student_Type FROM Student WHERE student_ID = p_student_ID LIMIT 1
    );
    SET v_student_year = (
        SELECT student_Year FROM Student WHERE student_ID = p_student_ID LIMIT 1
    );
    SET v_course_ID = (
        SELECT course_ID FROM Course_Section WHERE CRN = p_CRN LIMIT 1
    );
    SET v_section_semester = (
        SELECT semester_ID FROM Course_Section WHERE CRN = p_CRN LIMIT 1
    );
    SET v_section_cancelled = (
        SELECT is_Cancelled FROM Course_Section WHERE CRN = p_CRN LIMIT 1
    );
    SET v_course_type = (
        SELECT course_Type FROM Course WHERE course_ID = v_course_ID LIMIT 1
    );
    SET v_course_level = (
        SELECT course_level FROM Course WHERE course_ID = v_course_ID LIMIT 1
    );
    SET v_course_credits = (
        SELECT course_Credits FROM Course WHERE course_ID = v_course_ID LIMIT 1
    );

    IF v_student_type IS NULL OR v_course_ID IS NULL
       OR v_section_semester IS NULL OR v_section_semester <> p_semester_ID THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Enrollment student, section, and semester must match existing records.';
    END IF;
    IF v_section_cancelled <> 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Students cannot enroll in a cancelled section.';
    END IF;
    IF v_student_type = 'Undergraduate' AND v_course_type = 'Graduate' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Undergraduate students cannot register for graduate courses.';
    END IF;
    IF v_student_type = 'Graduate' AND v_course_type = 'Undergraduate' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Graduate students cannot register for undergraduate courses.';
    END IF;
    IF v_student_type = 'Undergraduate' AND v_student_year < v_course_level THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Student year insufficient for this course level.';
    END IF;

    SELECT
        EXISTS (
            SELECT 1
            FROM Course_Prerequisite_Group pg
            JOIN Course_Prerequisite_Group_Member pm ON pm.group_ID = pg.group_ID
            WHERE pg.course_ID = v_course_ID
              AND (
                (pg.group_Operator = 'AND' AND NOT EXISTS (
                    SELECT 1
                    FROM v_student_official_grade_points g
                    JOIN Semester target ON target.semester_ID = p_semester_ID
                    WHERE g.student_ID = p_student_ID
                      AND g.course_ID = pm.prerequisite_course_ID
                      AND g.grade_points >= COALESCE(academic_grade_points(pm.min_Grade_Req), 99)
                      AND (
                        CASE
                          WHEN TRIM(g.semester_Name) REGEXP '^(Spring|Fall) [0-9][0-9][0-9][0-9]$'
                           AND TRIM(target.semester_Name) REGEXP '^(Spring|Fall) [0-9][0-9][0-9][0-9]$'
                          THEN
                            (CAST(SUBSTRING_INDEX(TRIM(g.semester_Name), ' ', -1) AS UNSIGNED) * 2)
                              + IF(LOWER(SUBSTRING_INDEX(TRIM(g.semester_Name), ' ', 1)) = 'fall', 1, 0)
                            <
                            (CAST(SUBSTRING_INDEX(TRIM(target.semester_Name), ' ', -1) AS UNSIGNED) * 2)
                              + IF(LOWER(SUBSTRING_INDEX(TRIM(target.semester_Name), ' ', 1)) = 'fall', 1, 0)
                          ELSE g.semester_Start IS NOT NULL
                               AND target.semester_Start IS NOT NULL
                               AND g.semester_Start < target.semester_Start
                        END
                      )
                ))
                OR
                (pg.group_Operator = 'OR' AND NOT EXISTS (
                    SELECT 1
                    FROM Course_Prerequisite_Group_Member pm_or
                    JOIN v_student_official_grade_points g
                      ON g.course_ID = pm_or.prerequisite_course_ID
                     AND g.student_ID = p_student_ID
                     AND g.grade_points >= COALESCE(academic_grade_points(pm_or.min_Grade_Req), 99)
                    JOIN Semester target ON target.semester_ID = p_semester_ID
                    WHERE pm_or.group_ID = pg.group_ID
                      AND (
                        CASE
                          WHEN TRIM(g.semester_Name) REGEXP '^(Spring|Fall) [0-9][0-9][0-9][0-9]$'
                           AND TRIM(target.semester_Name) REGEXP '^(Spring|Fall) [0-9][0-9][0-9][0-9]$'
                          THEN
                            (CAST(SUBSTRING_INDEX(TRIM(g.semester_Name), ' ', -1) AS UNSIGNED) * 2)
                              + IF(LOWER(SUBSTRING_INDEX(TRIM(g.semester_Name), ' ', 1)) = 'fall', 1, 0)
                            <
                            (CAST(SUBSTRING_INDEX(TRIM(target.semester_Name), ' ', -1) AS UNSIGNED) * 2)
                              + IF(LOWER(SUBSTRING_INDEX(TRIM(target.semester_Name), ' ', 1)) = 'fall', 1, 0)
                          ELSE g.semester_Start IS NOT NULL
                               AND target.semester_Start IS NOT NULL
                               AND g.semester_Start < target.semester_Start
                        END
                      )
                ))
              )
        )
        OR EXISTS (
            SELECT 1
            FROM Course_Prerequisite p
            WHERE p.course_ID = v_course_ID
              AND NOT EXISTS (
                  SELECT 1
                  FROM Course_Prerequisite_Group pg
                  JOIN Course_Prerequisite_Group_Member pm
                    ON pm.group_ID = pg.group_ID
                   AND pm.prerequisite_course_ID = p.prerequisite_course_ID
                  WHERE pg.course_ID = p.course_ID
              )
              AND NOT EXISTS (
                  SELECT 1
                  FROM v_student_official_grade_points g
                  JOIN Semester target ON target.semester_ID = p_semester_ID
                  WHERE g.student_ID = p_student_ID
                    AND g.course_ID = p.prerequisite_course_ID
                    AND g.grade_points >= COALESCE(academic_grade_points(p.min_Grade_Req), 99)
                    AND (
                      CASE
                        WHEN TRIM(g.semester_Name) REGEXP '^(Spring|Fall) [0-9][0-9][0-9][0-9]$'
                         AND TRIM(target.semester_Name) REGEXP '^(Spring|Fall) [0-9][0-9][0-9][0-9]$'
                        THEN
                          (CAST(SUBSTRING_INDEX(TRIM(g.semester_Name), ' ', -1) AS UNSIGNED) * 2)
                            + IF(LOWER(SUBSTRING_INDEX(TRIM(g.semester_Name), ' ', 1)) = 'fall', 1, 0)
                          <
                          (CAST(SUBSTRING_INDEX(TRIM(target.semester_Name), ' ', -1) AS UNSIGNED) * 2)
                            + IF(LOWER(SUBSTRING_INDEX(TRIM(target.semester_Name), ' ', 1)) = 'fall', 1, 0)
                        ELSE g.semester_Start IS NOT NULL
                             AND target.semester_Start IS NOT NULL
                             AND g.semester_Start < target.semester_Start
                      END
                    )
              )
        )
    INTO v_prerequisite_failure;

    IF v_prerequisite_failure = 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Required prerequisite or minimum grade has not been met.';
    END IF;

    IF v_student_type = 'Undergraduate' THEN
        SET v_undergraduate_type = (
            SELECT undergraduate_student_Type
            FROM Undergraduate
            WHERE student_ID = p_student_ID
            LIMIT 1
        );
        IF v_undergraduate_type = 'Full-Time' THEN
            SET v_max_credits = (
                SELECT max_Credits FROM Full_Time_Undergraduate
                WHERE student_ID = p_student_ID LIMIT 1
            );
        ELSEIF v_undergraduate_type = 'Part-Time' THEN
            SET v_max_credits = (
                SELECT max_Credits FROM Part_Time_Undergraduate
                WHERE student_ID = p_student_ID LIMIT 1
            );
        ELSE
            SET v_max_credits = NULL;
        END IF;

        IF v_max_credits IS NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Undergraduate subtype and credit limit must be recorded before enrollment.';
        END IF;

        SELECT COALESCE(SUM(c.course_Credits), 0) INTO v_existing_credits
        FROM Enrollment e
        JOIN Course_Section cs ON cs.CRN = e.CRN AND cs.semester_ID = e.semester_ID
        JOIN Course c ON c.course_ID = cs.course_ID
        WHERE e.student_ID = p_student_ID
          AND e.semester_ID = p_semester_ID
          AND cs.is_Cancelled = 0
          AND e.CRN <> p_CRN
          AND (p_excluded_CRN IS NULL OR e.CRN <> p_excluded_CRN);

        IF v_existing_credits + v_course_credits > v_max_credits THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Enrollment would exceed the undergraduate semester credit limit.';
        END IF;
    END IF;
END$$

CREATE PROCEDURE validate_fall_course_section_assignment(
    IN p_CRN INT,
    IN p_course_ID VARCHAR(10),
    IN p_faculty_ID INT,
    IN p_semester_ID INT,
    IN p_time_Slot_ID INT,
    IN p_time_Slot_ID_2 INT,
    IN p_is_Cancelled TINYINT
)
BEGIN
    DECLARE v_semester_name VARCHAR(50);
    DECLARE v_course_type VARCHAR(20);
    DECLARE v_course_dept INT;
    DECLARE v_faculty_type VARCHAR(20);
    DECLARE v_teaching_level VARCHAR(20);
    DECLARE v_user_type VARCHAR(20);
    DECLARE v_user_active TINYINT;
    DECLARE v_dept_match INT DEFAULT 0;
    DECLARE v_limit INT;
    DECLARE v_current_load INT;
    DECLARE v_conflicts INT;

    SET v_semester_name = (
        SELECT semester_Name FROM Semester WHERE semester_ID = p_semester_ID LIMIT 1
    );
    IF v_semester_name = 'Fall 2026' AND p_is_Cancelled = 0 THEN
        SET v_course_type = (
            SELECT course_Type FROM Course WHERE course_ID = p_course_ID LIMIT 1
        );
        SET v_course_dept = (
            SELECT dept_ID FROM Course WHERE course_ID = p_course_ID LIMIT 1
        );
        SET v_faculty_type = (
            SELECT faculty_Type FROM Faculty WHERE faculty_ID = p_faculty_ID LIMIT 1 FOR UPDATE
        );
        SET v_teaching_level = (
            SELECT teaching_Level
            FROM Faculty_Operational_Teaching_Level
            WHERE faculty_ID = p_faculty_ID AND semester_ID = p_semester_ID
              AND is_Active = 1
            LIMIT 1
        );
        SET v_user_type = (
            SELECT user_Type FROM User WHERE user_ID = p_faculty_ID LIMIT 1
        );
        SET v_user_active = (
            SELECT is_active FROM User WHERE user_ID = p_faculty_ID LIMIT 1
        );
        SET v_dept_match = EXISTS (
            SELECT 1
            FROM Faculty_Operational_Affiliation o
            WHERE o.faculty_ID = p_faculty_ID
              AND o.semester_ID = p_semester_ID
              AND o.dept_ID = v_course_dept
              AND o.is_Active = 1
        );

        IF v_course_type IS NULL OR v_faculty_type IS NULL
           OR v_user_type <> 'Faculty' OR v_user_active <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Fall 2026 section must have an active faculty account and valid course.';
        END IF;
        IF v_teaching_level IS NULL
           OR (v_teaching_level <> 'Both' AND v_teaching_level <> v_course_type) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Faculty is not approved to teach this Fall 2026 course level.';
        END IF;
        IF v_dept_match = 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Faculty lacks an approved Fall 2026 affiliation with the course department.';
        END IF;

        SET v_limit = IF(v_faculty_type = 'Full-Time', 2, 1);
        SELECT COUNT(*) INTO v_current_load
        FROM Course_Section cs
        WHERE cs.semester_ID = p_semester_ID
          AND cs.faculty_ID = p_faculty_ID
          AND cs.is_Cancelled = 0
          AND cs.CRN <> p_CRN;
        IF v_current_load >= v_limit THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Faculty section assignment exceeds the Fall 2026 workload cap.';
        END IF;

        SELECT COUNT(*) INTO v_conflicts
        FROM Course_Section existing
        JOIN Time_Slot_Day existing_day
          ON existing_day.time_Slot_ID IN (existing.time_Slot_ID, existing.time_Slot_ID_2)
        JOIN Time_Slot_Period existing_slot_period
          ON existing_slot_period.time_Slot_ID = existing_day.time_Slot_ID
        JOIN Period existing_period
          ON existing_period.period_ID = existing_slot_period.period_ID
        JOIN Time_Slot_Day proposed_day
          ON proposed_day.time_Slot_ID IN (p_time_Slot_ID, p_time_Slot_ID_2)
        JOIN Time_Slot_Period proposed_slot_period
          ON proposed_slot_period.time_Slot_ID = proposed_day.time_Slot_ID
        JOIN Period proposed_period
          ON proposed_period.period_ID = proposed_slot_period.period_ID
        WHERE existing.semester_ID = p_semester_ID
          AND existing.faculty_ID = p_faculty_ID
          AND existing.is_Cancelled = 0
          AND existing.CRN <> p_CRN
          AND existing_day.day_ID = proposed_day.day_ID
          AND existing_period.start_Time < proposed_period.end_Time
          AND existing_period.end_Time > proposed_period.start_Time;
        IF v_conflicts > 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Faculty has an overlapping Fall 2026 section.';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_advisor_full_time_capacity_insert
BEFORE INSERT ON Advisor
FOR EACH ROW
BEGIN
    DECLARE v_faculty_type VARCHAR(20);
    DECLARE v_current_load INT;
    SET v_faculty_type = (
        SELECT faculty_Type FROM Faculty WHERE faculty_ID = NEW.faculty_ID LIMIT 1 FOR UPDATE
    );
    IF v_faculty_type <> 'Full-Time' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'New advisor assignments require full-time faculty.';
    END IF;
    SELECT COUNT(*) INTO v_current_load
    FROM Advisor WHERE faculty_ID = NEW.faculty_ID;
    IF v_current_load >= 15 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Full-time faculty may have at most 15 advisees.';
    END IF;
END$$

CREATE TRIGGER trg_advisor_full_time_capacity_update
BEFORE UPDATE ON Advisor
FOR EACH ROW
BEGIN
    DECLARE v_faculty_type VARCHAR(20);
    DECLARE v_current_load INT;
    IF NEW.faculty_ID <> OLD.faculty_ID THEN
        SET v_faculty_type = (
            SELECT faculty_Type FROM Faculty WHERE faculty_ID = NEW.faculty_ID LIMIT 1 FOR UPDATE
        );
        IF v_faculty_type <> 'Full-Time' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'New advisor assignments require full-time faculty.';
        END IF;
        SELECT COUNT(*) INTO v_current_load
        FROM Advisor WHERE faculty_ID = NEW.faculty_ID;
        IF v_current_load >= 15 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Full-time faculty may have at most 15 advisees.';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_course_section_operational_assignment_insert
BEFORE INSERT ON Course_Section
FOR EACH ROW
BEGIN
    CALL validate_fall_course_section_assignment(
        NEW.CRN, NEW.course_ID, NEW.faculty_ID, NEW.semester_ID,
        NEW.time_Slot_ID, NEW.time_Slot_ID_2, NEW.is_Cancelled
    );
END$$

CREATE TRIGGER trg_course_section_operational_assignment_update
BEFORE UPDATE ON Course_Section
FOR EACH ROW
BEGIN
    IF NOT (NEW.CRN <=> OLD.CRN)
       OR NOT (NEW.course_ID <=> OLD.course_ID)
       OR NOT (NEW.faculty_ID <=> OLD.faculty_ID)
       OR NOT (NEW.semester_ID <=> OLD.semester_ID)
       OR NOT (NEW.time_Slot_ID <=> OLD.time_Slot_ID)
       OR NOT (NEW.time_Slot_ID_2 <=> OLD.time_Slot_ID_2)
       OR NOT (NEW.is_Cancelled <=> OLD.is_Cancelled) THEN
        CALL validate_fall_course_section_assignment(
            NEW.CRN, NEW.course_ID, NEW.faculty_ID, NEW.semester_ID,
            NEW.time_Slot_ID, NEW.time_Slot_ID_2, NEW.is_Cancelled
        );
    END IF;
END$$

CREATE TRIGGER trg_enrollment_eligibility_insert
BEFORE INSERT ON Enrollment
FOR EACH ROW
BEGIN
    CALL validate_enrollment_eligibility(
        NEW.student_ID, NEW.CRN, NEW.semester_ID, NULL
    );
END$$

CREATE TRIGGER trg_enrollment_eligibility_update
BEFORE UPDATE ON Enrollment
FOR EACH ROW
BEGIN
    IF NOT (NEW.student_ID <=> OLD.student_ID)
       OR NOT (NEW.CRN <=> OLD.CRN)
       OR NOT (NEW.semester_ID <=> OLD.semester_ID) THEN
        CALL validate_enrollment_eligibility(
            NEW.student_ID, NEW.CRN, NEW.semester_ID, OLD.CRN
        );
    END IF;
END$$

DELIMITER ;
