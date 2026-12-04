CREATE TABLE IF NOT EXISTS course_gamification_rules (
    course_id BIGINT UNSIGNED PRIMARY KEY,
    xp_attendance INT UNSIGNED NOT NULL DEFAULT 15,
    xp_submission_base INT UNSIGNED NOT NULL DEFAULT 10,
    xp_submission_ontime_bonus INT UNSIGNED NOT NULL DEFAULT 20,
    xp_quiz_complete INT UNSIGNED NOT NULL DEFAULT 50,
    updated_by BIGINT UNSIGNED NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_cgr_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE,
    CONSTRAINT fk_cgr_updater FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS course_badges (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_id BIGINT UNSIGNED NOT NULL,
    code VARCHAR(60) NOT NULL,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL,
    icon VARCHAR(40) NOT NULL DEFAULT 'award',
    criteria_type VARCHAR(50) NOT NULL DEFAULT 'on_time_submissions',
    criteria_value INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_course_badges_code (course_id, code),
    INDEX idx_course_badges_course (course_id),
    CONSTRAINT fk_cb_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
