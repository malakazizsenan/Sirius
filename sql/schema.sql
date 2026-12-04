CREATE TABLE IF NOT EXISTS assessment_sessions (
 id CHAR(36) PRIMARY KEY,
 student_name VARCHAR(160) NOT NULL,
 student_email VARCHAR(190) NULL,
 context_json LONGTEXT NOT NULL,
 state_json LONGTEXT NOT NULL,
 status VARCHAR(30) NOT NULL DEFAULT 'in_progress',
 created_at DATETIME NOT NULL,
 updated_at DATETIME NOT NULL,
 INDEX(status), INDEX(updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS ai_messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 session_id CHAR(36) NOT NULL,
 role VARCHAR(20) NOT NULL,
 content LONGTEXT NOT NULL,
 created_at DATETIME NOT NULL,
 INDEX(session_id,created_at), CONSTRAINT fk_ai_session FOREIGN KEY(session_id) REFERENCES assessment_sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
