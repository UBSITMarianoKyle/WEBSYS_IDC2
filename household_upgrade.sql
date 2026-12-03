USE barangay_health_db;
ALTER TABLE households ADD COLUMN IF NOT EXISTS household_head_id INT NULL;
ALTER TABLE residents ADD COLUMN IF NOT EXISTS relationship_to_head VARCHAR(40) NOT NULL DEFAULT 'Not specified';
INSERT IGNORE INTO households (household_no) SELECT DISTINCT TRIM(household_no) FROM residents WHERE household_no IS NOT NULL AND TRIM(household_no) <> '';
