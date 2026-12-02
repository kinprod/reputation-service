CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(50) NOT NULL UNIQUE,
 email VARCHAR(255) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('USER','ADMIN') NOT NULL DEFAULT 'USER',
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE projects (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 slug VARCHAR(100) NOT NULL UNIQUE,
 description TEXT NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE player_profiles (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 project_id BIGINT UNSIGNED NOT NULL,
 nickname VARCHAR(100) NOT NULL,
 external_id VARCHAR(255) NULL,
 deleted_at DATETIME(6) NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
 CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
 CONSTRAINT fk_profiles_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE RESTRICT,
 CONSTRAINT uq_profile_project_user UNIQUE (project_id,user_id),
 CONSTRAINT uq_profile_project_external UNIQUE (project_id,external_id),
 INDEX idx_profile_nickname (nickname)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reputation_accounts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 player_profile_id BIGINT UNSIGNED NOT NULL UNIQUE,
 score TINYINT UNSIGNED NOT NULL DEFAULT 50,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
 CONSTRAINT fk_account_profile FOREIGN KEY (player_profile_id) REFERENCES player_profiles(id) ON DELETE RESTRICT,
 CONSTRAINT chk_account_score CHECK (score BETWEEN 0 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reviews (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 author_id BIGINT UNSIGNED NOT NULL,
 player_profile_id BIGINT UNSIGNED NOT NULL,
 rating ENUM('POSITIVE','NEGATIVE') NOT NULL,
 comment TEXT NULL,
 is_hidden BOOLEAN NOT NULL DEFAULT FALSE,
 deleted_at DATETIME(6) NULL,
 deleted_by ENUM('AUTHOR','ADMIN') NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
 CONSTRAINT fk_reviews_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE RESTRICT,
 CONSTRAINT fk_reviews_profile FOREIGN KEY (player_profile_id) REFERENCES player_profiles(id) ON DELETE RESTRICT,
 CONSTRAINT uq_review_author_profile UNIQUE (author_id,player_profile_id),
 CONSTRAINT chk_review_hidden CHECK (is_hidden IN (0,1)),
 CONSTRAINT chk_review_deletion CHECK ((deleted_at IS NULL AND deleted_by IS NULL) OR (deleted_at IS NOT NULL AND deleted_by IS NOT NULL)),
 INDEX idx_reviews_profile_visibility (player_profile_id,is_hidden,deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reputation_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reputation_account_id BIGINT UNSIGNED NOT NULL,
 review_id BIGINT UNSIGNED NOT NULL,
 previous_score TINYINT UNSIGNED NOT NULL,
 new_score TINYINT UNSIGNED NOT NULL,
 delta SMALLINT NOT NULL,
 reason ENUM('REVIEW_CREATED','REVIEW_UPDATED','REVIEW_DELETED','REVIEW_RESTORED','REVIEW_HIDDEN') NOT NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 CONSTRAINT fk_history_account FOREIGN KEY (reputation_account_id) REFERENCES reputation_accounts(id) ON DELETE RESTRICT,
 CONSTRAINT fk_history_review FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE RESTRICT,
 CONSTRAINT chk_history_values CHECK (previous_score BETWEEN 0 AND 100 AND new_score BETWEEN 0 AND 100 AND previous_score <> new_score AND delta = CAST(new_score AS SIGNED) - CAST(previous_score AS SIGNED)),
 INDEX idx_history_account_created (reputation_account_id,created_at,id),
 INDEX idx_history_review (review_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE review_reports (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 review_id BIGINT UNSIGNED NOT NULL,
 reporter_id BIGINT UNSIGNED NOT NULL,
 reason VARCHAR(100) NOT NULL,
 description TEXT NULL,
 status ENUM('PENDING','RESOLVED','REJECTED') NOT NULL DEFAULT 'PENDING',
 handled_by BIGINT UNSIGNED NULL,
 handled_at DATETIME(6) NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 active_reporter_id BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN status = 'PENDING' THEN reporter_id ELSE NULL END) STORED,
 CONSTRAINT fk_reports_review FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE RESTRICT,
 CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE RESTRICT,
 CONSTRAINT fk_reports_handler FOREIGN KEY (handled_by) REFERENCES users(id) ON DELETE RESTRICT,
 CONSTRAINT chk_report_handling CHECK ((status = 'PENDING' AND handled_by IS NULL AND handled_at IS NULL) OR (status IN ('RESOLVED','REJECTED') AND handled_by IS NOT NULL AND handled_at IS NOT NULL)),
 CONSTRAINT uq_report_active UNIQUE (review_id,active_reporter_id),
 INDEX idx_reports_status_created (status,created_at),
 INDEX idx_reports_reporter (reporter_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE moderation_actions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 review_id BIGINT UNSIGNED NOT NULL,
 report_id BIGINT UNSIGNED NULL,
 moderator_id BIGINT UNSIGNED NOT NULL,
 action ENUM('HIDE','RESTORE','DELETE','RESOLVE','REJECT') NOT NULL,
 reason TEXT NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 CONSTRAINT fk_actions_review FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE RESTRICT,
 CONSTRAINT fk_actions_report FOREIGN KEY (report_id) REFERENCES review_reports(id) ON DELETE RESTRICT,
 CONSTRAINT fk_actions_moderator FOREIGN KEY (moderator_id) REFERENCES users(id) ON DELETE RESTRICT,
 CONSTRAINT chk_actions_report CHECK (action NOT IN ('RESOLVE','REJECT') OR report_id IS NOT NULL),
 INDEX idx_actions_review_created (review_id,created_at),
 INDEX idx_actions_moderator (moderator_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE review_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 review_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 action ENUM('CREATE','UPDATE','DELETE','HIDE','RESTORE') NOT NULL,
 old_rating ENUM('POSITIVE','NEGATIVE') NULL,
 new_rating ENUM('POSITIVE','NEGATIVE') NULL,
 old_comment TEXT NULL,
 new_comment TEXT NULL,
 created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
 CONSTRAINT fk_events_review FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE RESTRICT,
 CONSTRAINT fk_events_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE RESTRICT,
 INDEX idx_events_review_created (review_id,created_at,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--- admin@admin.admin
--- password
INSERT INTO users (username, email, password_hash, role)
VALUES (
    'admin',
    'admin@admin.admin',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 
    'ADMIN'
);