ALTER TABLE chat_sessions DROP FOREIGN KEY chat_sessions_ibfk_4;
ALTER TABLE chat_sessions ADD CONSTRAINT chat_sessions_ibfk_4 FOREIGN KEY (booth_id) REFERENCES booths(id) ON DELETE CASCADE;

ALTER TABLE student_feedback DROP FOREIGN KEY student_feedback_ibfk_1;
ALTER TABLE student_feedback ADD CONSTRAINT student_feedback_ibfk_1 FOREIGN KEY (session_id) REFERENCES chat_sessions(id) ON DELETE CASCADE;
