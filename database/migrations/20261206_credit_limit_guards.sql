USE ashford_university_v2;

-- Keep per-term credit ceilings consistent between PHP registration and direct
-- database writes. The Graduate defaults match includes/functions.php (12 FT,
-- 6 PT); undergraduate limits come from their subtype rows.
DROP TRIGGER IF EXISTS trg_enrollment_credit_limit_insert;
DROP TRIGGER IF EXISTS trg_enrollment_credit_limit_update;

DELIMITER $$

CREATE TRIGGER trg_enrollment_credit_limit_insert
BEFORE INSERT ON Enrollment
FOR EACH ROW
BEGIN
    DECLARE v_student_type VARCHAR(20);
    DECLARE v_undergraduate_type VARCHAR(20);
    DECLARE v_graduate_type VARCHAR(20);
    DECLARE v_max_credits INT;
    DECLARE v_existing_credits INT DEFAULT 0;
    DECLARE v_course_credits INT;
    DECLARE v_cancelled TINYINT;

    SELECT student_Type INTO v_student_type
    FROM Student WHERE student_ID=NEW.student_ID LIMIT 1;
    SELECT cs.is_Cancelled,c.course_Credits INTO v_cancelled,v_course_credits
    FROM Course_Section cs JOIN Course c ON c.course_ID=cs.course_ID
    WHERE cs.CRN=NEW.CRN AND cs.semester_ID=NEW.semester_ID LIMIT 1;
    IF v_student_type IS NULL OR v_course_credits IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Student, course, and semester must be valid before enrollment.';
    END IF;
    IF v_cancelled<>0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Students cannot enroll in a cancelled section.';
    END IF;

    IF v_student_type='Undergraduate' THEN
        SELECT undergraduate_student_Type INTO v_undergraduate_type
        FROM Undergraduate WHERE student_ID=NEW.student_ID LIMIT 1;
        IF v_undergraduate_type='Full-Time' THEN
            SELECT max_Credits INTO v_max_credits FROM Full_Time_Undergraduate WHERE student_ID=NEW.student_ID LIMIT 1;
        ELSEIF v_undergraduate_type='Part-Time' THEN
            SELECT max_Credits INTO v_max_credits FROM Part_Time_Undergraduate WHERE student_ID=NEW.student_ID LIMIT 1;
        END IF;
        IF v_max_credits IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Undergraduate subtype and credit limit must be recorded before enrollment.';
        END IF;
    ELSEIF v_student_type='Graduate' THEN
        SELECT graduate_Student_Type INTO v_graduate_type
        FROM Graduate_Student WHERE student_ID=NEW.student_ID LIMIT 1;
        IF v_graduate_type='Full-Time' THEN
            SET v_max_credits=12;
        ELSEIF v_graduate_type='Part-Time' THEN
            SET v_max_credits=6;
        ELSE
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Graduate subtype and credit limit must be recorded before enrollment.';
        END IF;
    ELSE
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Student academic level is not supported for enrollment.';
    END IF;

    SELECT COALESCE(SUM(c.course_Credits),0) INTO v_existing_credits
    FROM Enrollment e
    JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID AND cs.is_Cancelled=0
    JOIN Course c ON c.course_ID=cs.course_ID
    WHERE e.student_ID=NEW.student_ID AND e.semester_ID=NEW.semester_ID;
    IF v_existing_credits+v_course_credits>v_max_credits THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Enrollment would exceed the student per-semester credit limit.';
    END IF;
END$$

CREATE TRIGGER trg_enrollment_credit_limit_update
BEFORE UPDATE ON Enrollment
FOR EACH ROW
BEGIN
    DECLARE v_student_type VARCHAR(20);
    DECLARE v_undergraduate_type VARCHAR(20);
    DECLARE v_graduate_type VARCHAR(20);
    DECLARE v_max_credits INT;
    DECLARE v_existing_credits INT DEFAULT 0;
    DECLARE v_course_credits INT;
    DECLARE v_cancelled TINYINT;

    IF NOT (NEW.student_ID <=> OLD.student_ID)
       OR NOT (NEW.CRN <=> OLD.CRN)
       OR NOT (NEW.semester_ID <=> OLD.semester_ID) THEN
        SELECT student_Type INTO v_student_type
        FROM Student WHERE student_ID=NEW.student_ID LIMIT 1;
        SELECT cs.is_Cancelled,c.course_Credits INTO v_cancelled,v_course_credits
        FROM Course_Section cs JOIN Course c ON c.course_ID=cs.course_ID
        WHERE cs.CRN=NEW.CRN AND cs.semester_ID=NEW.semester_ID LIMIT 1;
        IF v_student_type IS NULL OR v_course_credits IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Student, course, and semester must be valid before enrollment.';
        END IF;
        IF v_cancelled<>0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Students cannot enroll in a cancelled section.';
        END IF;

        IF v_student_type='Undergraduate' THEN
            SELECT undergraduate_student_Type INTO v_undergraduate_type
            FROM Undergraduate WHERE student_ID=NEW.student_ID LIMIT 1;
            IF v_undergraduate_type='Full-Time' THEN
                SELECT max_Credits INTO v_max_credits FROM Full_Time_Undergraduate WHERE student_ID=NEW.student_ID LIMIT 1;
            ELSEIF v_undergraduate_type='Part-Time' THEN
                SELECT max_Credits INTO v_max_credits FROM Part_Time_Undergraduate WHERE student_ID=NEW.student_ID LIMIT 1;
            END IF;
        ELSEIF v_student_type='Graduate' THEN
            SELECT graduate_Student_Type INTO v_graduate_type
            FROM Graduate_Student WHERE student_ID=NEW.student_ID LIMIT 1;
            IF v_graduate_type='Full-Time' THEN
                SET v_max_credits=12;
            ELSEIF v_graduate_type='Part-Time' THEN
                SET v_max_credits=6;
            END IF;
        END IF;
        IF v_max_credits IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Student subtype and credit limit must be recorded before enrollment.';
        END IF;

        SELECT COALESCE(SUM(c.course_Credits),0) INTO v_existing_credits
        FROM Enrollment e
        JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID AND cs.is_Cancelled=0
        JOIN Course c ON c.course_ID=cs.course_ID
        WHERE e.student_ID=NEW.student_ID AND e.semester_ID=NEW.semester_ID
          AND NOT (e.student_ID=OLD.student_ID AND e.CRN=OLD.CRN);
        IF v_existing_credits+v_course_credits>v_max_credits THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Enrollment would exceed the student per-semester credit limit.';
        END IF;
    END IF;
END$$

DELIMITER ;
