USE ashford_university_v2;

-- Apply the section caps to every semester for new and changed assignments.
-- Existing historical assignments remain intact for data review.
DROP TRIGGER IF EXISTS trg_course_section_faculty_cap_insert;
DROP TRIGGER IF EXISTS trg_course_section_faculty_cap_update;
DROP TRIGGER IF EXISTS trg_faculty_type_section_cap_update;

DELIMITER $$

CREATE TRIGGER trg_course_section_faculty_cap_insert
BEFORE INSERT ON Course_Section
FOR EACH ROW
BEGIN
    DECLARE v_faculty_type VARCHAR(20);
    DECLARE v_cap INT;
    DECLARE v_load INT;
    IF NEW.is_Cancelled = 0 THEN
        SELECT faculty_Type INTO v_faculty_type
        FROM Faculty WHERE faculty_ID=NEW.faculty_ID LIMIT 1 FOR UPDATE;
        IF v_faculty_type IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Section instructor is not a valid faculty record.';
        END IF;
        SET v_cap = IF(v_faculty_type='Full-Time',2,1);
        SELECT COUNT(*) INTO v_load
        FROM Course_Section
        WHERE faculty_ID=NEW.faculty_ID AND semester_ID=NEW.semester_ID AND is_Cancelled=0;
        IF v_load >= v_cap THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Faculty section assignment exceeds the per-semester workload cap.';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_course_section_faculty_cap_update
BEFORE UPDATE ON Course_Section
FOR EACH ROW
BEGIN
    DECLARE v_faculty_type VARCHAR(20);
    DECLARE v_cap INT;
    DECLARE v_load INT;
    IF NEW.is_Cancelled = 0 AND (
        NOT (NEW.faculty_ID <=> OLD.faculty_ID)
        OR NOT (NEW.semester_ID <=> OLD.semester_ID)
        OR OLD.is_Cancelled <> 0
    ) THEN
        SELECT faculty_Type INTO v_faculty_type
        FROM Faculty WHERE faculty_ID=NEW.faculty_ID LIMIT 1 FOR UPDATE;
        IF v_faculty_type IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Section instructor is not a valid faculty record.';
        END IF;
        SET v_cap = IF(v_faculty_type='Full-Time',2,1);
        SELECT COUNT(*) INTO v_load
        FROM Course_Section
        WHERE faculty_ID=NEW.faculty_ID AND semester_ID=NEW.semester_ID
          AND is_Cancelled=0 AND CRN<>OLD.CRN;
        IF v_load >= v_cap THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Faculty section assignment exceeds the per-semester workload cap.';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_faculty_type_section_cap_update
BEFORE UPDATE ON Faculty
FOR EACH ROW
BEGIN
    DECLARE v_cap INT;
    DECLARE v_overloaded_terms INT;
    IF NEW.faculty_Type <> OLD.faculty_Type THEN
        SET v_cap = IF(NEW.faculty_Type='Full-Time',2,1);
        SELECT COUNT(*) INTO v_overloaded_terms
        FROM (
            SELECT semester_ID
            FROM Course_Section
            WHERE faculty_ID=OLD.faculty_ID AND is_Cancelled=0
            GROUP BY semester_ID
            HAVING COUNT(*) > v_cap
        ) current_loads;
        IF v_overloaded_terms > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Faculty employment change would exceed the per-semester section cap.';
        END IF;
    END IF;
END$$

DELIMITER ;
