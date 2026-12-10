-- Explicit ledger for approved synthetic/verified transfer credit. Transfer
-- records are not assigned Ashford CRNs and do not alter Student_History.
CREATE TABLE IF NOT EXISTS Student_Transfer_Credit (
    transfer_Credit_ID BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_ID INT NOT NULL,
    course_ID VARCHAR(10) NOT NULL,
    source_Term VARCHAR(20) NOT NULL,
    course_Credits SMALLINT UNSIGNED NOT NULL,
    transfer_Grade VARCHAR(5) NOT NULL,
    source_Record_No INT NOT NULL,
    source_File VARCHAR(255) NOT NULL,
    is_Synthetic TINYINT(1) NOT NULL DEFAULT 0,
    is_Approved TINYINT(1) NOT NULL DEFAULT 0,
    approval_Basis VARCHAR(255) NULL,
    created_At TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (transfer_Credit_ID),
    UNIQUE KEY uq_transfer_credit_student_course_term (student_ID, course_ID, source_Term),
    KEY idx_transfer_credit_student_approved (student_ID, is_Approved),
    KEY idx_transfer_credit_course (course_ID),
    CONSTRAINT fk_transfer_credit_student
        FOREIGN KEY (student_ID) REFERENCES Student(student_ID),
    CONSTRAINT fk_transfer_credit_course
        FOREIGN KEY (course_ID) REFERENCES Course(course_ID),
    CONSTRAINT chk_transfer_credit_credits CHECK (course_Credits > 0),
    CONSTRAINT chk_transfer_credit_flags CHECK (is_Synthetic IN (0,1) AND is_Approved IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
