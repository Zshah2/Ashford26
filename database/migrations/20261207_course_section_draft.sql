CREATE TABLE IF NOT EXISTS Course_Section_Draft (
    draft_ID INT NOT NULL AUTO_INCREMENT,
    course_ID VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    semester_ID INT NOT NULL,
    section_No INT NOT NULL,
    PRIMARY KEY (draft_ID),
    UNIQUE KEY uq_section_draft (course_ID, semester_ID, section_No),
    FOREIGN KEY (course_ID) REFERENCES Course (course_ID),
    FOREIGN KEY (semester_ID) REFERENCES Semester (semester_ID)
) ENGINE=InnoDB;
