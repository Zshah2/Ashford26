-- Approved Fall 2026 operational affiliation structure. This is term scoped
-- and does not rewrite historical Faculty_Department appointments.
CREATE TABLE IF NOT EXISTS Faculty_Operational_Affiliation (
    faculty_ID INT NOT NULL,
    dept_ID INT NOT NULL,
    semester_ID INT NOT NULL,
    affiliation_Role ENUM('Primary','Secondary','Tertiary') NOT NULL,
    source_File VARCHAR(255) NOT NULL,
    source_Row INT NOT NULL,
    authorization_Basis VARCHAR(255) NOT NULL,
    is_Active TINYINT(1) NOT NULL DEFAULT 1,
    created_At TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (faculty_ID, dept_ID, semester_ID),
    UNIQUE KEY uq_faculty_operational_affiliation_role (faculty_ID, semester_ID, affiliation_Role),
    KEY idx_faculty_operational_department (semester_ID, dept_ID, is_Active),
    CONSTRAINT fk_foa_faculty FOREIGN KEY (faculty_ID) REFERENCES Faculty(faculty_ID),
    CONSTRAINT fk_foa_department FOREIGN KEY (dept_ID) REFERENCES Department(dept_ID),
    CONSTRAINT fk_foa_semester FOREIGN KEY (semester_ID) REFERENCES Semester(semester_ID),
    CONSTRAINT chk_foa_active CHECK (is_Active IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
