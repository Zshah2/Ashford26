-- Add reversible archival metadata to audit entries. Existing log rows remain
-- in Audit_Log and are hidden only from the default listing.
ALTER TABLE Audit_Log
    ADD COLUMN archived_At DATETIME NULL AFTER created_At,
    ADD COLUMN archived_By_User_ID INT NULL AFTER archived_At,
    ADD KEY idx_audit_log_archived_created (archived_At, created_At),
    ADD CONSTRAINT fk_audit_log_archived_by
        FOREIGN KEY (archived_By_User_ID) REFERENCES User(user_ID) ON DELETE SET NULL;
