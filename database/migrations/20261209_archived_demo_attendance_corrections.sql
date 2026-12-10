-- Approval workflow for sample attendance corrections in archived demo rosters.
-- Approval updates Archived_Demo_Attendance only; official Attendance rows are untouched.
CREATE TABLE IF NOT EXISTS Archived_Demo_Attendance_Correction_Request (
    request_ID int NOT NULL AUTO_INCREMENT,
    faculty_ID int NOT NULL,
    student_ID int NOT NULL,
    CRN int NOT NULL,
    semester_ID int NOT NULL,
    attendance_Date date NOT NULL,
    original_status enum('Present','Absent','Late','Excused') NOT NULL,
    requested_status enum('Present','Absent','Late','Excused') NOT NULL,
    reason varchar(500) NOT NULL,
    status enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
    review_notes varchar(500) DEFAULT NULL,
    reviewed_By int DEFAULT NULL,
    created_At timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_At datetime DEFAULT NULL,
    PRIMARY KEY (request_ID),
    KEY idx_demo_attendance_request_status (status, created_At),
    KEY idx_demo_attendance_request_faculty (faculty_ID, CRN, semester_ID),
    CONSTRAINT adacr_faculty_fk FOREIGN KEY (faculty_ID) REFERENCES Faculty (faculty_ID),
    CONSTRAINT adacr_student_fk FOREIGN KEY (student_ID) REFERENCES Student (student_ID),
    CONSTRAINT adacr_section_fk FOREIGN KEY (CRN) REFERENCES Course_Section (CRN),
    CONSTRAINT adacr_semester_fk FOREIGN KEY (semester_ID) REFERENCES Semester (semester_ID),
    CONSTRAINT adacr_reviewer_fk FOREIGN KEY (reviewed_By) REFERENCES Admin (user_ID)
) ENGINE=InnoDB;
