-- One permanent, immutable submission marker per section, term, and class date.
CREATE TABLE IF NOT EXISTS Attendance_Submission (
    CRN INT NOT NULL,
    semester_ID INT NOT NULL,
    attendance_Date DATE NOT NULL,
    submitted_By_Faculty_ID INT NOT NULL,
    submitted_At DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (CRN, semester_ID, attendance_Date),
    CONSTRAINT fk_attendance_submission_section FOREIGN KEY (CRN) REFERENCES Course_Section (CRN),
    CONSTRAINT fk_attendance_submission_semester FOREIGN KEY (semester_ID) REFERENCES Semester (semester_ID),
    CONSTRAINT fk_attendance_submission_faculty FOREIGN KEY (submitted_By_Faculty_ID) REFERENCES Faculty (faculty_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
