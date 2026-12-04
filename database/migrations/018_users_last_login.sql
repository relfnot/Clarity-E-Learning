ALTER TABLE users
    ADD COLUMN last_login_at DATETIME NULL AFTER avatar_path,
    ADD INDEX idx_users_last_login (last_login_at);
