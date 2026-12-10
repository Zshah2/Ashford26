CREATE TABLE IF NOT EXISTS Login_Recovery_Code (
    user_ID INT NOT NULL PRIMARY KEY,
    code_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    FOREIGN KEY (user_ID) REFERENCES Login(user_ID) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Login_Security_Attempts (
    user_ID INT NOT NULL,
    purpose ENUM('current','recover') NOT NULL,
    failures TINYINT UNSIGNED NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (user_ID, purpose),
    FOREIGN KEY (user_ID) REFERENCES Login(user_ID) ON DELETE CASCADE
) ENGINE=InnoDB;
