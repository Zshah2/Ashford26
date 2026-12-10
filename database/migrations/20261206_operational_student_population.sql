USE ashford_university_v2;

-- Operational membership is explicit and separate from academic history.
-- Excluded students retain all account, enrollment, grade, attendance,
-- transcript, and CRN-linked records.
CREATE TABLE IF NOT EXISTS Academic_Student_Operational_Status (
    student_ID INT NOT NULL PRIMARY KEY,
    operational_Status ENUM('Operational','Excluded') NOT NULL,
    source_File VARCHAR(255) NOT NULL,
    source_Row INT NULL,
    reason VARCHAR(255) NOT NULL,
    recorded_At TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    recorded_By_User_ID INT NULL,
    CONSTRAINT fk_student_operational_status_student
        FOREIGN KEY (student_ID) REFERENCES Student(student_ID),
    CONSTRAINT fk_student_operational_status_actor
        FOREIGN KEY (recorded_By_User_ID) REFERENCES User(user_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$

DROP TRIGGER IF EXISTS trg_enrollment_operational_student_insert$$
DROP TRIGGER IF EXISTS trg_enrollment_operational_student_update$$

CREATE TRIGGER trg_enrollment_operational_student_insert
BEFORE INSERT ON Enrollment
FOR EACH ROW
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM Academic_Student_Operational_Status x
        WHERE x.student_ID = NEW.student_ID
          AND x.operational_Status = 'Operational'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Student is not approved in the operational population.';
    END IF;
END$$

CREATE TRIGGER trg_enrollment_operational_student_update
BEFORE UPDATE ON Enrollment
FOR EACH ROW
BEGIN
    IF (NEW.student_ID <> OLD.student_ID OR NEW.CRN <> OLD.CRN
        OR NEW.semester_ID <> OLD.semester_ID) AND NOT EXISTS (
        SELECT 1 FROM Academic_Student_Operational_Status x
        WHERE x.student_ID = NEW.student_ID
          AND x.operational_Status = 'Operational'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Student is not approved in the operational population.';
    END IF;
END$$

DELIMITER ;
