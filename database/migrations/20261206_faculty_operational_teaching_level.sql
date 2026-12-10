CREATE TABLE IF NOT EXISTS Faculty_Operational_Teaching_Level (
    faculty_ID INT NOT NULL,
    semester_ID INT NOT NULL,
    teaching_Level ENUM('Undergraduate','Graduate','Both') NOT NULL,
    source_File VARCHAR(255) NOT NULL,
    source_Row INT NOT NULL,
    authorization_Basis VARCHAR(255) NOT NULL,
    is_Active TINYINT(1) NOT NULL DEFAULT 1,
    created_At TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (faculty_ID, semester_ID),
    KEY idx_fotl_semester_level (semester_ID, teaching_Level, is_Active),
    CONSTRAINT fk_fotl_faculty FOREIGN KEY (faculty_ID) REFERENCES Faculty(faculty_ID),
    CONSTRAINT fk_fotl_semester FOREIGN KEY (semester_ID) REFERENCES Semester(semester_ID),
    CONSTRAINT chk_fotl_active CHECK (is_Active IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
