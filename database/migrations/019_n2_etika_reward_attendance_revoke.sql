-- 1. Hapus akses/enrollment mata kuliah Etika Profesi (07228203) untuk seluruh mahasiswa dengan NIM mengandung N2
DELETE ce
FROM course_enrollments ce
JOIN users u ON u.id = ce.student_id
JOIN courses c ON c.id = ce.course_id
WHERE u.role = 'mahasiswa'
  AND UPPER(u.nim_nip) LIKE '%N2%'
  AND (c.code = '07228203' OR UPPER(c.name) LIKE '%ETIKA PROFESI%');

-- 2. Tabel reward tambahan nilai akhir dari peringkat leaderboard oleh dosen
CREATE TABLE IF NOT EXISTS course_leaderboard_rewards (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    bonus_score DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    rank_snapshot INT UNSIGNED NULL,
    note VARCHAR(255) NULL,
    awarded_by BIGINT UNSIGNED NULL,
    awarded_at DATETIME NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_lb_reward_course_user (course_id, user_id),
    INDEX idx_lb_reward_course (course_id),
    CONSTRAINT fk_lb_reward_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_lb_reward_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_lb_reward_awarder FOREIGN KEY (awarded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Penanda pencabutan presensi oleh dosen agar mahasiswa tidak bisa check-in ulang
ALTER TABLE attendance_records
    ADD COLUMN is_revoked TINYINT(1) NOT NULL DEFAULT 0 AFTER status,
    ADD COLUMN revoked_at DATETIME NULL AFTER checked_at;
