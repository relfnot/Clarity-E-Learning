CREATE TABLE IF NOT EXISTS xp_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    course_id BIGINT UNSIGNED NULL,
    source VARCHAR(40) NOT NULL,
    ref_id BIGINT UNSIGNED NOT NULL,
    xp INT NOT NULL,
    description VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_xp_idempotent (user_id, source, ref_id),
    INDEX idx_xp_user_created (user_id, created_at),
    INDEX idx_xp_course_user (course_id, user_id),
    CONSTRAINT fk_xp_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_xp_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS badges (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL,
    icon VARCHAR(40) NOT NULL DEFAULT 'award',
    criteria_type VARCHAR(50) NOT NULL,
    criteria_value INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_badges (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    badge_id BIGINT UNSIGNED NOT NULL,
    awarded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_badge (user_id, badge_id),
    INDEX idx_user_badges_user (user_id, awarded_at),
    CONSTRAINT fk_ub_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_ub_badge FOREIGN KEY (badge_id) REFERENCES badges (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_settings (
    user_id BIGINT UNSIGNED PRIMARY KEY,
    leaderboard_anonymous TINYINT(1) NOT NULL DEFAULT 0,
    leaderboard_hidden TINYINT(1) NOT NULL DEFAULT 0,
    data_saver_mode TINYINT(1) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_uset_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO badges (code, name, description, icon, criteria_type, criteria_value) VALUES
('first_step', 'Langkah Pertama', 'Memperoleh XP pertama dari aktivitas belajar.', 'sparkles', 'total_xp_events', 1),
('on_time_5', 'Tepat Waktu ×5', 'Mengumpulkan 5 tugas sebelum batas waktu.', 'clock', 'on_time_submissions', 5),
('quiz_perfect', 'Quiz Sempurna', 'Meraih skor sempurna (100) pada salah satu quiz.', 'trophy', 'perfect_quizzes', 1),
('attendance_perfect', 'Hadir 100%', 'Hadir minimal 3 sesi presensi tanpa catatan alpa.', 'check', 'attendance_perfect', 3),
('xp_scholar', 'Penjelajah Ilmu', 'Mengumpulkan minimal 300 XP dari perkuliahan.', 'star', 'xp_total', 300),
('consistent_learner', 'Pembelajar Konsisten', 'Menyelesaikan minimal 10 aktivitas ber-XP.', 'flame', 'total_xp_events', 10);
