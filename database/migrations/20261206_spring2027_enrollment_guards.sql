USE ashford_university_v2;

-- Extend the shared academic eligibility guard to the next registration term.
-- Historical rows remain untouched; only inserted or reassigned enrollments in
-- Fall 2026 and Spring 2027 use this live operational validation.
DROP PROCEDURE IF EXISTS validate_enrollment_eligibility;
DELIMITER $$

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
    IF v_semester_name NOT IN ('Fall 2026', 'Spring 2027') THEN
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

DELIMITER ;
