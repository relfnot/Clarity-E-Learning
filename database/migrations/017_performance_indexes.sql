ALTER TABLE course_enrollments
    ADD INDEX idx_ce_course_status_student (course_id, status, student_id),
    ADD INDEX idx_ce_student_status_course (student_id, status, course_id);

ALTER TABLE submissions
    ADD INDEX idx_submissions_user_score (user_id, score),
    ADD INDEX idx_submissions_asg_score_submitted (assignment_id, score, submitted_at);

ALTER TABLE quiz_attempts
    ADD INDEX idx_quiz_attempts_user_status_quiz (user_id, status, quiz_id);

ALTER TABLE attendance_records
    ADD INDEX idx_att_records_user_status_session (user_id, status, session_id);
